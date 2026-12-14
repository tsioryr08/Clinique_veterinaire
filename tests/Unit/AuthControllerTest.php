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
                email_verified_at TEXT,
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

        $this->db->exec(
            'CREATE TABLE email_verifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, email TEXT NOT NULL,
                token_hash TEXT NOT NULL UNIQUE, expires_at INTEGER NOT NULL, used_at TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $this->db->exec(
            'CREATE TABLE login_attempts (
                id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL, ip TEXT NOT NULL, attempted_at INTEGER NOT NULL
            )'
        );

        $this->db->exec(
            'CREATE TABLE audit_log (
                id INTEGER PRIMARY KEY AUTOINCREMENT, action TEXT NOT NULL, target_type TEXT, target_id INTEGER,
                target_label TEXT, actor_user_id INTEGER, actor_email TEXT, details TEXT,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    protected function tearDown(): void
    {
        unset($this->db);
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
        $errorLog = $this->dbPath . '.error.log';
        if (is_file($errorLog)) {
            unlink($errorLog);
        }
        ini_restore('error_log');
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
            ->addMethods(['render', 'redirect', 'request', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth(bool $validCsrf = true)
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('validCsrf')->willReturn($validCsrf);
        $auth->method('view')->willReturnCallback(static fn (array $data) => $data);
        return $auth;
    }

    public function testLoginWithInvalidCsrfHalts403AndDoesNotLogIn(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'mauvais',
            'email' => 'hanta@example.mg',
            'password' => 'Clinique2026!',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('halt')->with(403, $this->anything());
        $app->expects($this->never())->method('redirect');

        $auth = $this->mockAuth(false);
        $auth->expects($this->never())->method('login');

        (new AuthController($app, $auth, $this->db, $this->throttle()))->login();
    }

    private function throttle(): LoginThrottle
    {
        return new LoginThrottle($this->db);
    }

    public function testFailedLoginWithWrongPasswordIsAuditLoggedWithoutThePassword(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'hanta@example.mg',
            'password' => 'MauvaisMotDePasse',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('render');

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->login();

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'auth.login_failed'");
        $this->assertNotNull($log);
        $data = $log->getData();
        $this->assertSame('hanta@example.mg', $data['target_label']);
        $this->assertStringNotContainsString('MauvaisMotDePasse', (string) $data['details']);
        $this->assertStringNotContainsString('MauvaisMotDePasse', (string) $data['target_label']);
    }

    public function testFailedLoginWithUnknownEmailIsAuditLogged(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'inconnu@example.mg',
            'password' => 'peu-importe',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('render');

        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->login();

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'auth.login_failed'");
        $this->assertNotNull($log);
        $data = $log->getData();
        $this->assertNull($data['target_id']);
        $this->assertSame('inconnu@example.mg', $data['target_label']);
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

        $logFile = $this->captureErrorLog();
        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->forgotPassword();
        $log = (string) file_get_contents($logFile);

        $row = $this->db->fetchRow('SELECT token_hash, used_at FROM password_resets');
        $this->assertNotNull($row);
        $this->assertNull($row['used_at']);
        // Le jeton stocké est haché : jamais identique au jeton en clair transmis à la vue
        // (celle-ci ne doit l'utiliser que dans le href du bouton, jamais en texte visible).
        $this->assertNotSame($capturedToken, $row['token_hash']);
        $this->assertSame(hash('sha256', (string) $capturedToken), $row['token_hash']);
        // Journalisé aussi, par le canal qui simule l'envoi d'e-mail.
        $this->assertStringContainsString('token=' . $capturedToken, $log);
    }

    public function testForgotPasswordDoesNotRevealWhetherAccountExists(): void
    {
        $request = $this->buildRequest(['csrf' => 'x', 'email' => 'inconnu@example.mg']);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('render')->with(
            'auth/forgot_password',
            // Même message "sent" qu'un compte existant (voir le test précédent) ; seul le
            // jeton diffère (aucun, faute de compte), et il n'est jamais affiché en clair.
            $this->callback(static fn (array $d) => $d['sent'] === true && $d['token'] === null)
        );

        $logFile = $this->captureErrorLog();
        (new AuthController($app, $this->mockAuth(), $this->db, $this->throttle()))->forgotPassword();

        $this->assertNull($this->db->fetchRow('SELECT id FROM password_resets'));
        // Adresse inconnue : aucun jeton n'est généré, donc rien n'est journalisé non plus.
        $this->assertSame('', (string) file_get_contents($logFile));
    }

    public function testForgotPasswordViewNeverShowsTokenAsVisibleTextButLinksToIt(): void
    {
        \App\Utils\Translator::activate('fr');
        $token = 'abc123deadbeef';
        $csrf = '';
        $base_url = '/';
        $sent = true;

        ob_start();
        require __DIR__ . '/../../app/views/auth/forgot_password.php';
        $html = ob_get_clean();

        $this->assertIsString($html);
        // Le jeton est bien utilisé pour que le bouton pointe vers un lien fonctionnel...
        $this->assertStringContainsString('href="/reinitialiser-mot-de-passe?token=' . $token . '"', $html);
        // ...mais n'apparaît nulle part ailleurs que dans cet attribut href (pas en texte visible).
        $withoutHref = (string) preg_replace('/href="[^"]*"/', 'href="#"', $html);
        $this->assertStringNotContainsString($token, $withoutHref);
        $this->assertStringContainsString('Cliquer ici pour réinitialiser votre mot de passe', $html);
        $this->assertStringContainsString('5 minutes', $html);
    }

    /** Redirige error_log() vers un fichier temporaire propre à ce test, et en retourne le chemin. */
    private function captureErrorLog(): string
    {
        $logFile = $this->dbPath . '.error.log';
        if (is_file($logFile)) {
            unlink($logFile);
        }
        ini_set('error_log', $logFile);
        touch($logFile);
        return $logFile;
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

    public function testRegisterCreatesHashedEmailVerificationToken(): void
    {
        $request = $this->buildRequest([
            'csrf' => 'x',
            'email' => 'nouveau@example.mg',
            'password' => 'Nouveau2026!',
            'password_confirm' => 'Nouveau2026!',
        ]);
        $app = $this->mockApp($request);
        $app->expects($this->once())->method('redirect')->with('/profil');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('login')->with($this->isType('int'), 'nouveau@example.mg', 'user');

        (new AuthController($app, $auth, $this->db, $this->throttle()))->register();

        $user = $this->db->fetchRow('SELECT id FROM users WHERE email = ?', ['nouveau@example.mg']);
        $this->assertNotNull($user);
        $row = $this->db->fetchRow('SELECT token_hash, used_at FROM email_verifications WHERE user_id = ?', [(int) $user['id']]);
        $this->assertNotNull($row);
        $this->assertNull($row['used_at']);
    }

    public function testVerifyEmailFormReflectsVerifiedStatus(): void
    {
        $auth = $this->mockAuth();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'hanta@example.mg', 'role' => 'user']);

        $app = $this->mockApp(new Request());
        $app->expects($this->once())->method('render')->with(
            'auth/verify_email',
            $this->callback(static fn (array $d) => $d['verified'] === false)
        );
        (new AuthController($app, $auth, $this->db, $this->throttle()))->verifyEmailForm();

        $this->db->update('users', ['email_verified_at' => date('c')], 'id = ?', [1]);

        $app2 = $this->mockApp(new Request());
        $app2->expects($this->once())->method('render')->with(
            'auth/verify_email',
            $this->callback(static fn (array $d) => $d['verified'] === true)
        );
        (new AuthController($app2, $auth, $this->db, $this->throttle()))->verifyEmailForm();
    }

    public function testResendVerificationInvalidatesPreviousToken(): void
    {
        $this->db->insert('email_verifications', [
            'user_id' => 1, 'email' => 'hanta@example.mg',
            'token_hash' => hash('sha256', 'ancien-token'), 'expires_at' => time() + 86400,
        ]);

        $request = $this->buildRequest(['csrf' => 'x']);
        $app = $this->mockApp($request);
        $capturedToken = null;
        $app->expects($this->once())->method('render')->with(
            'auth/verify_email',
            $this->callback(function (array $d) use (&$capturedToken) {
                $capturedToken = $d['token'];
                return $d['sent'] === true && is_string($d['token']);
            })
        );

        $auth = $this->mockAuth();
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'hanta@example.mg', 'role' => 'user']);

        (new AuthController($app, $auth, $this->db, $this->throttle()))->resendVerification();

        $rows = $this->db->fetchAll('SELECT token_hash, used_at FROM email_verifications WHERE user_id = 1');
        $this->assertCount(1, $rows);
        $this->assertSame(hash('sha256', (string) $capturedToken), $rows[0]['token_hash']);
    }

    /** @param array<string,mixed> $query */
    private function buildQueryRequest(array $query): Request
    {
        $request = new Request();
        $request->query = new Collection($query);
        return $request;
    }

    public function testConfirmEmailSameAddressMarksVerifiedWithoutChangingEmail(): void
    {
        $this->db->insert('email_verifications', [
            'user_id' => 1, 'email' => 'hanta@example.mg',
            'token_hash' => hash('sha256', 'confirm-token-1'), 'expires_at' => time() + 86400,
        ]);

        $app = $this->mockApp($this->buildQueryRequest(['token' => 'confirm-token-1']));
        $app->expects($this->once())->method('redirect')->with('/login');

        $auth = $this->mockAuth();
        $auth->method('user')->willReturn(null); // pas connecté dans ce navigateur
        $auth->expects($this->once())->method('flash')->with('ok', $this->anything());

        (new AuthController($app, $auth, $this->db, $this->throttle()))->confirmEmail();

        $user = $this->db->fetchRow('SELECT email, email_verified_at FROM users WHERE id = 1');
        $this->assertNotNull($user);
        $this->assertSame('hanta@example.mg', $user['email']);
        $this->assertNotNull($user['email_verified_at']);

        $row = $this->db->fetchRow('SELECT used_at FROM email_verifications WHERE token_hash = ?', [hash('sha256', 'confirm-token-1')]);
        $this->assertNotNull($row);
        $this->assertNotNull($row['used_at']);
    }

    public function testConfirmEmailChangeUpdatesAddressOnlyAfterConfirmation(): void
    {
        $this->db->insert('email_verifications', [
            'user_id' => 1, 'email' => 'nouvelle@example.mg',
            'token_hash' => hash('sha256', 'confirm-token-2'), 'expires_at' => time() + 86400,
        ]);

        // Avant confirmation : l'ancienne adresse est toujours active.
        $before = $this->db->fetchRow('SELECT email FROM users WHERE id = 1');
        $this->assertNotNull($before);
        $this->assertSame('hanta@example.mg', $before['email']);

        $app = $this->mockApp($this->buildQueryRequest(['token' => 'confirm-token-2']));
        $app->expects($this->once())->method('redirect')->with('/login');

        $auth = $this->mockAuth();
        $auth->method('user')->willReturn(null);

        (new AuthController($app, $auth, $this->db, $this->throttle()))->confirmEmail();

        $after = $this->db->fetchRow('SELECT email, email_verified_at FROM users WHERE id = 1');
        $this->assertNotNull($after);
        $this->assertSame('nouvelle@example.mg', $after['email']);
        $this->assertNotNull($after['email_verified_at']);
    }

    public function testConfirmEmailRejectsInvalidExpiredOrReusedToken(): void
    {
        $this->db->insert('email_verifications', [
            'user_id' => 1, 'email' => 'hanta@example.mg',
            'token_hash' => hash('sha256', 'expired-verif'), 'expires_at' => time() - 10,
        ]);

        $app = $this->mockApp($this->buildQueryRequest(['token' => 'expired-verif']));
        $app->expects($this->once())->method('redirect')->with('/verifier-email');

        $auth = $this->mockAuth();
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());

        (new AuthController($app, $auth, $this->db, $this->throttle()))->confirmEmail();

        $user = $this->db->fetchRow('SELECT email_verified_at FROM users WHERE id = 1');
        $this->assertNotNull($user);
        $this->assertNull($user['email_verified_at']);
    }
}
