<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\LoginThrottle;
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

        $this->db->exec(
            'CREATE TABLE password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, token_hash TEXT NOT NULL UNIQUE,
                expires_at INTEGER NOT NULL, used_at TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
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

    private function throttle(): LoginThrottle
    {
        return new LoginThrottle($this->db);
    }

    public function testForgotPasswordGeneratesHashedSingleUseTokenForExistingAccount(): void
    {
        $request = $this->buildRequest(['csrf' => 'x', 'email' => 'hanta@example.mg']);
        $app = $this->mockApp($request);
        $capturedToken = null;
        $app->expects($this->once())->method('render')->with(
            'auth/forgot_password',
            $this->callback(function (array $d) use (&$capturedToken) {
                $capturedToken = $d['token'];
                return $d['sent'] === true && is_string($d['token']) && $d['token'] !== '';
            })
        );

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->forgotPassword();

        $row = $this->db->fetchRow('SELECT token_hash, used_at FROM password_resets');
        $this->assertNotNull($row);
        // Le jeton stocké est haché : jamais identique au jeton en clair renvoyé à la vue.
        $this->assertNotSame($capturedToken, $row['token_hash']);
        $this->assertSame(hash('sha256', (string) $capturedToken), $row['token_hash']);
        $this->assertNull($row['used_at']);
    }

    public function testForgotPasswordDoesNotRevealWhetherAccountExists(): void
    {
        $request = $this->buildRequest(['csrf' => 'x', 'email' => 'inconnu@example.mg']);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('render')->with(
            'auth/forgot_password',
            $this->callback(static fn (array $d) => $d['sent'] === true && $d['token'] === null)
        );

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->forgotPassword();

        $this->assertNull($this->db->fetchRow('SELECT id FROM password_resets'));
    }

    public function testResetPasswordFormFlagsExpiredOrUnknownTokenAsInvalid(): void
    {
        $this->db->insert('password_resets', [
            'user_id' => 1, 'token_hash' => hash('sha256', 'expired-token'), 'expires_at' => time() - 10,
        ]);

        $request = new Request();
        $request->query = new Collection(['token' => 'expired-token']);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()->addMethods(['render', 'request'])->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())->method('render')->with(
            'auth/reset_password',
            $this->callback(static fn (array $d) => $d['valid'] === false)
        );

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->resetPasswordForm();
    }

    public function testResetPasswordRejectsMismatchedConfirmation(): void
    {
        $token = 'valid-token-1';
        $this->db->insert('password_resets', [
            'user_id' => 1, 'token_hash' => hash('sha256', $token), 'expires_at' => time() + 1800,
        ]);
        $request = $this->buildRequest([
            'csrf' => 'x', 'token' => $token, 'new_password' => 'Nouveau2026!', 'new_password_confirm' => 'Autre2026!',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('render')->with(
            'auth/reset_password',
            $this->callback(static fn (array $d) => $d['valid'] === true && isset($d['errors']['new_password_confirm']))
        );

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->resetPassword();

        $row = $this->db->fetchRow('SELECT password_hash FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertFalse(password_verify('Nouveau2026!', (string) $row['password_hash']));
    }

    public function testResetPasswordSucceedsThenTokenCannotBeReused(): void
    {
        $token = 'valid-token-2';
        $this->db->insert('password_resets', [
            'user_id' => 1, 'token_hash' => hash('sha256', $token), 'expires_at' => time() + 1800,
        ]);
        $request = $this->buildRequest([
            'csrf' => 'x', 'token' => $token, 'new_password' => 'Nouveau2026!', 'new_password_confirm' => 'Nouveau2026!',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('redirect')->with('/');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('login')->with(1, 'hanta@example.mg', 'user');

        (new AuthController($app, $auth, $this->db, $this->throttle()))->resetPassword();

        $row = $this->db->fetchRow('SELECT password_hash FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertTrue(password_verify('Nouveau2026!', (string) $row['password_hash']));

        // Rejouer le même jeton : doit désormais être refusé (usage unique).
        $request2 = $this->buildRequest([
            'csrf' => 'x', 'token' => $token, 'new_password' => 'Encore2026!', 'new_password_confirm' => 'Encore2026!',
        ]);
        $app2 = $this->mockApp($request2);
        $app2->expects($this->once())->method('render')->with(
            'auth/reset_password',
            $this->callback(static fn (array $d) => $d['valid'] === false)
        );
        $app2->expects($this->never())->method('redirect');

        (new AuthController($app2, $this->mockAuth(), $this->db, $this->throttle()))->resetPassword();
    }
}
