<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AdminMiddleware;
use App\Utils\Auth;
use flight\Engine;
use PHPUnit\Framework\TestCase;

/** Défaut = refus : seul le rôle admin passe ; gestionnaire et utilisateur sont bloqués (403). */
class AdminMiddlewareTest extends TestCase
{
    /** @return Auth&\PHPUnit\Framework\MockObject\MockObject */
    private function mockAuth(bool $loggedIn, string $role)
    {
        $auth = $this->getMockBuilder(Auth::class)->disableOriginalConstructor()->getMock();
        $auth->method('check')->willReturn($loggedIn);
        $auth->method('hasRole')->willReturnCallback(static fn (string ...$roles) => in_array($role, $roles, true));
        return $auth;
    }

    public function testAdminPassesThrough(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'halt'])->getMock();
        $app->expects($this->never())->method('redirect');
        $app->expects($this->never())->method('halt');

        (new AdminMiddleware($app, $this->mockAuth(true, 'admin')))->before([]);
    }

    public function testManagerIsRejectedWithForbidden(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'halt'])->getMock();
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        (new AdminMiddleware($app, $this->mockAuth(true, 'manager')))->before([]);
    }

    public function testUserIsRejectedWithForbidden(): void
    {
        $app = $this->getMockBuilder(Engine::class)->disableOriginalConstructor()->addMethods(['redirect', 'halt'])->getMock();
        $app->expects($this->once())->method('halt')->with(403, $this->anything());

        (new AdminMiddleware($app, $this->mockAuth(true, 'user')))->before([]);
    }

    // Le cas "non connecté" (AuthMiddleware::before() -> redirect + exit réel) n'est pas
    // testé ici : un exit() non simulable terminerait le process PHPUnit lui-même.
}
