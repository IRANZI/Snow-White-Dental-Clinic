<?php
/**
 * Runtime settings are supplied through environment variables in deployment.
 */
$requiredEnvironment = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
foreach ($requiredEnvironment as $name) {
    if (getenv($name) === false || getenv($name) === '') {
        throw new RuntimeException("Missing required environment variable: $name");
    }
}

define('DB_HOST', getenv('DB_HOST'));
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME'));
define('DB_USER', getenv('DB_USER'));
define('DB_PASS', getenv('DB_PASS'));
define('DB_SSL_CA', getenv('DB_SSL_CA') ?: '');

function database_pdo_options(): array
{
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if (DB_SSL_CA !== '') {
        if (!is_file(DB_SSL_CA)) {
            throw new RuntimeException('DB_SSL_CA must point to an existing CA certificate bundle.');
        }
        if (!defined('PDO::MYSQL_ATTR_SSL_CA') || !defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
            throw new RuntimeException('The PDO MySQL driver does not support verified TLS connections.');
        }
        $options[PDO::MYSQL_ATTR_SSL_CA] = DB_SSL_CA;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    return $options;
}

$siteUrl = getenv('SITE_URL') ?: (getenv('RENDER_EXTERNAL_URL') ?: 'http://localhost/');
define('SITE_URL', rtrim($siteUrl, '/') . '/');
define('BASE_URL', (function () {
    if (PHP_SAPI !== 'cli' && !empty($_SERVER['SCRIPT_NAME'])) {
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        return $dir . '/';
    }
    return rtrim(parse_url(SITE_URL, PHP_URL_PATH) ?: '/', '/') . '/';
})());

define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN));
define('STORAGE', ROOT . '/storage');
define('SESSION_TIMEOUT', 30 * 60);
define('MAX_LOGIN_ATTEMPTS', 5);
define('MAX_OPEN_REQUESTS', 3);
define('CANCEL_WINDOW_HOURS', 24);

require __DIR__ . '/mail.php';
date_default_timezone_set('Africa/Kigali');
