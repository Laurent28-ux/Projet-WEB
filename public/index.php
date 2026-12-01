<?php
// Point d'entrée unique du site : toutes les URL passent par ce fichier (voir public/.htaccess)
session_start();

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', __DIR__);

// Chargement automatique des classes : App\Models\Client => app/Models/Client.php
spl_autoload_register(function (string $classe) {
    if (strpos($classe, 'App\\') === 0) {
        $fichier = APP_PATH . '/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
        if (is_file($fichier)) { require $fichier; }
    }
});

require APP_PATH . '/Core/helpers.php';

$router = new App\Core\Router();
require ROOT_PATH . '/routes/web.php';

try {
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (Throwable $e) {
    error_log('Click & Go : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    http_response_code(500);
    (new App\Controllers\ErrorController())->erreur($e->getMessage());
}
