<?php
/**
 * Base controller: rendering, access checks and POST guards.
 */
abstract class Controller
{
    /** Page inside the signed-in layout (sidebar + navbar); bare HTML when loaded in the modal */
    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        $content = render_view($view, $data);
        if (is_ajax() && $layout === 'layouts/app') {
            echo $content;
        } else {
            echo render_view($layout, $data + ['content' => $content]);
        }
        clear_old();
        exit;
    }

    protected function publicView(string $view, array $data = []): void
    {
        $this->view($view, $data, 'layouts/public');
    }

    /** Must be signed in */
    protected function requireLogin(): array
    {
        $user = Auth::user();
        if (!$user) {
            $_SESSION['intended'] = trim((string) ($_GET['url'] ?? ''), '/');
            flash('info', 'Please sign in to continue.');
            redirect('auth/signin');
        }
        return $user;
    }

    /** Must be signed in and the role must hold this menu */
    protected function authorize(string $link): array
    {
        $user = $this->requireLogin();
        if (!Auth::can($link)) {
            $this->forbidden();
        }
        return $user;
    }

    protected function forbidden(): void
    {
        http_response_code(403);
        Audit::log('access_denied', 'route', null, (string) ($_GET['url'] ?? ''));
        $this->view('errors/403', ['title' => 'Access denied']);
    }

    protected function notFound(): void
    {
        http_response_code(404);
        echo render_view('errors/404');
        exit;
    }

    /** POST with a valid CSRF token, else stop */
    protected function requirePost(): void
    {
        if (!is_post()) {
            http_response_code(405);
            exit('Method not allowed');
        }
        csrf_check();
    }

    /** Back to the form with errors and the values typed */
    protected function fail(string $path, array $errors): void
    {
        foreach ($errors as $err) {
            flash('danger', $err);
        }
        keep_old();
        redirect($path);
    }
}
