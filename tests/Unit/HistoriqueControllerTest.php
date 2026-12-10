<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\HistoriqueController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Couvre le filtrage par rôle (Utilisateur : seulement les événements de ses
 * propres animaux, via jointure SQL ; Gestionnaire : tous), et les filtres
 * (animal, type, période).
 */
class HistoriqueControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_historique_' . uniqid('', true) . '.sqlite';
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
            'CREATE TABLE animal_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT, animal_id INTEGER NOT NULL, type TEXT NOT NULL,
                event_date TEXT NOT NULL, description TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
            )'
        );
        // Client 1 (user_id 10 = Hanta) -> animal 1 ; client 2 (user_id 20 = Mamy) -> animal 2.
        $this->db->insert('customers', ['user_id' => 10, 'first_name' => 'Hanta', 'last_name' => 'Rakoto', 'phone' => '034 1']);
        $this->db->insert('customers', ['user_id' => 20, 'first_name' => 'Mamy', 'last_name' => 'Andria', 'phone' => '034 2']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('animals', ['customer_id' => 2, 'name' => 'Mimi', 'species' => 'Chat']);

        $this->db->insert('animal_events', ['animal_id' => 1, 'type' => 'vaccination', 'event_date' => '2026-01-10', 'description' => 'Vaccin rage']);
        $this->db->insert('animal_events', ['animal_id' => 1, 'type' => 'visite', 'event_date' => '2026-05-01', 'description' => 'Consultation']);
        $this->db->insert('animal_events', ['animal_id' => 2, 'type' => 'medicament', 'event_date' => '2026-03-15', 'description' => 'Vermifuge']);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth(int $userId, string $role)
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        $auth->method('user')->willReturn(['id' => $userId, 'email' => 'x@x.mg', 'role' => $role]);
        $auth->method('hasRole')->willReturnCallback(static fn (string ...$roles) => in_array($role, $roles, true));
        return $auth;
    }

    /**
     * @param array<string,mixed> $query
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function mockApp(array $query = [])
    {
        $request = new Request();
        $request->query = new Collection($query);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    public function testUserSeesOnlyHerOwnAnimalsEvents(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => count($d['events']) === 2
                && $d['events'][0]['animal_id'] === 1 && $d['events'][1]['animal_id'] === 1)
        );

        (new HistoriqueController($app, $this->mockAuth(10, 'user'), $this->db))->index();
    }

    public function testManagerSeesEventsForAllAnimalsWithOwnerName(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => count($d['events']) === 3 && $d['manager'] === true
                && isset($d['events'][0]['owner_first_name']))
        );

        (new HistoriqueController($app, $this->mockAuth(99, 'manager'), $this->db))->index();
    }

    public function testFilterByAnimalIsScopedToOwnAnimalsForUser(): void
    {
        // Mamy (propriétaire de l'animal 2) tente de filtrer sur l'animal 1 (celui de Hanta) : aucun résultat.
        $app = $this->mockApp(['animal' => '1']);
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => count($d['events']) === 0)
        );

        (new HistoriqueController($app, $this->mockAuth(20, 'user'), $this->db))->index();
    }

    public function testFilterByTypeAppliesWhitelist(): void
    {
        $app = $this->mockApp(['type' => 'visite']);
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => count($d['events']) === 1 && $d['events'][0]['type'] === 'visite')
        );

        (new HistoriqueController($app, $this->mockAuth(10, 'user'), $this->db))->index();
    }

    public function testUnknownTypeFilterIsIgnoredNotPassedRawToSql(): void
    {
        $app = $this->mockApp(['type' => "'; DROP TABLE animal_events; --"]);
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => $d['typeFilter'] === '' && count($d['events']) === 2)
        );

        (new HistoriqueController($app, $this->mockAuth(10, 'user'), $this->db))->index();
    }

    public function testFilterByDateRange(): void
    {
        $app = $this->mockApp(['du' => '2026-02-01', 'au' => '2026-04-01']);
        $app->expects($this->once())->method('render')->with(
            'historique/index',
            $this->callback(static fn (array $d) => count($d['events']) === 1 && $d['events'][0]['type'] === 'medicament')
        );

        (new HistoriqueController($app, $this->mockAuth(99, 'manager'), $this->db))->index();
    }

    public function testUserWithoutCustomerRecordIsRedirectedToProfil(): void
    {
        $app = $this->mockApp();
        $app->expects($this->never())->method('render');
        $app->expects($this->once())->method('redirect')->with('/profil');

        (new HistoriqueController($app, $this->mockAuth(999, 'user'), $this->db))->index();
    }
}
