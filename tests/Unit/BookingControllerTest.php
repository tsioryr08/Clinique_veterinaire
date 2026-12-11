<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\BookingController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use DateTimeImmutable;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class BookingControllerTest extends TestCase
{
    private string $dbPath;
    private SimplePdo $db;
    /** @var array<string,mixed> */
    private array $sessionData = [];

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_booking_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]));
        $this->db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT)');
        $this->db->exec('CREATE TABLE customers (id INTEGER PRIMARY KEY, user_id INTEGER, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE animals (id INTEGER PRIMARY KEY, customer_id INTEGER, name TEXT, species TEXT, breed TEXT, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE services (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, short_description TEXT, price_from INTEGER, duration_minutes INTEGER, image TEXT, is_active INTEGER, deleted_at TEXT, sort_order INTEGER)');
        $this->db->exec('CREATE TABLE service_options (id INTEGER PRIMARY KEY, service_id INTEGER, label TEXT, price INTEGER, sort_order INTEGER)');
        $this->db->exec('CREATE TABLE service_categories (id INTEGER PRIMARY KEY, name TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE service_category_links (service_id INTEGER, category_id INTEGER)');
        $this->db->exec('CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_id INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE order_appointments (order_id INTEGER PRIMARY KEY, animal_id INTEGER, created_by INTEGER, starts_at TEXT, ends_at TEXT, status TEXT, payment_method TEXT, payment_status TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)');
        $this->db->exec('CREATE TABLE order_lines (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, service_id INTEGER, service_option_id INTEGER, service_name TEXT, option_label TEXT, unit_price INTEGER, duration_minutes INTEGER, quantity INTEGER)');

        $this->db->insert('users', ['id' => 1, 'email' => 'user@example.mg']);
        $this->db->insert('customers', ['id' => 1, 'user_id' => 1]);
        $this->db->insert('animals', ['id' => 1, 'customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('services', [
            'id' => 1, 'slug' => 'toilettage', 'name' => 'Toilettage', 'short_description' => 'Soin',
            'price_from' => 20000, 'duration_minutes' => 30, 'is_active' => 1, 'sort_order' => 1,
        ]);
        $this->db->insert('service_options', ['id' => 1, 'service_id' => 1, 'label' => 'Grand chien', 'price' => 40000, 'sort_order' => 1]);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testAdminCannotStartBooking(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['redirect', 'render'])->getMock();
        $app->expects($this->once())->method('redirect')->with('/');
        $app->expects($this->never())->method('render');

        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'flash'])->getMock();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'admin@example.mg', 'role' => 'admin']);
        $auth->expects($this->once())->method('flash')
            ->with('err', 'La réservation en ligne est réservée aux comptes clients.');

        $controller = new BookingController($app, $auth, $this->db, $this->createStub(Session::class));
        $controller->start();
    }

    public function testAdminCannotSubmitBooking(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['redirect', 'request'])->getMock();
        $app->expects($this->once())->method('redirect')->with('/');
        $app->expects($this->never())->method('request');

        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'flash', 'validCsrf'])->getMock();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'admin@example.mg', 'role' => 'admin']);
        $auth->expects($this->once())->method('flash')
            ->with('err', 'La réservation en ligne est réservée aux comptes clients.');
        $auth->expects($this->never())->method('validCsrf');

        $controller = new BookingController($app, $auth, $this->db, $this->createStub(Session::class));
        $controller->submit();
    }

    public function testFourStepFlowStoresServerCalculatedPriceAndCreatesDraftAppointment(): void
    {
        $request = new Request();
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('render');
        $redirects = [];
        $app->method('redirect')->willReturnCallback(static function (string $path) use (&$redirects): void {
            $redirects[] = $path;
        });

        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'view', 'validCsrf', 'flash'])->getMock();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'user@example.mg', 'role' => 'user']);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        $auth->method('validCsrf')->willReturn(true);

        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete'])->getMock();
        $session->method('get')->willReturnCallback(fn (string $key) => $this->sessionData[$key] ?? null);
        $session->method('set')->willReturnCallback(function (string $key, mixed $value): Session {
            $this->sessionData[$key] = $value;
            return $this->createStub(Session::class);
        });
        $session->method('delete')->willReturnCallback(function (string $key): Session {
            unset($this->sessionData[$key]);
            return $this->createStub(Session::class);
        });

        $controller = new BookingController($app, $auth, $this->db, $session);
        $request->data = new Collection(['csrf' => 'token', 'step' => '1', 'service_ids' => ['1'], 'option_ids' => ['1' => '1']]);
        $controller->submit();

        $request->data = new Collection(['csrf' => 'token', 'step' => '2', 'animal_id' => '1']);
        $controller->submit();

        $slot = (new DateTimeImmutable('tomorrow'))->setTime(10, 0);
        while ((int) $slot->format('N') === 7) {
            $slot = $slot->modify('+1 day');
        }
        $request->data = new Collection(['csrf' => 'token', 'step' => '3', 'starts_at' => $slot->format('Y-m-d H:i')]);
        $controller->submit();

        $draft = $this->sessionData['booking_draft'];
        $request->data = new Collection([
            'csrf' => 'token', 'step' => '4', 'confirmation_token' => $draft['confirmation_token'],
            'unit_price' => '1',
        ]);
        $controller->submit();

        $order = $this->db->fetchRow('SELECT o.id, a.status FROM orders o JOIN order_appointments a ON a.order_id = o.id');
        $line = $this->db->fetchRow('SELECT service_name, option_label, unit_price FROM order_lines');
        $this->assertNotNull($order);
        $this->assertSame('draft', $order->getData()['status']);
        $this->assertNotNull($line);
        $this->assertSame('Toilettage', $line->getData()['service_name']);
        $this->assertSame('Grand chien', $line->getData()['option_label']);
        $this->assertSame(40000, (int) $line->getData()['unit_price']);
        $this->assertSame(['/rdv?step=2', '/rdv?step=3', '/rdv?step=4', '/commandes/1'], $redirects);
        $this->assertArrayNotHasKey('booking_draft', $this->sessionData);
    }

    public function testSlotThatOverlapsAnotherAppointmentIsRejected(): void
    {
        $slot = (new DateTimeImmutable('tomorrow'))->setTime(10, 0);
        while ((int) $slot->format('N') === 7) {
            $slot = $slot->modify('+1 day');
        }
        $start = $slot->format('Y-m-d H:i:s');
        $this->db->insert('orders', ['id' => 1, 'customer_id' => 1]);
        $this->db->insert('order_appointments', [
            'order_id' => 1, 'animal_id' => 1, 'created_by' => 1,
            'starts_at' => $start, 'ends_at' => $slot->modify('+30 minutes')->format('Y-m-d H:i:s'),
            'status' => 'validated', 'payment_method' => 'on_site', 'payment_status' => 'unpaid',
        ]);
        $this->sessionData['booking_draft'] = [
            'service_ids' => [1],
            'option_ids' => [],
            'animal_id' => 1,
        ];

        $request = new Request();
        $request->data = new Collection(['csrf' => 'token', 'step' => '3', 'starts_at' => $slot->format('Y-m-d H:i')]);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render', 'redirect', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'booking/step3',
            $this->callback(static fn (array $data): bool => isset($data['errors']['starts_at'])
                && str_contains($data['errors']['starts_at'], 'n’est plus disponible'))
        );
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['user', 'view', 'validCsrf'])->getMock();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'user@example.mg', 'role' => 'user']);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        $auth->method('validCsrf')->willReturn(true);
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])->getMock();
        $session->method('get')->willReturnCallback(fn (string $key) => $this->sessionData[$key] ?? null);
        $controller = new BookingController($app, $auth, $this->db, $session);

        $controller->submit();
    }
}
