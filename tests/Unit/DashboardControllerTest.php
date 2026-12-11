<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class DashboardControllerTest extends TestCase
{
    private string $dbPath;
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_dashboard_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]));
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE order_appointments (order_id INTEGER, starts_at TEXT, status TEXT, payment_status TEXT)');
        $this->db->exec('CREATE TABLE order_lines (id INTEGER PRIMARY KEY, order_id INTEGER, unit_price INTEGER, quantity INTEGER)');
        $today = date('Y-m-d');
        $this->db->insert('orders', ['id' => 1]);
        $this->db->insert('order_appointments', ['order_id' => 1, 'starts_at' => $today . ' 10:00:00', 'status' => 'delivered', 'payment_status' => 'paid']);
        $this->db->insert('order_lines', ['id' => 1, 'order_id' => 1, 'unit_price' => 25000, 'quantity' => 2]);
        $this->db->insert('orders', ['id' => 2]);
        $this->db->insert('order_appointments', ['order_id' => 2, 'starts_at' => $today . ' 11:00:00', 'status' => 'draft', 'payment_status' => 'unpaid']);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testDashboardCalculatesPaidRevenueAndPendingAppointments(): void
    {
        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'dashboard/index',
            $this->callback(static fn (array $data): bool => $data['todayCount'] === 2
                && $data['pendingCount'] === 1
                && $data['revenue'] === 50000
                && count($data['chartPoints']) === 1)
        );
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['hasRole', 'view'])->getMock();
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);

        (new DashboardController($app, $auth, $this->db))->index();
    }
}
