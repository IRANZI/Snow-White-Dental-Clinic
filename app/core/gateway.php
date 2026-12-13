<?php
/**
 * Requests coming through the client's frontend gateway (frontend-gateway/index.php on another host).
 * The gateway proves itself with the shared key in app/config/gateway_key.php; only then are the
 * visitor's address, protocol, host and folder it passes on trusted. Without the key file, or with
 * a wrong key, nothing changes. Delete or change the key to cut the gateway off.
 * Runs before config.php so BASE_URL (worked out from SCRIPT_NAME) uses the gateway's folder.
 */
$keyFile = APP . '/config/gateway_key.php';
$key = is_file($keyFile) ? (string) require $keyFile : '';
$sent = (string) ($_SERVER['HTTP_X_GATEWAY_KEY'] ?? '');

if (PHP_SAPI !== 'cli' && strlen($key) >= 32 && $sent !== '' && hash_equals($key, $sent)) {
    $base = (string) ($_SERVER['HTTP_X_GATEWAY_BASE'] ?? '/');
    $base = preg_match('#^/[A-Za-z0-9._~/-]*$#', $base) ? rtrim($base, '/') . '/' : '/';
    // the address as the visitor sees it, so App::run() finds the page when there is no ?url=
    $real = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    if (strpos($_SERVER['REQUEST_URI'] ?? '', $real) === 0) {
        $_SERVER['REQUEST_URI'] = $base . substr($_SERVER['REQUEST_URI'], strlen($real));
    }
    $_SERVER['SCRIPT_NAME'] = $base . 'index.php';

    $ip = trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
    if (filter_var($ip, FILTER_VALIDATE_IP)) {
        $_SERVER['REMOTE_ADDR'] = $ip;
    }
    // X-Gateway-Host: the server's nginx overwrites X-Forwarded-Host with its own name
    $host = (string) ($_SERVER['HTTP_X_GATEWAY_HOST'] ?? $_SERVER['HTTP_X_FORWARDED_HOST'] ?? '');
    if (preg_match('/^[A-Za-z0-9.-]+(:\d+)?$/', $host)) {
        $_SERVER['HTTP_HOST'] = $host;
    }
    if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
        $_SERVER['HTTPS'] = 'on';
    } else {
        unset($_SERVER['HTTPS']);
    }
}
unset($keyFile, $key, $sent, $base, $real, $ip, $host);
