<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\VerifiedMiddleware;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

/** Défaut = refus : seule une adresse vérifiée passe ; gestionnaire/admin sont toujours exemptés. */
class VerifiedMiddlewareTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_verified_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);
        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "user", email_verified_at TEXT, deleted_at TEXT
            )'
        );
        $this->db->insert('users', [
            'email' => 'hanta@example.mg', 'password_hash' => 'x', 'role' => 'user',
        ]);
        $this->db->insert('users', [
            'email' => 'gestion@example.mg', 'password_hash' => 'x', 'role' => 'manager',
        ]);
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
        $auth->method('check')->willReturn(true);
        $auth->method('hasRole')->willReturnCallback(static fn (string ...$roles) => in_array($role, $roles, true));
        $auth->method('user')->willReturn(['id' => $userId, 'email' => 'x@example.mg', 'role' => $role]);
        return $auth;
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockApp()
    {
        return $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'halt'])->getMock();
    }

    public function testUnverifiedUserIsRejectedWithForbidden(): void
    {
        $app = $this->mockApp();
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        (new VerifiedMiddleware($app, $this->mockAuth(1, 'user'), $this->db))->before([]);
    }

    public function testVerifiedUserPassesThrough(): void
    {
        $this->db->update('users', ['email_verified_at' => date('c')], 'id = ?', [1]);

        $app = $this->mockApp();
        $app->expects($this->never())->method('halt');

        (new VerifiedMiddleware($app, $this->mockAuth(1, 'user'), $this->db))->before([]);
    }

    public function testManagerIsAlwaysExemptEvenWhenUnverified(): void
    {
        $app = $this->mockApp();
        $app->expects($this->never())->method('halt');

        (new VerifiedMiddleware($app, $this->mockAuth(2, 'manager'), $this->db))->before([]);
    }

    public function testAdminIsAlwaysExemptEvenWhenUnverified(): void
    {
        $app = $this->mockApp();
        $app->expects($this->never())->method('halt');

        (new VerifiedMiddleware($app, $this->mockAuth(3, 'admin'), $this->db))->before([]);
    }

    // Le cas "non connecté" (AuthMiddleware::before() -> redirect + exit réel) n'est pas
    // testé ici : un exit() non simulable terminerait le process PHPUnit lui-même.
}
