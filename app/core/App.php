<?php
/**
 * Router: /{controller}/{method}/{params...} -> {Controller}Controller::{method}(...params)
 * An empty URL opens the public home page.
 */
class App
{
    public function run(): void
    {
        if (!isset($_GET['url'])) {
            // nginx (no .htaccess): take the page from the address, e.g. /SNOW_WHITE_DENTAL_CLINIC/clinic?x=1 -> "clinic"
            $path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
            if (strpos($path, BASE_URL) === 0) {
                $path = substr($path, strlen(BASE_URL));
            }
            $path = preg_replace('#^index\.php/?#', '', ltrim($path, '/'));
            $_GET['url'] = $path;     // the rest of the app reads the current page from here
        }
        $url = trim((string) ($_GET['url'] ?? ''), '/');
        $parts = $url === '' ? [] : explode('/', $url);

        $name = preg_replace('/[^a-z0-9]/', '', strtolower($parts[0] ?? 'home')) ?: 'home';
        $method = preg_replace('/[^a-zA-Z0-9]/', '', $parts[1] ?? 'index') ?: 'index';
        $params = array_slice($parts, 2);

        $class = ucfirst($name) . 'Controller';
        if (!class_exists($class)) {
            // short public pages: /services, /clinic, /contact ... live on HomeController
            if (class_exists('HomeController') && method_exists('HomeController', $name)) {
                $params = array_slice($parts, 1);
                $class = 'HomeController';
                $method = $name;
            } else {
                $this->notFound();
            }
        }

        $controller = new $class();
        // a controller may serve many pages from one method: /reports/stock -> ReportsController::show('stock')
        if (!method_exists($controller, $method) && method_exists($controller, 'show') && $method !== 'index') {
            $params = array_merge([$method], $params);
            $method = 'show';
        }
        if (!method_exists($controller, $method) || strpos($method, '_') === 0
            || !(new ReflectionMethod($controller, $method))->isPublic()) {
            $this->notFound();
        }
        $controller->$method(...$params);
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo render_view('errors/404');
        exit;
    }
}
