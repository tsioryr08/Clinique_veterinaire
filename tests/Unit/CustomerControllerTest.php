<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CustomerController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/** Couvre la pagination de /clients : 10 par page, page invalide/absente/trop grande, filtre préservé dans le COUNT. */
class CustomerControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_customers_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, first_name TEXT NOT NULL, last_name TEXT NOT NULL,
                email TEXT, phone TEXT NOT NULL, address TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE animals (
                id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER NOT NULL, name TEXT NOT NULL, species TEXT NOT NULL,
                breed TEXT, birth_date TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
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
                order_id INTEGER PRIMARY KEY, starts_at TEXT, status TEXT, payment_status TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE order_lines (
                id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, service_name TEXT,
                unit_price INTEGER, quantity INTEGER
            )'
        );
        $this->db->exec(
            'CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, target_type TEXT, target_id INTEGER,
                target_label TEXT, actor_user_id INTEGER, actor_email TEXT, details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        for ($i = 1; $i <= 23; $i++) {
            $this->db->insert('customers', [
                'first_name' => 'Prenom' . $i, 'last_name' => sprintf('Nom%02d', $i), 'phone' => '034 00 000 ' . $i,
            ]);
        }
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
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    /**
     * @param array<string,mixed> $query
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function mockApp(array $query, ?Request $request = null)
    {
        $request = $request ?? new Request();
        $request->query = new Collection($query);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    public function testFirstPageHasTenRowsAndThreePages(): void
    {
        $app = $this->mockApp([]);
        $app->expects($this->once())->method('render')->with(
            'customers/index',
            $this->callback(static fn (array $d) => count($d['customers']) === 10
                && $d['page'] === 1 && $d['totalPages'] === 3 && $d['totalCount'] === 23)
        );
        (new CustomerController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testInvalidOrMissingPageDefaultsToOne(): void
    {
        $app = $this->mockApp(['page' => 'abc']);
        $app->expects($this->once())->method('render')->with(
            'customers/index',
            $this->callback(static fn (array $d) => $d['page'] === 1)
        );
        (new CustomerController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testPageTooHighClampsToLastPage(): void
    {
        $app = $this->mockApp(['page' => '999']);
        $app->expects($this->once())->method('render')->with(
            'customers/index',
            $this->callback(static fn (array $d) => $d['page'] === 3 && count($d['customers']) === 3)
        );
        (new CustomerController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testSearchFilterAppliesToCountAndTotalPages(): void
    {
        // Un seul client correspond à "Nom01" exactement -> 1 résultat, 1 page.
        $app = $this->mockApp(['q' => 'Nom01']);
        $app->expects($this->once())->method('render')->with(
            'customers/index',
            $this->callback(static fn (array $d) => $d['totalCount'] === 1 && $d['totalPages'] === 1 && count($d['customers']) === 1)
        );
        (new CustomerController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testDeleteIsBlockedWhenCustomerHasAnimals(): void
    {
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);

        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->never())->method('halt');
        $app->expects($this->once())->method('redirect')->with('/clients');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with(
            'err',
            'Ce client a des animaux ou des commandes enregistrées, il ne peut pas être supprimé.'
        );

        (new CustomerController($app, $auth, $this->db))->delete('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);
    }

    public function testDeleteIsBlockedWhenCustomerHasOrdersEvenWithoutAnimals(): void
    {
        $this->db->insert('orders', ['customer_id' => 2]);

        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/clients');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());

        (new CustomerController($app, $auth, $this->db))->delete('2');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 2');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);
    }

    public function testDeleteSucceedsWhenCustomerHasNoAnimalsAndNoOrders(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/clients');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('ok', 'Client supprimé.');

        (new CustomerController($app, $auth, $this->db))->delete('3');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 3');
        $this->assertNotNull($row);
        $this->assertNotNull($row->getData()['deleted_at']);

        // La suppression logique doit être journalisée, même sans utilisateur authentifié dans ce test
        // (Auth::user() n'est pas simulé ici) : l'acteur reste alors NULL, jamais une erreur.
        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'customer.soft_deleted' AND target_id = 3");
        $this->assertNotNull($log);
        $this->assertSame('Prenom3 Nom03', $log->getData()['target_label']);
        $this->assertNull($log->getData()['actor_user_id']);
    }

    public function testDeleteWithInvalidCsrfHalts403AndDoesNotSoftDeleteCustomer(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'mauvais']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        // mockAuth() ne configure pas validCsrf() ici : un mock non configuré
        // renvoie null (donc refusé) — exactement le cas d'un jeton invalide.
        (new CustomerController($app, $this->mockAuth(), $this->db))->delete('3');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 3');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);
    }

    public function testDeleteOfUnknownCustomerHalts404AndDoesNotLog(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        $app->expects($this->never())->method('redirect');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);

        (new CustomerController($app, $auth, $this->db))->delete('999999');

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'customer.soft_deleted' AND target_id = 999999");
        $this->assertNull($log);
    }

    public function testDeleteIgnoresDeletedAnimalsAndDeletedOrders(): void
    {
        // Animal et commande existent mais déjà supprimés logiquement : ne doivent pas bloquer.
        $this->db->insert('animals', ['customer_id' => 4, 'name' => 'Ancien', 'species' => 'Chat', 'deleted_at' => date('c')]);
        $this->db->insert('orders', ['customer_id' => 4, 'deleted_at' => date('c')]);

        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('ok', 'Client supprimé.');

        (new CustomerController($app, $auth, $this->db))->delete('4');

        $row = $this->db->fetchRow('SELECT deleted_at FROM customers WHERE id = 4');
        $this->assertNotNull($row);
        $this->assertNotNull($row->getData()['deleted_at']);
    }

    public function testConfirmDeleteViewFlagsBlockedCustomer(): void
    {
        $this->db->insert('animals', ['customer_id' => 5, 'name' => 'Rocky', 'species' => 'Chien']);

        $app = $this->mockApp([]);
        $app->expects($this->once())->method('render')->with(
            'customers/delete',
            $this->callback(static fn (array $d) => $d['blocked'] === true)
        );

        (new CustomerController($app, $this->mockAuth(), $this->db))->confirmDelete('5');
    }

    public function testShowDisplaysCustomerWithAnimalsAndOrders(): void
    {
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('orders', ['customer_id' => 1]);

        $app = $this->mockApp([]);
        $app->expects($this->once())->method('render')->with(
            'customers/show',
            $this->callback(static fn (array $d) => $d['customer']['id'] === 1
                && count($d['animals']) === 1 && $d['animals'][0]['name'] === 'Rex'
                && count($d['orders']) === 1)
        );

        (new CustomerController($app, $this->mockAuth(), $this->db))->show('1');
    }

    public function testShowReturns404ForUnknownOrSoftDeletedCustomer(): void
    {
        $this->db->update('customers', ['deleted_at' => date('c')], 'id = ?', [2]);

        $app = $this->mockApp([]);
        $app->expects($this->never())->method('render');
        $app->expects($this->exactly(2))->method('halt')->with(404, $this->anything());

        $controller = new CustomerController($app, $this->mockAuth(), $this->db);
        $controller->show('999');
        $controller->show('2');
    }
}
