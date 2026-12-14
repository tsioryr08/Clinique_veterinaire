<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AccueilController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class AccueilControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_accueil_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE services (
                id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
                short_description TEXT NOT NULL, description TEXT NOT NULL, price_from INTEGER NOT NULL,
                duration_minutes INTEGER, image TEXT, is_active INTEGER NOT NULL DEFAULT 1,
                deleted_at TEXT, sort_order INTEGER NOT NULL DEFAULT 0
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL, name TEXT NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 0, is_active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_options (
                id INTEGER PRIMARY KEY AUTOINCREMENT, service_id INTEGER NOT NULL,
                label TEXT NOT NULL, price INTEGER NOT NULL, sort_order INTEGER NOT NULL DEFAULT 0
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_category_links (
                service_id INTEGER PRIMARY KEY, category_id INTEGER NOT NULL
            )'
        );
        $this->db->insert('service_categories', [
            'slug' => 'soins', 'name' => 'Soins', 'sort_order' => 1,
        ]);
        $this->db->insert('services', [
            'slug' => 'toilettage', 'name' => 'Toilettage', 'short_description' => '...', 'description' => '...',
            'price_from' => 25000, 'duration_minutes' => 60, 'image' => null, 'is_active' => 1, 'sort_order' => 1,
        ]);
        $this->db->insert('service_category_links', ['service_id' => 1, 'category_id' => 1]);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /**
     * @param array{id:int,email:string,role:string}|null $user
     * @return Auth&\PHPUnit\Framework\MockObject\MockObject
     */
    private function mockAuth(?array $user = null)
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        $auth->method('user')->willReturn($user);
        return $auth;
    }

    public function testIndexPassesActiveServicesToView(): void
    {
        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'accueil',
            $this->callback(static fn (array $d) => count($d['services']) === 1
                && $d['services'][0]['slug'] === 'toilettage'
                && $d['services'][0]['price_from'] === 25000
                && $d['services'][0]['category_name'] === 'Soins'
                && count($d['categories']) === 1)
        );

        (new AccueilController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testIndexFiltersPublicServicesBySelectedCategory(): void
    {
        $request = new Request();
        $request->query = new Collection(['category' => 'soins']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'accueil',
            $this->callback(static fn (array $d) => $d['selectedCategory'] === 'soins'
                && count($d['services']) === 1)
        );

        (new AccueilController($app, $this->mockAuth(), $this->db))->index();
    }

    public function testIndexPassesFirstNameFromCustomerRecord(): void
    {
        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER,
                first_name TEXT NOT NULL, deleted_at TEXT
            )'
        );
        $this->db->insert('customers', ['user_id' => 7, 'first_name' => 'Hanta']);

        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'accueil',
            $this->callback(static fn (array $d) => $d['firstName'] === 'Hanta')
        );

        (new AccueilController($app, $this->mockAuth(['id' => 7, 'email' => 'hanta@example.mg', 'role' => 'user']), $this->db))->index();
    }

    public function testIndexPassesNullFirstNameWhenNoCustomerRecord(): void
    {
        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER,
                first_name TEXT NOT NULL, deleted_at TEXT
            )'
        );

        $request = new Request();
        $request->query = new Collection([]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'accueil',
            $this->callback(static fn (array $d) => $d['firstName'] === null)
        );

        (new AccueilController($app, $this->mockAuth(['id' => 1, 'email' => 'admin@clinique.mg', 'role' => 'admin']), $this->db))->index();
    }

    public function testRdvAcceptsKnownServiceSlug(): void
    {
        $request = new Request();
        $request->query = new Collection(['service' => 'toilettage']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'rdv',
            $this->callback(static fn (array $d) => $d['service']['slug'] === 'toilettage')
        );

        (new AccueilController($app, $this->mockAuth(), $this->db))->rdv();
    }

    public function testRdvIgnoresUnknownServiceSlug(): void
    {
        // Un slug absent de la base (ou une tentative d'injection) ne doit jamais planter /rdv :
        // il est simplement traité comme "aucun service choisi".
        $request = new Request();
        $request->query = new Collection(['service' => "'; DROP TABLE services; --"]);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'rdv',
            $this->callback(static fn (array $d) => $d['service'] === null)
        );

        (new AccueilController($app, $this->mockAuth(), $this->db))->rdv();

        // La table existe toujours : la requête est restée paramétrée.
        $this->assertSame(1, (int) $this->db->fetchField('SELECT COUNT(*) FROM services'));
    }
}
