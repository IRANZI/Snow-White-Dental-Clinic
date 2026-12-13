<?php
/**
 * Front controller - every request is routed through here.
 * URL format: /clemence/{controller}/{method}/{param1}/{param2}...
 */
define('ROOT', __DIR__);
define('APP', ROOT . '/app');

if (PHP_SAPI === 'cli-server') {
    $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    if (preg_match('#^/(css|js|fonts|vendors|uploads)/#', $path)) {
        $file = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($path, '/\\'));
        $root = realpath(__DIR__);
        $extension = $file ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
        $publicExtensions = ['css', 'js', 'map', 'woff', 'woff2', 'ttf', 'eot', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico', 'mp4', 'webm', 'mov'];
        if ($file && $root && is_file($file) && strpos($file, $root . DIRECTORY_SEPARATOR) === 0
            && in_array($extension, $publicExtensions, true)) {
            return false;
        }
    }
}

require APP . '/core/gateway.php';
require APP . '/config/config.php';
require APP . '/core/helpers.php';

// The clinic's own session cookie, limited to this app's folder, so other projects on the
// same host (e.g. localhost/other-app) can never share or overwrite the login
session_name('SWDCSESSID');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_URL,
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (APP_DEBUG) {
    // show real problems while developing; "deprecated" notices from newer PHP versions would only break pages
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '1');
} else {
    // live site: never show errors to visitors (they still go to the server's error log)
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

spl_autoload_register(function ($class) {
    foreach (['core', 'controllers', 'models'] as $dir) {
        $file = APP . "/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
    $file = APP . "/$class.php";
    if (is_file($file)) {
        require $file;
    }
});

set_exception_handler(function ($e) {
    http_response_code(500);
    error_log($e);
    if (APP_DEBUG) {
        echo '<pre>' . e($e) . '</pre>';
    } else {
        echo 'An unexpected error occurred.';
    }
});

(new App())->run();
