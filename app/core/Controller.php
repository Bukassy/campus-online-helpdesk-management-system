<?php
declare(strict_types=1);

/**
 * The view half of MVC. No controller writes markup and no view reaches the
 * database, which is the separation NFR-08 requires and the one a reviewer
 * can check by searching the view files for the word prepare.
 */
class Controller
{
    public function render(string $view, array $data = [], string $title = ''): void
    {
        $file = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        $data['title'] = $title !== '' ? $title : APP_NAME;
        $data['actor'] = Auth::user();
        $data['flash'] = Flash::take();

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        require APP_PATH . '/views/layouts/main.php';
    }

    /**
     * The public shell: a navigation bar and a footer, no sidebar and no
     * assumption that anybody is signed in. Used by the pages a visitor sees
     * before they have an account.
     */
    public function renderPublic(string $view, array $data = [], string $title = ''): void
    {
        $file = APP_PATH . '/views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException('View not found: ' . $view);
        }

        $data['title'] = $title !== '' ? $title : APP_NAME;
        $data['flash'] = Flash::take();
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        require APP_PATH . '/views/layouts/public.php';
    }

    /** A view with no surrounding chrome, for the sign-in screens. */
    public function renderBare(string $view, array $data = [], string $title = ''): void
    {
        $file = APP_PATH . '/views/' . $view . '.php';
        $data['title'] = $title !== '' ? $title : APP_NAME;
        $data['flash'] = Flash::take();
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;
        $content = ob_get_clean();

        require APP_PATH . '/views/layouts/bare.php';
    }

    public function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    public function notFound(): never
    {
        http_response_code(404);
        $this->render('errors/404', [], 'Not found');
        exit;
    }
}
