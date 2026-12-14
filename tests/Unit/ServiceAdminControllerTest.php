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
        $this->db->exec('CREATE TABLE service_options (id INTEGER PRIMARY KEY, service_id INTEGER, label TEXT, price INTEGER, sort_order INTEGER, stock_quantity INTEGER)');
        $this->db->insert('service_categories', ['id' => 1, 'slug' => 'soins', 'name' => 'Soins', 'is_active' => 1]);
        $this->db->insert('services', [
            'id' => 1, 'slug' => 'toilettage', 'name' => 'Toilettage', 'short_description' => 'Soin',
            'description' => 'Description', 'price_from' => 25000, 'duration_minutes' => 30,
            'is_active' => 1, 'sort_order' => 1,
        ]);
        $this->db->insert('service_category_links', ['service_id' => 1, 'category_id' => 1]);

        $this->db->insert('service_categories', ['id' => 2, 'slug' => 'pharmacie-alimentation', 'name' => 'Pharmacie et alimentation', 'is_active' => 1]);
        $this->db->insert('services', [
            'id' => 2, 'slug' => 'pharmacie-alimentation', 'name' => 'Pharmacie et alimentation', 'short_description' => 'Pharmacie',
            'description' => 'Description', 'price_from' => 5000, 'duration_minutes' => null,
            'is_active' => 1, 'sort_order' => 2,
        ]);
        $this->db->insert('service_category_links', ['service_id' => 2, 'category_id' => 2]);
        $this->db->insert('service_options', ['service_id' => 1, 'label' => 'Petit chien', 'price' => 25000, 'sort_order' => 1, 'stock_quantity' => null]);
        $this->db->insert('service_options', ['service_id' => 2, 'label' => 'Vermifuge', 'price' => 8000, 'sort_order' => 1, 'stock_quantity' => 3]);
        $this->db->insert('service_options', ['service_id' => 2, 'label' => 'Croquettes 10kg', 'price' => 45000, 'sort_order' => 2, 'stock_quantity' => 25]);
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

    /**
     * @param array<string,mixed> $query
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function mockApp(array $query = [])
    {
        $request = new Request();
        $request->query = new Collection($query);
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->addMethods(['request', 'render'])->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth()
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    public function testPharmacyStockListsOnlyArticlesOfThePharmacyCategory(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'gestion/pharmacie/index',
            $this->callback(static function (array $data): bool {
                $labels = array_map(static fn ($a) => $a['label'], $data['articles']);
                return count($data['articles']) === 2
                    && in_array('Vermifuge', $labels, true)
                    && in_array('Croquettes 10kg', $labels, true)
                    && !$data['onlyLow'];
            })
        );

        (new ServiceAdminController($app, $this->mockAuth(), $this->db))->pharmacyStock();
    }

    public function testPharmacyStockFilterKeepsOnlyLowStockArticles(): void
    {
        $app = $this->mockApp(['filtre' => 'bas']);
        $app->expects($this->once())->method('render')->with(
            'gestion/pharmacie/index',
            $this->callback(static fn (array $data): bool => count($data['articles']) === 1
                && $data['articles'][0]['label'] === 'Vermifuge'
                && $data['onlyLow'])
        );

        (new ServiceAdminController($app, $this->mockAuth(), $this->db))->pharmacyStock();
    }
}
