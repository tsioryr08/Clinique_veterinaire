<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Translator;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

/**
 * Couvre Auth::view() : lecture de la préférence de langue/notifications de
 * l'utilisateur connecté (table user_preferences) et activation du
 * dictionnaire de libellés correspondant (App\Utils\Translator).
 */
class AuthTest extends TestCase
{
    private string $dbPath;
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_auth_' . uniqid('', true) . '.sqlite';
        $this->db = DatabaseFactory::create(new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]));
        $this->db->exec('CREATE TABLE user_preferences (user_id INTEGER PRIMARY KEY, locale TEXT, notifications_enabled INTEGER)');
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /**
     * @param array{id:int,email:string,role:string}|null $authUser
     * @return Session&\PHPUnit\Framework\MockObject\MockObject
     */
    private function mockSession(?array $authUser)
    {
        $session = $this->getMockBuilder(Session::class)->disableOriginalConstructor()
            ->onlyMethods(['get', 'set', 'delete', 'regenerate', 'clear'])->getMock();
        $session->method('get')->willReturnCallback(static function (string $key, $default = null) use ($authUser) {
            if ($key === 'auth_user') {
                return $authUser;
            }
            if ($key === 'auth_start' || $key === 'auth_last') {
                return $authUser !== null ? time() : 0;
            }
            return $default;
        });
        return $session;
    }

    /** @return Engine&\PHPUnit\Framework\MockObject\MockObject */
    private function mockApp()
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()
            ->onlyMethods(['get'])->getMock();
        $app->method('get')->willReturn('nonce-test');
        return $app;
    }

    public function testViewDefaultsToFrenchAndNotificationsOnWhenNoRowExists(): void
    {
        $auth = new Auth($this->mockSession(['id' => 1, 'email' => 'a@b.mg', 'role' => 'user']), new Config([]), $this->mockApp(), $this->db);

        $data = $auth->view([]);

        $this->assertSame('fr', $data['locale']);
        $this->assertTrue($data['notificationsEnabled']);
        $this->assertSame('Accueil', Translator::get('nav.home'));
    }

    public function testViewUsesStoredLocaleAndNotificationsFlag(): void
    {
        $this->db->insert('user_preferences', ['user_id' => 1, 'locale' => 'en', 'notifications_enabled' => 0]);
        $auth = new Auth($this->mockSession(['id' => 1, 'email' => 'a@b.mg', 'role' => 'user']), new Config([]), $this->mockApp(), $this->db);

        $data = $auth->view([]);

        $this->assertSame('en', $data['locale']);
        $this->assertFalse($data['notificationsEnabled']);
        $this->assertSame('Home', Translator::get('nav.home'));
    }

    public function testViewDefaultsToFrenchWhenNotLoggedIn(): void
    {
        $auth = new Auth($this->mockSession(null), new Config([]), $this->mockApp(), $this->db);

        $data = $auth->view([]);

        $this->assertSame('fr', $data['locale']);
        $this->assertTrue($data['notificationsEnabled']);
    }

    public function testUnknownStoredLocaleFallsBackToFrenchRatherThanErroring(): void
    {
        $this->db->insert('user_preferences', ['user_id' => 1, 'locale' => 'zz', 'notifications_enabled' => 1]);
        $auth = new Auth($this->mockSession(['id' => 1, 'email' => 'a@b.mg', 'role' => 'user']), new Config([]), $this->mockApp(), $this->db);

        $data = $auth->view([]);

        $this->assertSame('fr', $data['locale']);
    }
}
