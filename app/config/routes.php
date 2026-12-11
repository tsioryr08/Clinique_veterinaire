<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AccueilController;
use App\Controller\AdminController;
use App\Controller\AnimalController;
use App\Controller\AuthController;
use App\Controller\CustomerController;
use App\Controller\HistoriqueController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\ProfilController;
use App\Controller\ServiceController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\VerifiedMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [AccueilController::class, 'index']);
    $router->get('/rdv', [AccueilController::class, 'rdv']);
    $router->get('/services/@slug:[a-z0-9-]+', [ServiceController::class, 'show']);
    $router->get('/skeleton', [HomeController::class, 'index']);

    // --- Module Tsiory : comptes, profil, clients ---
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'forgotPasswordForm']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'forgotPassword']);
    $router->get('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPasswordForm']);
    $router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPassword']);
    $router->get('/verifier-email/confirmer', [AuthController::class, 'confirmEmail']);

    $router->group('', function (Router $router) {
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/profil', [ProfilController::class, 'show']);
        $router->post('/profil', [ProfilController::class, 'save']);
        $router->post('/profil/email', [ProfilController::class, 'changeEmail']);
        $router->get('/profil/mot-de-passe', [ProfilController::class, 'passwordForm']);
        $router->post('/profil/mot-de-passe', [ProfilController::class, 'updatePassword']);
        $router->get('/verifier-email', [AuthController::class, 'verifyEmailForm']);
        $router->post('/verifier-email/renvoyer', [AuthController::class, 'resendVerification']);
    }, [AuthMiddleware::class]);

    $router->group('/animaux', function (Router $router) {
        $router->get('', [AnimalController::class, 'index']);
        $router->get('/photos/@id:[0-9]+', [AnimalController::class, 'photo']);
        $router->post('/photos/@id:[0-9]+/supprimer', [AnimalController::class, 'deletePhoto']);
        $router->get('/@id:[0-9]+', [AnimalController::class, 'show']);
        $router->get('/@id:[0-9]+/modifier', [AnimalController::class, 'editForm']);
        $router->post('/@id:[0-9]+/modifier', [AnimalController::class, 'update']);
    }, [AuthMiddleware::class]);

    $router->group('/animaux', function (Router $router) {
        $router->get('/nouveau', [AnimalController::class, 'createForm']);
        $router->post('', [AnimalController::class, 'store']);
    }, [AuthMiddleware::class, VerifiedMiddleware::class]);

    $router->group('', function (Router $router) {
        $router->get('/historique', [HistoriqueController::class, 'index']);
    }, [AuthMiddleware::class]);

    $router->group('/clients', function (Router $router) {
        $router->get('', [CustomerController::class, 'index']);
        $router->get('/nouveau', [CustomerController::class, 'createForm']);
        $router->post('', [CustomerController::class, 'store']);
        $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/@id:[0-9]+/supprimer', [CustomerController::class, 'confirmDelete']);
        $router->post('/@id:[0-9]+/supprimer', [CustomerController::class, 'delete']);
    }, [ManagerMiddleware::class]);

    $router->group('/admin', function (Router $router) {
        $router->get('/comptes', [AdminController::class, 'users']);
    }, [AdminMiddleware::class]);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
