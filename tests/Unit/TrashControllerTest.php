<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\TrashController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Corbeille (Administrateur) : restauration, et suppression définitive avec
 * la même règle de protection qu'à la suppression logique (client avec
 * animaux/commandes liés, même archivés ; animal avec rendez-vous liés).
 */
class TrashControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_trash_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT, first_name TEXT NOT NULL, last_name TEXT NOT NULL,
                phone TEXT NOT NULL, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE animals (
                id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NOT NULL, name TEXT NOT NULL,
                species TEXT NOT NULL, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE order_appointments (
                order_id INTEGER PRIMARY KEY, animal_id INTEGER NOT NULL, created_by INTEGER NOT NULL,
                starts_at TEXT NOT NULL, ends_at TEXT NOT NULL, status TEXT NOT NULL DEFAULT "draft",
                payment_method TEXT NOT NULL DEFAULT "on_site", payment_status TEXT NOT NULL DEFAULT "unpaid"
            )'
        );
        $this->db->exec(
            'CREATE TABLE order_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, service_name TEXT NOT NULL,
                unit_price INTEGER NOT NULL DEFAULT 0, duration_minutes INTEGER NOT NULL DEFAULT 0, quantity INTEGER NOT NULL DEFAULT 1
            )'
        );
        $this->db->exec(
            'CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, target_type TEXT, target_id INTEGER,
                target_label TEXT, actor_user_id INTEGER, actor_email TEXT, details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth()
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('validCsrf')->willReturn(true);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockApp(): Engine
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    public function testIndexListsOnlySoftDeletedRowsOfEachKind(): void
    {
        $this->db->insert('customers', ['first_name' => 'Actif', 'last_name' => 'Client', 'phone' => '0']);
        $this->db->insert('customers', ['first_name' => 'Supprime', 'last_name' => 'Client', 'phone' => '0', 'deleted_at' => date('c')]);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Mimi', 'species' => 'Chat', 'deleted_at' => date('c')]);
        $this->db->insert('orders', ['customer_id' => 1]);
        $this->db->insert('orders', ['customer_id' => 1, 'deleted_at' => date('c')]);

        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'admin/trash',
            $this->callback(static fn (array $d) => count($d['customers']) === 1
                && $d['customers'][0]['first_name'] === 'Supprime'
                && count($d['animals']) === 1 && $d['animals'][0]['name'] === 'Mimi'
                && count($d['orders']) === 1)
        );
        (new TrashController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testRestoreCustomerClearsDeletedAt(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0', 'deleted_at' => date('c')]);
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->restoreCustomer('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);

        $this->assertNotNull($this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'customer.restored' AND target_id = 1"));
    }

    public function testDeleteCustomerForeverBlockedWhenAnimalsOrOrdersLinkedEvenArchived(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0', 'deleted_at' => date('c')]);
        // Animal archivé, mais toujours lié au client : doit bloquer la suppression définitive.
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien', 'deleted_at' => date('c')]);

        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());

        (new TrashController($app, $auth, $this->db))->deleteCustomerForever('1');

        $this->assertNotNull($this->db->fetchRow('SELECT id FROM customers WHERE id = 1'));
    }

    public function testDeleteCustomerForeverSucceedsWhenNoLinkedRecords(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0', 'deleted_at' => date('c')]);
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->deleteCustomerForever('1');

        $this->assertNull($this->db->fetchRow('SELECT id FROM customers WHERE id = 1'));
        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'customer.hard_deleted' AND target_id = 1");
        $this->assertNotNull($log);
        $this->assertSame('A B', $log->getData()['target_label']);
    }

    public function testDeleteCustomerForeverOnActiveCustomerHalts404(): void
    {
        // Client actif (pas dans la corbeille) : on ne doit jamais pouvoir le supprimer définitivement.
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $app = $this->mockApp();
        $app->expects($this->once())->method('halt')->with(404, $this->anything());

        (new TrashController($app, $this->mockAuth(), $this->db))->deleteCustomerForever('1');

        $this->assertNotNull($this->db->fetchRow('SELECT id FROM customers WHERE id = 1'));
    }

    public function testRestoreAnimalClearsDeletedAt(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien', 'deleted_at' => date('c')]);
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->restoreAnimal('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM animals WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);

        $this->assertNotNull($this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'animal.restored' AND target_id = 1"));
    }

    public function testDeleteAnimalForeverBlockedWhenAppointmentsReferenceIt(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien', 'deleted_at' => date('c')]);
        $this->db->insert('orders', ['customer_id' => 1, 'deleted_at' => date('c')]);
        $this->db->insert('order_appointments', [
            'order_id' => 1, 'animal_id' => 1, 'created_by' => 1, 'starts_at' => '2026-01-01 10:00', 'ends_at' => '2026-01-01 11:00',
        ]);

        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());

        (new TrashController($app, $auth, $this->db))->deleteAnimalForever('1');

        $this->assertNotNull($this->db->fetchRow('SELECT id FROM animals WHERE id = 1'));
    }

    public function testDeleteAnimalForeverSucceedsWhenNoAppointments(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien', 'deleted_at' => date('c')]);
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->deleteAnimalForever('1');

        $this->assertNull($this->db->fetchRow('SELECT id FROM animals WHERE id = 1'));
        $this->assertNotNull($this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'animal.hard_deleted' AND target_id = 1"));
    }

    public function testRestoreOrderClearsDeletedAt(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $this->db->insert('orders', ['customer_id' => 1, 'deleted_at' => date('c')]);
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->restoreOrder('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM orders WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);

        $this->assertNotNull($this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'order.restored' AND target_id = 1"));
    }

    public function testDeleteOrderForeverCascadesToAppointmentsAndLines(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('orders', ['customer_id' => 1, 'deleted_at' => date('c')]);
        $this->db->insert('order_appointments', [
            'order_id' => 1, 'animal_id' => 1, 'created_by' => 1, 'starts_at' => '2026-01-01 10:00', 'ends_at' => '2026-01-01 11:00',
        ]);
        $this->db->insert('order_lines', ['order_id' => 1, 'service_name' => 'Toilettage']);

        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/admin/corbeille');

        (new TrashController($app, $this->mockAuth(), $this->db))->deleteOrderForever('1');

        $this->assertNull($this->db->fetchRow('SELECT id FROM orders WHERE id = 1'));
        $this->assertNull($this->db->fetchRow('SELECT order_id FROM order_appointments WHERE order_id = 1'));
        $this->assertNull($this->db->fetchRow('SELECT id FROM order_lines WHERE order_id = 1'));
        // L'animal, lui, n'a pas de rendez-vous qui subsiste : il n'est plus bloqué non plus.
        $this->assertNotNull($this->db->fetchRow('SELECT id FROM animals WHERE id = 1'));

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'order.hard_deleted' AND target_id = 1");
        $this->assertNotNull($log);
        $this->assertSame('A B / Rex', $log->getData()['target_label']);
    }

    public function testInvalidCsrfOnDestructiveActionHalts403(): void
    {
        $this->db->insert('customers', ['first_name' => 'A', 'last_name' => 'B', 'phone' => '0', 'deleted_at' => date('c')]);
        $request = new Request();
        $request->data = new Collection(['csrf' => 'mauvais']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->method('redirect');
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('validCsrf')->willReturn(false);

        (new TrashController($app, $auth, $this->db))->deleteCustomerForever('1');

        // halt() est mocké ici (pas de vrai exit()) : seul un `return;` après
        // l'appel empêche la suite de s'exécuter. Sans lui, ce test passerait
        // quand même (halt() est bien appelé) alors que la ligne serait
        // supprimée en base malgré le jeton invalide — c'est cette
        // suppression effective qu'on vérifie ici, pas seulement l'appel à halt().
        $this->assertNotNull($this->db->fetchRow('SELECT id FROM customers WHERE id = 1'));
    }
}
