<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AnimalController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Couvre le filtrage par rôle (Utilisateur : seulement ses animaux, via jointure SQL ;
 * Gestionnaire : tous), l'accès croisé (404) et la validation des champs.
 */
class AnimalControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_animaux_' . uniqid('', true) . '.sqlite';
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
            'CREATE TABLE animal_photos (
                id INTEGER PRIMARY KEY AUTOINCREMENT, animal_id INTEGER NOT NULL, filename TEXT NOT NULL UNIQUE,
                original_name TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
            )'
        );
        $this->db->exec(
            'CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, target_type TEXT, target_id INTEGER,
                target_label TEXT, actor_user_id INTEGER, actor_email TEXT, details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        // Client 1 (user_id 10 = Hanta) possède l'animal 1 ; client 2 (user_id 20 = Mamy) possède l'animal 2.
        $this->db->insert('customers', ['user_id' => 10, 'first_name' => 'Hanta', 'last_name' => 'Rakoto', 'phone' => '034 1']);
        $this->db->insert('customers', ['user_id' => 20, 'first_name' => 'Mamy', 'last_name' => 'Andria', 'phone' => '034 2']);
        $this->db->insert('animals', ['customer_id' => 1, 'name' => 'Rex', 'species' => 'Chien']);
        $this->db->insert('animals', ['customer_id' => 2, 'name' => 'Mimi', 'species' => 'Chat']);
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
    private function mockApp(array $query = [], ?Request $request = null)
    {
        $request = $request ?? new Request();
        $request->query = new Collection($query);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    public function testUserOnlySeesOwnAnimals(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'animaux/index',
            $this->callback(static fn (array $d) => count($d['animals']) === 1 && $d['animals'][0]['name'] === 'Rex')
        );
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->index();
    }

    public function testManagerSeesAllAnimalsWithOwnerName(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'animaux/index',
            $this->callback(static fn (array $d) => count($d['animals']) === 2)
        );
        (new AnimalController($app, $this->mockAuth(99, 'manager'), $this->db))->index();
    }

    public function testUserWithoutCustomerRecordIsRedirectedToProfil(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('redirect')->with('/profil');
        $app->expects($this->never())->method('render');
        (new AnimalController($app, $this->mockAuth(999, 'user'), $this->db))->index();
    }

    public function testUserCannotAccessAnotherUsersAnimal(): void
    {
        // Hanta (customer 1) essaie d'ouvrir l'animal 2, qui appartient à Mamy (customer 2) : 404.
        $app = $this->mockApp();
        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        $app->expects($this->never())->method('render');
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->show('2');
    }

    public function testUserCanAccessOwnAnimal(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'animaux/show',
            $this->callback(static fn (array $d) => $d['animal']['name'] === 'Rex')
        );
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->show('1');
    }

    public function testManagerCanAccessAnyAnimal(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'animaux/show',
            $this->callback(static fn (array $d) => $d['animal']['name'] === 'Mimi')
        );
        (new AnimalController($app, $this->mockAuth(99, 'manager'), $this->db))->show('2');
    }

    public function testShowUnknownIdHalts404(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        (new AnimalController($app, $this->mockAuth(99, 'manager'), $this->db))->show('999');
    }

    public function testValidateRejectsInvalidSpeciesAndFutureBirthDate(): void
    {
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $errors = AnimalController::validate(['name' => 'Rex', 'species' => 'Dinosaure', 'breed' => '', 'birth_date' => $tomorrow]);
        $this->assertArrayHasKey('species', $errors);
        $this->assertArrayHasKey('birth_date', $errors);
    }

    public function testValidateAcceptsCorrectData(): void
    {
        $errors = AnimalController::validate(['name' => 'Rex', 'species' => 'Chien', 'breed' => 'Boxer', 'birth_date' => '2020-01-01']);
        $this->assertSame([], $errors);
    }

    public function testStoreAlwaysUsesSessionCustomerIdForUserRegardlessOfPostedValue(): void
    {
        $request = new Request();
        // Hanta (customer_id réel = 1) tente de poster customer_id=2 (celui de Mamy) : doit être ignoré.
        $request->data = new Collection([
            'csrf' => 'x', 'name' => 'Nouveau', 'species' => 'Chat', 'breed' => '', 'birth_date' => '', 'customer_id' => '2',
        ]);
        $app = $this->mockApp([], $request);
        $app->method('redirect');

        $auth = $this->mockAuth(10, 'user');
        $auth->method('validCsrf')->willReturn(true);

        (new AnimalController($app, $auth, $this->db))->store();

        $row = $this->db->fetchRow('SELECT customer_id FROM animals WHERE name = ?', ['Nouveau']);
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row->getData()['customer_id']);
    }

    private function storageDir(): string
    {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'animals';
    }

    public function testOwnerCanFetchHerPhotoAndCrossOwnerGets404(): void
    {
        $filename = 'test_' . bin2hex(random_bytes(6)) . '.webp';
        $path = $this->storageDir() . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($path, 'contenu factice pour le test');

        $this->db->insert('animal_photos', ['animal_id' => 1, 'filename' => $filename, 'original_name' => 'rex.jpg']);
        $photoId = (int) $this->db->fetchField('SELECT id FROM animal_photos WHERE filename = ?', [$filename]);

        try {
            // Hanta (propriétaire de l'animal 1) accède à sa photo.
            $response = new Response();
            $app = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['response', 'halt'])
                ->getMock();
            $app->method('response')->willReturn($response);
            (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->photo((string) $photoId);
            $this->assertSame('contenu factice pour le test', $response->getBody());
            $this->assertSame('image/webp', $response->getHeader('Content-Type'));
            $this->assertSame('nosniff', $response->getHeader('X-Content-Type-Options'));

            // Mamy (propriétaire de l'animal 2, pas de l'animal 1) : 404, jamais le contenu.
            $app2 = $this->getMockBuilder(Engine::class)
                ->disableOriginalConstructor()
                ->addMethods(['response', 'halt'])
                ->getMock();
            $app2->expects($this->once())->method('halt')->with(404, $this->anything());
            (new AnimalController($app2, $this->mockAuth(20, 'user'), $this->db))->photo((string) $photoId);
        } finally {
            @unlink($path);
        }
    }

    public function testDeletePhotoRemovesFileAndMakesItUnreachableAfterwards(): void
    {
        $filename = 'test_' . bin2hex(random_bytes(6)) . '.webp';
        $path = $this->storageDir() . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($path, 'contenu factice pour le test');
        $this->db->insert('animal_photos', ['animal_id' => 1, 'filename' => $filename, 'original_name' => 'rex.jpg']);
        $photoId = (int) $this->db->fetchField('SELECT id FROM animal_photos WHERE filename = ?', [$filename]);

        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('redirect')->with('/animaux/1');

        $auth = $this->mockAuth(10, 'user');
        $auth->method('validCsrf')->willReturn(true);

        (new AnimalController($app, $auth, $this->db))->deletePhoto((string) $photoId);

        $this->assertFileDoesNotExist($path);
        $row = $this->db->fetchRow('SELECT deleted_at FROM animal_photos WHERE id = ?', [$photoId]);
        $this->assertNotNull($row);
        $this->assertNotNull($row->getData()['deleted_at']);

        // La photo supprimée n'est plus accessible, même pour la propriétaire.
        $response = new Response();
        $app2 = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['response', 'halt'])
            ->getMock();
        $app2->method('response')->willReturn($response);
        $app2->expects($this->once())->method('halt')->with(404, $this->anything());
        (new AnimalController($app2, $this->mockAuth(10, 'user'), $this->db))->photo((string) $photoId);
    }

    public function testConfirmDeleteUnknownOrCrossOwnerAnimalHalts404(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        $app->expects($this->never())->method('render');
        // Hanta (customer 1) essaie de confirmer la suppression de l'animal de Mamy (customer 2).
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->confirmDelete('2');
    }

    public function testConfirmDeleteRendersForOwnAnimal(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('render')->with(
            'animaux/delete',
            $this->callback(static fn (array $d) => $d['animal']['name'] === 'Rex')
        );
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->confirmDelete('1');
    }

    public function testDeleteSetsDeletedAtAndRedirects(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/animaux');

        $auth = $this->mockAuth(10, 'user');
        $auth->method('validCsrf')->willReturn(true);

        (new AnimalController($app, $auth, $this->db))->delete('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM animals WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNotNull($row->getData()['deleted_at']);

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'animal.soft_deleted' AND target_id = 1");
        $this->assertNotNull($log);
        $this->assertSame('Rex', $log->getData()['target_label']);
        $this->assertSame('x@x.mg', $log->getData()['actor_email']);
    }

    public function testDeleteWithInvalidCsrfHalts403AndDoesNotSoftDeleteAnimal(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'mauvais']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        // mockAuth() ne configure pas validCsrf() ici : un mock non configuré
        // renvoie null (donc refusé) — exactement le cas d'un jeton invalide.
        (new AnimalController($app, $this->mockAuth(10, 'user'), $this->db))->delete('1');

        $row = $this->db->fetchRow('SELECT deleted_at FROM animals WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);
    }

    public function testDeleteOfAnotherOwnersAnimalHalts404AndDoesNotDelete(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('halt')->with(404, $this->anything());
        $app->expects($this->never())->method('redirect');

        $auth = $this->mockAuth(10, 'user');
        $auth->method('validCsrf')->willReturn(true);

        // Hanta (customer 1) ne peut pas supprimer l'animal de Mamy (customer 2, id 2).
        (new AnimalController($app, $auth, $this->db))->delete('2');

        $row = $this->db->fetchRow('SELECT deleted_at FROM animals WHERE id = 2');
        $this->assertNotNull($row);
        $this->assertNull($row->getData()['deleted_at']);
    }

    public function testManagerCanDeleteAnyAnimal(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/animaux');

        $auth = $this->mockAuth(99, 'manager');
        $auth->method('validCsrf')->willReturn(true);

        (new AnimalController($app, $auth, $this->db))->delete('2');

        $row = $this->db->fetchRow('SELECT deleted_at FROM animals WHERE id = 2');
        $this->assertNotNull($row);
        $this->assertNotNull($row->getData()['deleted_at']);
    }
}
