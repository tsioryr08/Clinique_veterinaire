<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Utils\AuditLog;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\TestCase;

/** Couvre la liste des comptes, le changement de rôle et le journal des actions, réservés à l'Administrateur. */
class AdminControllerTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/clinique_admin_' . uniqid('', true) . '.sqlite';
        $config = new Config(['database' => ['driver' => 'sqlite', 'file_path' => $this->dbPath]]);
        $this->db = DatabaseFactory::create($config);

        $this->db->exec(
            'CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "user", created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, deleted_at TEXT
            )'
        );
        $this->db->insert('users', ['email' => 'admin@clinique.mg', 'password_hash' => 'x', 'role' => 'admin']);
        $this->db->insert('users', ['email' => 'gestion@clinique.mg', 'password_hash' => 'x', 'role' => 'manager']);
        $this->db->insert('users', ['email' => 'hanta@example.mg', 'password_hash' => 'x', 'role' => 'user']);
        // Compte supprimé logiquement : ne doit jamais apparaître dans la liste.
        $this->db->insert('users', ['email' => 'parti@example.mg', 'password_hash' => 'x', 'role' => 'user', 'deleted_at' => date('c')]);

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

    public function testUsersListsOnlyNonDeletedAccountsWithRoleAndCreationDate(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['render'])->getMock();
        $app->expects($this->once())->method('render')->with(
            'admin/users',
            $this->callback(static function (array $d) {
                $emails = array_map(static fn ($a) => $a['email'], $d['accounts']);
                return count($d['accounts']) === 3
                    && in_array('admin@clinique.mg', $emails, true)
                    && !in_array('parti@example.mg', $emails, true)
                    && isset($d['accounts'][0]['role'], $d['accounts'][0]['created_at']);
            })
        );

        (new AdminController($app, $this->mockAuth(), $this->db))->users();
    }

    public function testChangeRoleUpdatesRoleAndWritesAuditLog(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x', 'role' => 'manager']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/admin/comptes');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'admin@clinique.mg', 'role' => 'admin']);
        $auth->expects($this->once())->method('flash')->with('ok', 'Rôle mis à jour.');

        (new AdminController($app, $auth, $this->db))->changeRole('3');

        $row = $this->db->fetchRow('SELECT role FROM users WHERE id = 3');
        $this->assertNotNull($row);
        $this->assertSame('manager', $row->getData()['role']);

        $log = $this->db->fetchRow("SELECT * FROM audit_log WHERE action = 'user.role_changed' AND target_id = 3");
        $this->assertNotNull($log);
        $this->assertSame('hanta@example.mg', $log->getData()['target_label']);
        $this->assertSame('admin@clinique.mg', $log->getData()['actor_email']);
        $this->assertSame('user -> manager', $log->getData()['details']);
    }

    public function testChangeRoleRejectsOwnAccount(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x', 'role' => 'user']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/admin/comptes');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'admin@clinique.mg', 'role' => 'admin']);
        $auth->expects($this->once())->method('flash')->with('err', $this->anything());

        (new AdminController($app, $auth, $this->db))->changeRole('1');

        $row = $this->db->fetchRow('SELECT role FROM users WHERE id = 1');
        $this->assertNotNull($row);
        $this->assertSame('admin', $row->getData()['role']);
        $this->assertNull($this->db->fetchRow('SELECT * FROM audit_log'));
    }

    public function testChangeRoleRejectsInvalidRole(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf' => 'x', 'role' => 'superadmin']);
        $app = $this->mockApp([], $request);
        $app->expects($this->once())->method('redirect')->with('/admin/comptes');

        $auth = $this->mockAuth();
        $auth->method('validCsrf')->willReturn(true);
        $auth->method('user')->willReturn(['id' => 1, 'email' => 'admin@clinique.mg', 'role' => 'admin']);
        $auth->expects($this->once())->method('flash')->with('err', 'Rôle invalide.');

        (new AdminController($app, $auth, $this->db))->changeRole('3');

        $row = $this->db->fetchRow('SELECT role FROM users WHERE id = 3');
        $this->assertNotNull($row);
        $this->assertSame('user', $row->getData()['role']);
    }

    public function testJournalFiltersByAction(): void
    {
        AuditLog::record($this->db, AuditLog::LOGIN_FAILED, 'user', 3, 'hanta@example.mg', null, null, 'Mot de passe incorrect (IP 1.2.3.4)');
        AuditLog::record($this->db, AuditLog::CUSTOMER_SOFT_DELETED, 'customer', 5, 'Jean Dupont', 1, 'admin@clinique.mg');

        $app = $this->mockApp(['action' => AuditLog::LOGIN_FAILED]);
        $app->expects($this->once())->method('render')->with(
            'admin/journal',
            $this->callback(static fn (array $d) => count($d['entries']) === 1
                && $d['entries'][0]['action'] === AuditLog::LOGIN_FAILED
                && $d['totalCount'] === 1)
        );

        (new AdminController($app, $this->mockAuth(), $this->db))->journal();
    }
}
