<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\OrderController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class OrderControllerTest extends TestCase
{
    private string $dbPath;
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_orders_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]));
        $this->db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT NOT NULL)');
        $this->db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, user_id INTEGER, first_name TEXT, last_name TEXT, phone TEXT, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE animals (id INTEGER PRIMARY KEY, customer_id INTEGER, name TEXT, species TEXT)');
        $this->db->exec('CREATE TABLE services (id INTEGER PRIMARY KEY, slug TEXT)');
        $this->db->exec('CREATE TABLE service_categories (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, is_active INTEGER, deleted_at TEXT, sort_order INTEGER)');
        $this->db->exec('CREATE TABLE service_category_links (service_id INTEGER, category_id INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, customer_id INTEGER, created_at TEXT, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE order_appointments (order_id INTEGER, animal_id INTEGER, created_by INTEGER, starts_at TEXT, ends_at TEXT, status TEXT, payment_method TEXT, payment_status TEXT, updated_at TEXT)');
        $this->db->exec('CREATE TABLE order_lines (id INTEGER PRIMARY KEY, order_id INTEGER, service_id INTEGER, service_name TEXT, option_label TEXT, unit_price INTEGER, duration_minutes INTEGER, quantity INTEGER)');
        $this->db->exec('CREATE TABLE audit_log (id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, target_type TEXT, target_id INTEGER, target_label TEXT, actor_user_id INTEGER, actor_email TEXT, details TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $this->db->exec('CREATE TABLE order_status_history (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, old_status TEXT NOT NULL, new_status TEXT NOT NULL, changed_by INTEGER, changed_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');

        $this->db->insert('users', ['id' => 1, 'email' => 'one@example.mg']);
        $this->db->insert('users', ['id' => 2, 'email' => 'two@example.mg']);
        $this->db->insert('customers', ['id' => 1, 'user_id' => 1, 'first_name' => 'Aina', 'last_name' => 'One', 'phone' => '034']);
        $this->db->insert('customers', ['id' => 2, 'user_id' => 2, 'first_name' => 'Tovo', 'last_name' => 'Two', 'phone' => '032']);
        $this->db->insert('animals', ['id' => 1, 'customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('animals', ['id' => 2, 'customer_id' => 2, 'name' => 'Mimi', 'species' => 'Chat']);
        $this->db->insert('service_categories', ['id' => 1, 'slug' => 'soins', 'name' => 'Soins', 'is_active' => 1, 'sort_order' => 1]);
        $this->db->insert('service_category_links', ['service_id' => 1, 'category_id' => 1]);
        $this->insertOrder(1, 1, 1, 'draft', 'Consultation', 20000);
        $this->insertOrder(2, 2, 2, 'validated', 'Vaccination', 30000);
        $this->db->update('order_appointments', ['payment_status' => 'paid'], 'order_id = ?', [1]);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    private function insertOrder(int $orderId, int $customerId, int $animalId, string $status, string $service, int $price): void
    {
        $startsAt = (new DateTimeImmutable('today'))->modify('+' . $orderId . ' day')->setTime(10, 0)->format('Y-m-d H:i:s');
        $this->db->insert('orders', ['id' => $orderId, 'customer_id' => $customerId, 'created_at' => $startsAt]);
        $this->db->insert('order_appointments', [
            'order_id' => $orderId, 'animal_id' => $animalId, 'created_by' => $customerId,
            'starts_at' => $startsAt, 'ends_at' => (new DateTimeImmutable($startsAt))->modify('+30 minutes')->format('Y-m-d H:i:s'),
            'status' => $status, 'payment_method' => 'on_site', 'payment_status' => 'unpaid',
        ]);
        $this->db->insert('order_lines', [
            'order_id' => $orderId, 'service_id' => 1, 'service_name' => $service,
            'unit_price' => $price, 'duration_minutes' => 30, 'quantity' => 1,
        ]);
    }

    /** @param array<string,mixed> $values */
    /** @param array<string,mixed> $values
     *  @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function app(array $values = [])
    {
        $request = new Request();
        $request->query = new Collection($values);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    /** @param array{id:int,email:string,role:string} $user */
    private function auth(array $user): Auth
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'view'])->getMock();
        $auth->method('user')->willReturn($user);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    public function testIndexOnlyListsTheSignedInUsersAppointments(): void
    {
        $app = $this->app(['statut' => 'draft']);
        $app->expects($this->once())->method('render')->with(
            'orders/index',
            $this->callback(static fn (array $data): bool => count($data['orders']) === 1
                && $data['orders'][0]['animal_name'] === 'Rex'
                && $data['totalCount'] === 1)
        );

        (new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'user']), $this->db))->index();
    }

    public function testUserCanOpenOwnOrder12ButCannotOpenOrder13(): void
    {
        $this->insertOrder(12, 1, 1, 'draft', 'Consultation', 20000);
        $this->insertOrder(13, 2, 2, 'validated', 'Vaccination', 30000);
        $app = $this->app();
        $app->expects($this->once())->method('halt')->with(404, 'Rendez-vous introuvable.');
        $app->expects($this->once())->method('render')->with(
            'orders/show',
            $this->callback(static fn (array $data): bool => $data['order']['id'] === 12)
        );

        $controller = new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'user']), $this->db);
        $controller->show('12');
        $controller->show('13');
    }

    public function testSearchStatusAndCategoryFiltersAreAppliedTogether(): void
    {
        $app = $this->app(['q' => 'Consultation', 'statut' => 'draft', 'categorie' => 'soins', 'paiement' => 'paid']);
        $app->expects($this->once())->method('render')->with(
            'orders/index',
            $this->callback(static fn (array $data): bool => count($data['orders']) === 1
                && $data['orders'][0]['id'] === 1
                && $data['totalCount'] === 1
                && $data['filteredRevenue'] === 20000)
        );

        (new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'manager']), $this->db))->index();
    }

    public function testManagerStatusTransitionUpdatesTheAppointment(): void
    {
        $app = $this->app();
        $request = $app->request();
        $request->data = new Collection(['csrf' => 'token', 'status' => 'validated']);
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'hasRole', 'validCsrf', 'flash'])->getMock();
        $auth->method('user')->willReturn(['id' => 2, 'email' => 'two@example.mg', 'role' => 'manager']);
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('validCsrf')->with('token')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('ok', 'Statut du rendez-vous mis à jour.');
        $app->expects($this->once())->method('redirect')->with('/commandes/1');

        (new OrderController($app, $auth, $this->db))->updateStatus('1');

        $row = $this->db->fetchRow('SELECT status FROM order_appointments WHERE order_id = 1');
        $this->assertNotNull($row);
        $this->assertSame('validated', $row->getData()['status']);

        $history = $this->db->fetchRow('SELECT order_id, old_status, new_status, changed_by FROM order_status_history WHERE order_id = 1');
        $this->assertNotNull($history);
        $this->assertSame('draft', $history->getData()['old_status']);
        $this->assertSame('validated', $history->getData()['new_status']);
        $this->assertSame(2, $history->getData()['changed_by']);

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'order.status_changed' AND target_id = 1");
        $this->assertNotNull($log);
        $this->assertSame('two@example.mg', $log->getData()['actor_email']);
        $this->assertSame('draft -> validated', $log->getData()['details']);
    }

    public function testStatusHistoryIsNotWrittenWhenTransitionIsRejected(): void
    {
        $app = $this->app();
        $request = $app->request();
        $request->data = new Collection(['csrf' => 'token', 'status' => 'draft']);
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'hasRole', 'validCsrf', 'flash'])->getMock();
        $auth->method('user')->willReturn(['id' => 2, 'email' => 'two@example.mg', 'role' => 'manager']);
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('validCsrf')->with('token')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());
        $app->expects($this->once())->method('redirect')->with('/commandes/2');

        // "validated" -> "draft" n'est pas une transition autorisée.
        (new OrderController($app, $auth, $this->db))->updateStatus('2');

        $this->assertNull($this->db->fetchRow('SELECT id FROM order_status_history WHERE order_id = 2'));
    }

    public function testShowDisplaysStatusHistoryChronologically(): void
    {
        $this->db->insert('order_status_history', [
            'order_id' => 1, 'old_status' => 'draft', 'new_status' => 'validated', 'changed_by' => 2,
            'changed_at' => '2026-01-01 09:00:00',
        ]);
        $this->db->insert('order_status_history', [
            'order_id' => 1, 'old_status' => 'validated', 'new_status' => 'delivered', 'changed_by' => 2,
            'changed_at' => '2026-01-02 09:00:00',
        ]);

        $app = $this->app();
        $app->expects($this->once())->method('render')->with(
            'orders/show',
            $this->callback(static function (array $data): bool {
                $h = $data['statusHistory'];
                return count($h) === 2
                    && $h[0]['new_status'] === 'validated'
                    && $h[1]['new_status'] === 'delivered'
                    && $h[0]['changed_by_email'] === 'two@example.mg';
            })
        );

        (new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'manager']), $this->db))->show('1');
    }

    public function testSoftDeleteArchivesAppointmentAndWritesAuditLog(): void
    {
        $app = $this->app();
        $request = $app->request();
        $request->data = new Collection(['csrf' => 'token']);
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'hasRole', 'validCsrf', 'flash'])->getMock();
        $auth->method('user')->willReturn(['id' => 2, 'email' => 'two@example.mg', 'role' => 'manager']);
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('validCsrf')->with('token')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('ok', 'Rendez-vous archivé. Son historique est conservé.');
        $app->expects($this->once())->method('redirect')->with('/commandes');

        (new OrderController($app, $auth, $this->db))->softDelete('1');

        $order = $this->db->fetchRow('SELECT deleted_at FROM orders WHERE id = 1');
        $this->assertNotNull($order);
        $this->assertNotNull($order->getData()['deleted_at']);

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'order.soft_deleted' AND target_id = 1");
        $this->assertNotNull($log);
        $this->assertSame('Aina One / Rex', $log->getData()['target_label']);
        $this->assertSame('two@example.mg', $log->getData()['actor_email']);
    }

    public function testStatusFilterRetardOnlyKeepsPastAppointmentsNotDeliveredOrCancelled(): void
    {
        // Rendez-vous passé, toujours "validated" : en retard.
        $this->insertOrder(20, 1, 1, 'validated', 'Consultation', 20000);
        $this->db->update('order_appointments', ['starts_at' => '2000-01-01 10:00:00'], 'order_id = ?', [20]);
        // Rendez-vous passé mais "delivered" : jamais en retard.
        $this->insertOrder(21, 1, 1, 'delivered', 'Consultation', 20000);
        $this->db->update('order_appointments', ['starts_at' => '2000-01-01 10:00:00'], 'order_id = ?', [21]);
        // Rendez-vous passé mais "cancelled" : jamais en retard.
        $this->insertOrder(22, 1, 1, 'cancelled', 'Consultation', 20000);
        $this->db->update('order_appointments', ['starts_at' => '2000-01-01 10:00:00'], 'order_id = ?', [22]);

        $app = $this->app(['statut' => 'retard']);
        $app->expects($this->once())->method('render')->with(
            'orders/index',
            $this->callback(static fn (array $data): bool => count($data['orders']) === 1
                && $data['orders'][0]['id'] === 20)
        );

        (new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'manager']), $this->db))->index();
    }

    public function testListIsPaginatedAcrossOneHundredThousandAppointments(): void
    {
        $this->db->exec(
            'WITH RECURSIVE seq(n) AS (
                SELECT 3 UNION ALL SELECT n + 1 FROM seq WHERE n < 100002
             )
             INSERT INTO orders (id, customer_id, created_at)
             SELECT n, 1, "2026-01-01 10:00:00" FROM seq'
        );
        $this->db->exec(
            'INSERT INTO order_appointments (order_id, animal_id, created_by, starts_at, ends_at, status, payment_method, payment_status)
             SELECT id, 1, 1, "2026-01-01 10:00:00", "2026-01-01 10:30:00", "draft", "on_site", "unpaid"
             FROM orders WHERE id >= 3'
        );
        $this->db->exec(
            'INSERT INTO order_lines (order_id, service_id, service_name, unit_price, duration_minutes, quantity)
             SELECT id, 1, "Service " || id, 1000, 30, 1 FROM orders WHERE id >= 3'
        );

        $app = $this->app();
        $app->expects($this->once())->method('render')->with(
            'orders/index',
            $this->callback(static fn (array $data): bool => count($data['orders']) === 10
                && $data['totalCount'] === 100001
                && $data['totalPages'] === 10001)
        );

        (new OrderController($app, $this->auth(['id' => 1, 'email' => 'one@example.mg', 'role' => 'user']), $this->db))->index();
    }
}
