<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfilController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/** Couvre /profil/mot-de-passe : vérification de l'ancien mot de passe, règles sur le nouveau, régénération de session. */
class ProfilControllerTest extends TestCase
{
    private const OLD_PASSWORD = 'AncienMdp123';

    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_profil_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "user", deleted_at TEXT
            )'
        );
        $this->db->insert('users', [
            'email' => 'hanta@example.mg',
            'password_hash' => password_hash(self::OLD_PASSWORD, PASSWORD_DEFAULT),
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
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'hanta@example.mg', 'role' => 'user']);
        return $auth;
    }

    public function testWrongCurrentPasswordIsRejectedWithoutChangingHash(): void
    {
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'x', 'current_password' => 'mauvais', 'new_password' => 'NouveauMdp1', 'new_password_confirm' => 'NouveauMdp1',
        ]));
        $app->expects($this->once())->method('render')->with(
            'profil/password',
            $this->callback(static fn (array $d) => isset($d['errors']['current_password']))
        );
        $auth = $this->mockAuth();
        $auth->expects($this->never())->method('login');

        (new ProfilController($app, $auth, $this->db))->updatePassword();

        $row = $this->db->fetchRow('SELECT password_hash FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertTrue(password_verify(self::OLD_PASSWORD, (string) $row->getData()['password_hash']));
    }

    public function testNewPasswordTooShortIsRejected(): void
    {
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'x', 'current_password' => self::OLD_PASSWORD, 'new_password' => 'court', 'new_password_confirm' => 'court',
        ]));
        $app->expects($this->once())->method('render')->with(
            'profil/password',
            $this->callback(static fn (array $d) => isset($d['errors']['new_password']))
        );
        (new ProfilController($app, $this->mockAuth(), $this->db))->updatePassword();
    }

    public function testMismatchedConfirmationIsRejected(): void
    {
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'x', 'current_password' => self::OLD_PASSWORD, 'new_password' => 'NouveauMdp1', 'new_password_confirm' => 'Different1',
        ]));
        $app->expects($this->once())->method('render')->with(
            'profil/password',
            $this->callback(static fn (array $d) => isset($d['errors']['new_password_confirm']))
        );
        (new ProfilController($app, $this->mockAuth(), $this->db))->updatePassword();
    }

    public function testSuccessfulChangeUpdatesHashAndRegeneratesSession(): void
    {
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'x', 'current_password' => self::OLD_PASSWORD, 'new_password' => 'NouveauMdp1', 'new_password_confirm' => 'NouveauMdp1',
        ]));
        $app->expects($this->once())->method('redirect')->with('/profil');

        $auth = $this->mockAuth();
        // Auth::login() régénère l'identifiant de session : c'est l'appel qu'on vérifie ici.
        $auth->expects($this->once())->method('login')->with(1, 'hanta@example.mg', 'user');

        (new ProfilController($app, $auth, $this->db))->updatePassword();

        $row = $this->db->fetchRow('SELECT password_hash FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertTrue(password_verify('NouveauMdp1', (string) $row->getData()['password_hash']));
        $this->assertFalse(password_verify(self::OLD_PASSWORD, (string) $row->getData()['password_hash']));
    }

    public function testRoleAndIdFieldsInPostAreIgnored(): void
    {
        // Un champ "role" ou "id" injecté dans le formulaire ne doit avoir aucun effet.
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'x', 'current_password' => self::OLD_PASSWORD, 'new_password' => 'NouveauMdp1', 'new_password_confirm' => 'NouveauMdp1',
            'role' => 'admin', 'id' => '2',
        ]));
        $app->method('redirect');
        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('login')->with(1, 'hanta@example.mg', 'user');

        (new ProfilController($app, $auth, $this->db))->updatePassword();

        $row = $this->db->fetchRow('SELECT role FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertSame('user', (string) $row->getData()['role']);
    }
}
