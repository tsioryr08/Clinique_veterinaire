<?php

/**
 * Services + Dice DI wiring.
 *
 * Bootstrap (web) provides:
 *   @var \flight\Engine $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 *
 * Runway 1.x also requires this file after loading config.php, with $config as
 * the raw array and no $app. Skip full wiring in that CLI context.
 */

use App\Utils\Auth;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\View;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;

// Runway loads config.php then services.php for config:get/set. No Engine yet.
if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

if ($config->isDebug()) {
    Debugger::enable(Debugger::Development);
} else {
    Debugger::enable(Debugger::Production);
}
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

// Uniquement en debug : TracyExtensionLoader force flight.handle_errors à
// false ("pour être sûr que Tracy gère les erreurs"), ce qui empêche le map
// 'error' ci-dessous (page 500 de marque + journalisation, voir plus bas) de
// jamais s'exécuter en production — ici on veut l'inverse en production :
// Tracy reste actif pour journaliser (Debugger::enable() ci-dessus), mais
// c'est notre page d'erreur, pas sa barre de débogage, que voit l'utilisateur.
if ($config->isDebug() && Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Database (SimplePdo) — optional if driver is empty
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    // Optional Flight::db() for ecosystem code; app layer should inject SimplePdo
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Vues PHP natives (pas de moteur de templates — voir AGENTS.md)
// ---------------------------------------------------------------------------
$viewsPath = $projectRoot . $ds . 'app' . $ds . 'views';
$viewRenderer = new View($viewsPath);

// Map Flight render → rendu natif (un seul dossier de vues documenté)
$app->map('render', function (string $template, array $data = []) use ($app, $viewRenderer) {
    $app->response()->write($viewRenderer->render($template, $data));
});

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'flight_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
// Defer session start on CLI
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// ---------------------------------------------------------------------------
// Pages d'erreur 403 / 404 personnalisées (même layout que le reste du site).
// notFound() délègue à halt(404, ...) : un seul rendu pour les deux origines
// (route inexistante, et nos propres appels halt(404/403, ...) dans le code).
// ---------------------------------------------------------------------------
$app->map('halt', function (int $code = 200, string $message = '', bool $actuallyExit = true) use ($app, $viewRenderer, $session, $config, $db) {
    if ($app->response()->getHeader('Cache-Control') === null) {
        $app->response()->cache(0);
    }
    if (($code === 403 || $code === 404) && $db !== null) {
        $auth = new Auth($session, $config, $app, $db);
        $html = $viewRenderer->render('errors/' . $code, $auth->view(['detail' => $message]));
        $app->response()->clearBody()->status($code);
        $app->response()->write($html)->send();
    } else {
        $app->response()->clearBody()->status($code);
        $app->response()->write($message)->send();
    }
    if ($actuallyExit === true) {
        exit(); // @codeCoverageIgnore
    }
});

// ---------------------------------------------------------------------------
// Erreur 500 : jamais de page blanche ni de trace technique pour
// l'utilisateur (ex. SQLite verrouillée, fichier inaccessible, toute
// PDOException qui remonte jusqu'ici). Flight appelle déjà son propre
// handler sur toute exception non rattrapée pendant le dispatch d'une route
// (voir flight.handle_errors dans bootstrap.php) ; on remplace son rendu par
// défaut (juste "500 Internal Server Error") par la même page de marque que
// les erreurs 403/404, et on journalise systématiquement le détail réel
// (message + trace) côté serveur via error_log — jamais envoyé au client.
// Une erreur pendant services.php lui-même (avant $app->start(), ex. échec
// d'ouverture de la connexion SQLite au démarrage) est déjà prise en charge
// par Tracy (Debugger::enable() ci-dessus), qui affiche aussi un message
// générique en mode production et journalise dans app/log/.
// ---------------------------------------------------------------------------
$app->map('error', function (\Throwable $e) use ($app, $viewRenderer, $session, $config, $db) {
    error_log('[ERREUR SERVEUR] ' . $e->getMessage() . "\n" . $e->getTraceAsString());

    if ($app->response()->getHeader('Cache-Control') === null) {
        $app->response()->cache(0);
    }
    // Rendu "riche" (layout + styles) best-effort seulement : si l'incident est
    // justement la base de données (ce que ce handler sert à couvrir),
    // Auth::view() lirait elle-même user_preferences et échouerait à son tour.
    // On ne laisse jamais une deuxième exception non rattrapée remonter ici :
    // repli sur un HTML minimal, écrit à la main, sans aucune dépendance.
    $html = null;
    if ($db !== null) {
        try {
            $auth = new Auth($session, $config, $app, $db);
            $html = $viewRenderer->render('errors/500', $auth->view([]));
        } catch (\Throwable $renderFailure) {
            error_log('[ERREUR SERVEUR] échec du rendu de la page 500 : ' . $renderFailure->getMessage());
        }
    }
    if ($html === null) {
        $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8">'
            . '<title>Erreur</title></head><body>'
            . '<h1>Une erreur est survenue</h1>'
            . '<p>Veuillez réessayer dans quelques instants.</p>'
            . '</body></html>';
    }
    $app->response()->clearBody()->status(500);
    $app->response()->write($html)->send();
});

$app->map('notFound', function () use ($app) {
    $app->halt(404, '');
});

// ---------------------------------------------------------------------------
// Dice + Engine substitutions (required — see Flight DI docs)
// ---------------------------------------------------------------------------
$container = new Dice();

// Critical: reuse the same Engine instance; do not construct a new one
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
];

if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = $container->addRule('*', [
    'substitutions' => $substitutions,
]);

// Shared rules for classes resolved by name (belt + suspenders)
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

// Helper for non-route code: $app->make(SomeClass::class)
$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
