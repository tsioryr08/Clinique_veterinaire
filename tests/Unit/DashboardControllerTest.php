<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\DashboardController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use DateTimeImmutable;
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
        $this->db->exec('CREATE TABLE services (id INTEGER PRIMARY KEY, slug TEXT, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE service_options (id INTEGER PRIMARY KEY, service_id INTEGER, label TEXT, stock_quantity INTEGER)');
        $today = date('Y-m-d');
        $this->db->insert('orders', ['id' => 1]);
        $this->db->insert('order_appointments', ['order_id' => 1, 'starts_at' => $today . ' 10:00:00', 'status' => 'delivered', 'payment_status' => 'paid']);
        $this->db->insert('order_lines', ['id' => 1, 'order_id' => 1, 'unit_price' => 25000, 'quantity' => 2]);
        $this->db->insert('orders', ['id' => 2]);
        $this->db->insert('order_appointments', ['order_id' => 2, 'starts_at' => $today . ' 11:00:00', 'status' => 'draft', 'payment_status' => 'unpaid']);
        $previousDate = (new DateTimeImmutable('today'))->modify('-2 days')->format('Y-m-d');
        $this->db->insert('orders', ['id' => 3]);
        $this->db->insert('order_appointments', ['order_id' => 3, 'starts_at' => $previousDate . ' 10:00:00', 'status' => 'delivered', 'payment_status' => 'paid']);
        $this->db->insert('order_lines', ['id' => 2, 'order_id' => 3, 'unit_price' => 10000, 'quantity' => 1]);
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
        $request->query = new Collection([
            'du' => (new DateTimeImmutable('today'))->modify('-2 days')->format('Y-m-d'),
            'au' => date('Y-m-d'),
        ]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'dashboard/index',
            $this->callback(static fn (array $data): bool => $data['todayCount'] === 2
                && $data['pendingCount'] === 1
                && $data['revenue'] === 60000
                && count($data['chartPoints']) === 2
                && $data['chartPoints'][0]['x'] < $data['chartPoints'][1]['x']
                && $data['chartPoints'][0]['y'] > $data['chartPoints'][1]['y']
                && count($data['chartYTicks']) === 5
                && count($data['chartXTicks']) === 3
                && $data['chartPolyline'] !== '')
        );
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['hasRole', 'view'])->getMock();
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);

        (new DashboardController($app, $auth, $this->db))->index();
    }

    public function testDashboardAlertsCountLowStockPharmacyArticlesAndLateAppointments(): void
    {
        // Neutralise l'ambiguïté de l'ordre 2 du setUp (son horaire "aujourd'hui 11h"
        // peut être passé ou futur selon l'heure d'exécution du test) : seuls les
        // rendez-vous ajoutés ci-dessous comptent pour cette assertion.
        $this->db->update('order_appointments', ['status' => 'cancelled'], 'order_id = ?', [2]);

        // Service "Pharmacie et alimentation" (seul slug où le stock a du sens) avec un
        // article en stock bas et un article suffisamment approvisionné.
        $this->db->insert('services', ['id' => 1, 'slug' => 'pharmacie-alimentation']);
        $this->db->insert('service_options', ['service_id' => 1, 'label' => 'Vermifuge', 'stock_quantity' => 3]);
        $this->db->insert('service_options', ['service_id' => 1, 'label' => 'Croquettes', 'stock_quantity' => 25]);

        // Autre service (une prestation) : un stock bas éventuel n'y compte jamais.
        $this->db->insert('services', ['id' => 2, 'slug' => 'toilettage']);
        $this->db->insert('service_options', ['service_id' => 2, 'label' => 'Taille chat', 'stock_quantity' => null]);

        // Rendez-vous d'hier, toujours "validated" : en retard.
        $yesterday = (new DateTimeImmutable('yesterday'))->format('Y-m-d');
        $this->db->insert('orders', ['id' => 4]);
        $this->db->insert('order_appointments', ['order_id' => 4, 'starts_at' => $yesterday . ' 09:00:00', 'status' => 'validated', 'payment_status' => 'unpaid']);
        // Rendez-vous de demain : jamais en retard, même non traité.
        $tomorrow = (new DateTimeImmutable('tomorrow'))->format('Y-m-d');
        $this->db->insert('orders', ['id' => 5]);
        $this->db->insert('order_appointments', ['order_id' => 5, 'starts_at' => $tomorrow . ' 09:00:00', 'status' => 'draft', 'payment_status' => 'unpaid']);

        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'dashboard/index',
            $this->callback(static fn (array $data): bool => $data['lowStockCount'] === 1
                && $data['lateOrdersCount'] === 1)
        );
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['hasRole', 'view'])->getMock();
        $auth->method('hasRole')->with('manager', 'admin')->willReturn(true);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);

        (new DashboardController($app, $auth, $this->db))->index();
    }
}
