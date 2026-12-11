<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ServiceAdminController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

class ServiceAdminControllerTest extends TestCase
{
    private string $dbPath;
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_service_admin_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]));
        $this->db->exec('CREATE TABLE services (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, short_description TEXT, description TEXT, price_from INTEGER, duration_minutes INTEGER, image TEXT, is_active INTEGER, deleted_at TEXT, sort_order INTEGER)');
        $this->db->exec('CREATE TABLE service_categories (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, is_active INTEGER, deleted_at TEXT)');
        $this->db->exec('CREATE TABLE service_category_links (service_id INTEGER, category_id INTEGER)');
        $this->db->insert('service_categories', ['id' => 1, 'slug' => 'soins', 'name' => 'Soins', 'is_active' => 1]);
        $this->db->insert('services', [
            'id' => 1, 'slug' => 'toilettage', 'name' => 'Toilettage', 'short_description' => 'Soin',
            'description' => 'Description', 'price_from' => 25000, 'duration_minutes' => 30,
            'is_active' => 1, 'sort_order' => 1,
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

    /** @return array<string,string|int> */
    private function validFields(): array
    {
        return [
            'slug' => 'nouveau-service',
            'name' => 'Nouveau service',
            'short_description' => 'Résumé',
            'description' => 'Description complète',
            'price_from' => '0',
            'duration_minutes' => '30',
            'image' => 'services/nouveau.webp',
            'sort_order' => '1',
            'category_id' => '1',
            'is_active' => 1,
        ];
    }

    public function testServerValidationAcceptsZeroPriceAndValidImage(): void
    {
        $this->assertSame([], ServiceAdminController::validateService($this->validFields(), null, $this->db));
    }

    public function testServerValidationRejectsDecimalPriceAndTraversalImage(): void
    {
        $fields = $this->validFields();
        $fields['price_from'] = '12.5';
        $fields['image'] = 'services/../../private.svg';

        $errors = ServiceAdminController::validateService($fields, null, $this->db);

        $this->assertArrayHasKey('price_from', $errors);
        $this->assertArrayHasKey('image', $errors);
    }

    public function testRemovingAServiceMarksItDeletedWithoutDeletingItsRow(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'valid']);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/gestion/services');
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()
            ->onlyMethods(['validCsrf', 'flash'])->getMock();
        $auth->method('validCsrf')->with('valid')->willReturn(true);
        $auth->expects($this->once())->method('flash')->with('ok', $this->anything());

        (new ServiceAdminController($app, $auth, $this->db))->deactivateService('1');

        $row = $this->db->fetchRow('SELECT is_active, deleted_at FROM services WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertSame(0, (int) $row->getData()['is_active']);
        $this->assertNotNull($row->getData()['deleted_at']);
    }
}
