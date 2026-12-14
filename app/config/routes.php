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
use App\Controller\BookingController;
use App\Controller\CustomerController;
use App\Controller\DashboardController;
use App\Controller\HistoriqueController;
use App\Controller\HomeController;
use App\Controller\OrderController;
use App\Controller\PostController;
use App\Controller\ProfilController;
use App\Controller\ServiceAdminController;
use App\Controller\ServiceController;
use App\Controller\TrashController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\ManagerMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\VerifiedMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [AccueilController::class, 'index']);
    $router->get('/rdv', [BookingController::class, 'start']);
    $router->post('/rdv', [BookingController::class, 'submit']);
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
        $router->get('/profil/preferences', [ProfilController::class, 'preferences']);
        $router->post('/profil/preferences', [ProfilController::class, 'savePreferences']);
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
        $router->get('/@id:[0-9]+/supprimer', [AnimalController::class, 'confirmDelete']);
        $router->post('/@id:[0-9]+/supprimer', [AnimalController::class, 'delete']);
    }, [AuthMiddleware::class]);

    $router->group('/animaux', function (Router $router) {
        $router->get('/nouveau', [AnimalController::class, 'createForm']);
        $router->post('', [AnimalController::class, 'store']);
    }, [AuthMiddleware::class, VerifiedMiddleware::class]);

    $router->group('', function (Router $router) {
        $router->get('/historique', [HistoriqueController::class, 'index']);
    }, [AuthMiddleware::class]);

    $router->group('/commandes', function (Router $router) {
        $router->get('', [OrderController::class, 'index']);
        $router->get('/@id:[0-9]+', [OrderController::class, 'show']);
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
        $router->post('/comptes/@id:[0-9]+/role', [AdminController::class, 'changeRole']);

        $router->get('/journal', [AdminController::class, 'journal']);

        $router->get('/corbeille', [TrashController::class, 'index']);
        $router->post('/corbeille/clients/@id:[0-9]+/restaurer', [TrashController::class, 'restoreCustomer']);
        $router->post('/corbeille/clients/@id:[0-9]+/definitif', [TrashController::class, 'deleteCustomerForever']);
        $router->post('/corbeille/animaux/@id:[0-9]+/restaurer', [TrashController::class, 'restoreAnimal']);
        $router->post('/corbeille/animaux/@id:[0-9]+/definitif', [TrashController::class, 'deleteAnimalForever']);
        $router->post('/corbeille/commandes/@id:[0-9]+/restaurer', [TrashController::class, 'restoreOrder']);
        $router->post('/corbeille/commandes/@id:[0-9]+/definitif', [TrashController::class, 'deleteOrderForever']);
    }, [AdminMiddleware::class]);

    $router->group('/gestion', function (Router $router) {
        $router->get('/services', [ServiceAdminController::class, 'services']);
        $router->get('/services/nouveau', [ServiceAdminController::class, 'serviceForm']);
        $router->post('/services', [ServiceAdminController::class, 'saveService']);
        $router->get('/services/@id:[0-9]+/modifier', [ServiceAdminController::class, 'serviceForm']);
        $router->post('/services/@id:[0-9]+/modifier', [ServiceAdminController::class, 'saveService']);
        $router->post('/services/@id:[0-9]+/retirer', [ServiceAdminController::class, 'deactivateService']);

        $router->get('/categories', [ServiceAdminController::class, 'categories']);
        $router->get('/categories/nouveau', [ServiceAdminController::class, 'categoryForm']);
        $router->post('/categories', [ServiceAdminController::class, 'saveCategory']);
        $router->get('/categories/@id:[0-9]+/modifier', [ServiceAdminController::class, 'categoryForm']);
        $router->post('/categories/@id:[0-9]+/modifier', [ServiceAdminController::class, 'saveCategory']);
        $router->post('/categories/@id:[0-9]+/retirer', [ServiceAdminController::class, 'deactivateCategory']);
        $router->get('/pharmacie', [ServiceAdminController::class, 'pharmacyStock']);
        $router->post('/commandes/@id:[0-9]+/statut', [OrderController::class, 'updateStatus']);
        $router->post('/commandes/@id:[0-9]+/paiement', [OrderController::class, 'updatePayment']);
        $router->post('/commandes/@id:[0-9]+/supprimer', [OrderController::class, 'softDelete']);
    }, [ManagerMiddleware::class]);

    $router->group('', function (Router $router) {
        $router->get('/tableau-de-bord', [DashboardController::class, 'index']);
    }, [ManagerMiddleware::class]);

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
