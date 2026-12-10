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
    private function mockApp(array $query)
    {
        $request = new Request();
        $request->query = new Collection($query);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'request'])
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
}
