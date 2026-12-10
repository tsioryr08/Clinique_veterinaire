<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use flight\database\SimplePdo;
use flight\Engine;
use PHPUnit\Framework\TestCase;

/** Couvre la liste (lecture seule) des comptes réservée à l'Administrateur. */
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
}
