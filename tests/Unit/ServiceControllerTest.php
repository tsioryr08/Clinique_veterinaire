<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ServiceController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class ServiceControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_services_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE services (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                slug TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                short_description TEXT NOT NULL,
                description TEXT NOT NULL,
                price_from INTEGER NOT NULL,
                duration_minutes INTEGER,
                image TEXT,
                is_active INTEGER NOT NULL DEFAULT 1,
                deleted_at TEXT,
                sort_order INTEGER NOT NULL DEFAULT 0
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_options (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                service_id INTEGER NOT NULL,
                label TEXT NOT NULL,
                price INTEGER NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 0
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT, slug TEXT NOT NULL, name TEXT NOT NULL,
                sort_order INTEGER NOT NULL DEFAULT 0, is_active INTEGER NOT NULL DEFAULT 1, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE service_category_links (
                service_id INTEGER PRIMARY KEY, category_id INTEGER NOT NULL
            )'
        );
        $this->db->insert('service_categories', ['slug' => 'soins', 'name' => 'Soins']);
        $this->db->insert('services', [
            'slug' => 'toilettage', 'name' => 'Toilettage', 'short_description' => 'Bain et coupe.',
            'description' => 'Description complète.', 'price_from' => 25000, 'duration_minutes' => 60,
            'image' => 'services/toilettage.jpg', 'is_active' => 1, 'sort_order' => 1,
        ]);
        $this->db->insert('service_category_links', ['service_id' => 1, 'category_id' => 1]);
        $this->db->insert('services', [
            'slug' => 'service-desactive', 'name' => 'Désactivé', 'short_description' => '...',
            'description' => '...', 'price_from' => 1000, 'duration_minutes' => null,
            'image' => null, 'is_active' => 0, 'sort_order' => 2,
        ]);
        $this->db->insert('service_options', ['service_id' => 1, 'label' => 'Petit chien', 'price' => 25000, 'sort_order' => 1]);
        $this->db->insert('service_options', ['service_id' => 1, 'label' => 'Chat', 'price' => 20000, 'sort_order' => 2]);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testActiveServicesExcludesDisabledAndOrdersBySortOrder(): void
    {
        $services = ServiceController::activeServices($this->db);
        $this->assertCount(1, $services);
        $this->assertSame('toilettage', $services[0]['slug']);
        $this->assertSame('Soins', $services[0]['category_name']);
        $this->assertSame(20000, (int) $services[0]['price_from']);
    }

    public function testActiveServicesCanFilterCategory(): void
    {
        $services = ServiceController::activeServices($this->db, 'soins');
        $this->assertCount(1, $services);
        $this->assertSame('toilettage', $services[0]['slug']);
        $this->assertSame([], ServiceController::activeServices($this->db, 'autre'));
    }

    public function testFindActiveBySlugReturnsNullForUnknownOrMalformedSlug(): void
    {
        $this->assertNull(ServiceController::findActiveBySlug($this->db, 'inexistant'));
        $this->assertNull(ServiceController::findActiveBySlug($this->db, 'service-desactive'));
        // Liste blanche : un slug qui ne respecte pas [a-z0-9-]+ (ex. tentative d'injection) est rejeté sans toucher la base.
        $this->assertNull(ServiceController::findActiveBySlug($this->db, "toilettage' OR '1'='1"));
    }

    public function testFindActiveBySlugReturnsServiceData(): void
    {
        $service = ServiceController::findActiveBySlug($this->db, 'toilettage');
        $this->assertNotNull($service);
        $this->assertSame('Toilettage', $service['name']);
        $this->assertSame(20000, (int) $service['price_from']);
    }

    public function testShowRendersServiceWithOptions(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'services/show',
                $this->callback(function (array $data): bool {
                    return $data['service']['slug'] === 'toilettage'
                        && count($data['options']) === 2
                        && $data['service']['price_from'] === 20000;
                })
            );

        $auth = $this->getMockBuilder(Auth::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['view'])
            ->getMock();
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);

        $controller = new ServiceController($app, $auth, $this->db);
        $controller->show('toilettage');
    }

    public function testShowHaltsWith404ForUnknownSlug(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'halt'])
            ->getMock();

        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        $app->expects($this->never())->method('render');

        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();

        $controller = new ServiceController($app, $auth, $this->db);
        $controller->show('inexistant');
    }
}
