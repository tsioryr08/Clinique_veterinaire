<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/**
 * Couvre surtout la redirection de retour de /login : seuls des chemins
 * internes doivent être acceptés (protection contre l'open redirect).
 */
class AuthControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_auth_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "user",
                deleted_at TEXT
            )'
        );
        $this->db->insert('users', [
            'email' => 'hanta@example.mg',
            'password_hash' => password_hash('Clinique2026!', PASSWORD_DEFAULT),
            'role' => 'user',
        ]);
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /** @param array<string,mixed> $post */
    private function buildRequest(array $post): Request
    {
        // Un Request "par défaut" initialise toutes ses propriétés typées depuis les
        // superglobales ; on remplace ensuite juste les données qui nous intéressent.
        $request = new Request();
        $request->data = new Collection($post);
        return $request;
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockApp(Request $request)
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect', 'request'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth()
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('validCsrf')->willReturn(true);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    public function testLoginRedirectsToSafeInternalPathWhenProvided(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'hanta@example.mg',
            'password' => 'Clinique2026!',
            'redirect' => '/rdv?service=toilettage',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('redirect')->with('/rdv?service=toilettage');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('login');

        (new AuthController($app, $auth, $this->db))->login();
    }

    /** @dataProvider unsafeRedirectProvider */
    public function testLoginIgnoresExternalOrMalformedRedirect(string $unsafe): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'hanta@example.mg',
            'password' => 'Clinique2026!',
            'redirect' => $unsafe,
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('redirect')->with('/');

        (new AuthController($app, $this->mockAuth(), $this->db))->login();
    }

    /** @return array<string,array{0:string}> */
    public function unsafeRedirectProvider(): array
    {
        return [
            'external https' => ['https://evil.com'],
            'protocol-relative' => ['//evil.com'],
            'external http with path' => ['http://evil.com/x'],
            'backslash trick' => ['/\\evil.com'],
        ];
    }

    public function testLoginFallsBackToHomeWhenNoRedirectGiven(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'hanta@example.mg',
            'password' => 'Clinique2026!',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('redirect')->with('/');

        (new AuthController($app, $this->mockAuth(), $this->db))->login();
    }
}
