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

        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER UNIQUE, first_name TEXT, last_name TEXT,
                email TEXT, phone TEXT, address TEXT, deleted_at TEXT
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
            'CREATE TABLE user_preferences (
                user_id INTEGER PRIMARY KEY, locale TEXT NOT NULL DEFAULT "fr",
                notifications_enabled INTEGER NOT NULL DEFAULT 1, updated_at TEXT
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

    public function testUpdatePasswordWithInvalidCsrfHalts403AndDoesNotChangeHash(): void
    {
        $app = $this->mockApp($this->buildRequest([
            'csrf' => 'mauvais', 'current_password' => self::OLD_PASSWORD, 'new_password' => 'NouveauMdp1', 'new_password_confirm' => 'NouveauMdp1',
        ]));
        $app->expects($this->once())->method('halt')->with(403, $this->anything());
        $app->expects($this->never())->method('render');

        (new ProfilController($app, $this->mockAuth(false), $this->db))->updatePassword();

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

    public function testChangeEmailRejectsSameAsCurrentAddress(): void
    {
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'new_email' => 'hanta@example.mg']));
        $app->expects($this->once())->method('render')->with(
            'profil/edit',
            $this->callback(static fn (array $d) => isset($d['emailErrors']['new_email']))
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->changeEmail();

        $this->assertNull($this->db->fetchRow('SELECT id FROM email_verifications'));
    }

    public function testChangeEmailRejectsInvalidFormat(): void
    {
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'new_email' => 'pas-une-adresse']));
        $app->expects($this->once())->method('render')->with(
            'profil/edit',
            $this->callback(static fn (array $d) => isset($d['emailErrors']['new_email']))
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->changeEmail();
    }

    public function testChangeEmailRejectsAddressAlreadyUsedByAnotherAccount(): void
    {
        $this->db->insert('users', [
            'email' => 'autre@example.mg',
            'password_hash' => password_hash('Autre12345', PASSWORD_DEFAULT),
            'role' => 'user',
        ]);
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'new_email' => 'autre@example.mg']));
        $app->expects($this->once())->method('render')->with(
            'profil/edit',
            $this->callback(static fn (array $d) => isset($d['emailErrors']['new_email']))
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->changeEmail();

        $this->assertNull($this->db->fetchRow('SELECT id FROM email_verifications'));
    }

    public function testChangeEmailSuccessCreatesPendingTokenWithoutTouchingCurrentEmail(): void
    {
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'new_email' => 'nouvelle@example.mg']));
        $capturedToken = null;
        $app->expects($this->once())->method('render')->with(
            'profil/edit',
            $this->callback(function (array $d) use (&$capturedToken) {
                $capturedToken = $d['emailToken'];
                return $d['emailErrors'] === [] && is_string($d['emailToken']) && $d['newEmail'] === 'nouvelle@example.mg';
            })
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->changeEmail();

        // L'adresse actuelle n'est pas modifiée tant que le nouveau jeton n'est pas confirmé.
        $user = $this->db->fetchRow('SELECT email FROM users WHERE id = 1');
        $this->assertNotNull($user);
        $this->assertSame('hanta@example.mg', $user['email']);

        $row = $this->db->fetchRow('SELECT token_hash, email, used_at FROM email_verifications WHERE user_id = 1');
        $this->assertNotNull($row);
        $this->assertSame('nouvelle@example.mg', $row['email']);
        $this->assertSame(hash('sha256', (string) $capturedToken), $row['token_hash']);
        $this->assertNull($row['used_at']);
    }

    public function testChangeEmailInvalidatesPreviousPendingToken(): void
    {
        $this->db->insert('email_verifications', [
            'user_id' => 1, 'email' => 'premiere-demande@example.mg',
            'token_hash' => hash('sha256', 'ancien'), 'expires_at' => time() + 86400,
        ]);

        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'new_email' => 'nouvelle@example.mg']));
        $app->method('render');

        (new ProfilController($app, $this->mockAuth(), $this->db))->changeEmail();

        $rows = $this->db->fetchAll('SELECT email FROM email_verifications WHERE user_id = 1');
        $this->assertCount(1, $rows);
        $this->assertSame('nouvelle@example.mg', $rows[0]['email']);
    }

    public function testPreferencesShowsDefaultsWhenNoRowExistsYet(): void
    {
        $app = $this->mockApp($this->buildRequest([]));
        $app->expects($this->once())->method('render')->with(
            'profil/preferences',
            $this->callback(static fn (array $d) => $d['selectedLocale'] === 'fr' && $d['notificationsChecked'] === true)
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->preferences();
    }

    public function testPreferencesShowsStoredValues(): void
    {
        $this->db->insert('user_preferences', ['user_id' => 1, 'locale' => 'en', 'notifications_enabled' => 0]);
        $app = $this->mockApp($this->buildRequest([]));
        $app->expects($this->once())->method('render')->with(
            'profil/preferences',
            $this->callback(static fn (array $d) => $d['selectedLocale'] === 'en' && $d['notificationsChecked'] === false)
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->preferences();
    }

    public function testSavePreferencesCreatesRowOnFirstSave(): void
    {
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'locale' => 'en', 'notifications_enabled' => '1']));
        $app->expects($this->once())->method('redirect')->with('/profil/preferences');

        (new ProfilController($app, $this->mockAuth(), $this->db))->savePreferences();

        $row = $this->db->fetchRow('SELECT locale, notifications_enabled FROM user_preferences WHERE user_id = 1');
        $this->assertNotNull($row);
        $this->assertSame('en', $row['locale']);
        $this->assertSame(1, (int) $row['notifications_enabled']);
    }

    public function testSavePreferencesUncheckedNotificationsStoresZero(): void
    {
        // Case décochée : le champ n'est pas envoyé du tout dans le POST.
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'locale' => 'fr']));
        $app->method('redirect');

        (new ProfilController($app, $this->mockAuth(), $this->db))->savePreferences();

        $row = $this->db->fetchRow('SELECT notifications_enabled FROM user_preferences WHERE user_id = 1');
        $this->assertNotNull($row);
        $this->assertSame(0, (int) $row['notifications_enabled']);
    }

    public function testSavePreferencesUpdatesExistingRowRatherThanDuplicating(): void
    {
        $this->db->insert('user_preferences', ['user_id' => 1, 'locale' => 'fr', 'notifications_enabled' => 1]);
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'locale' => 'en', 'notifications_enabled' => '1']));
        $app->method('redirect');

        (new ProfilController($app, $this->mockAuth(), $this->db))->savePreferences();

        $rows = $this->db->fetchAll('SELECT locale FROM user_preferences WHERE user_id = 1');
        $this->assertCount(1, $rows);
        $this->assertSame('en', $rows[0]['locale']);
    }

    public function testSavePreferencesRejectsUnknownLocale(): void
    {
        $app = $this->mockApp($this->buildRequest(['csrf' => 'x', 'locale' => 'zz']));
        $app->expects($this->once())->method('render')->with(
            'profil/preferences',
            $this->callback(static fn (array $d) => isset($d['errors']['locale']))
        );

        (new ProfilController($app, $this->mockAuth(), $this->db))->savePreferences();

        $this->assertNull($this->db->fetchRow('SELECT user_id FROM user_preferences WHERE user_id = 1'));
    }
}
