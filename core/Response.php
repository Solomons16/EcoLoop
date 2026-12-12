<?php
/**
 * Respuestas del MVC:
 * - view(): renderiza una vista PHP (vistas/ o view/) dentro de un layout
 * - redirect()/back(): patrón PRG (POST -> redirect -> GET) con mensaje temporal
 * - mensaje(): mensaje temporal para mostrar tras el redirect (modal de confirmación)
 * - download(): envía archivos CSV/PDF
 */
final class Response
{
    public static function view(string $view, array $data = [], string $layout = 'main', int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        extract($data, EXTR_SKIP);
        // Las vistas viven en vistas/; las páginas de error viven en view/
        $viewFile = null;
        foreach ([BASE_PATH . '/vistas/' . $view . '.php', BASE_PATH . '/view/' . $view . '.php'] as $candidata) {
            if (is_file($candidata)) {
                $viewFile = $candidata;
                break;
            }
        }
        if ($viewFile === null) {
            http_response_code(500);
            echo "Vista no encontrada: $view";
            exit;
        }
        if ($layout !== '' && is_file(BASE_PATH . '/vistas/layouts/' . $layout . '.php')) {
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            require BASE_PATH . '/vistas/layouts/' . $layout . '.php';
        } else {
            require $viewFile;
        }
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        http_response_code($status);
        header('Location: ' . BASE_URL . $path);
        exit;
    }

    /** Vuelve al Referer (tras un POST) o al fallback */
    public static function back(string $fallback = '/panel'): never
    {
        $ref = getenv('HTTP_REFERER');
        if (is_string($ref) && $ref !== '') {
            http_response_code(302);
            header('Location: ' . $ref);
            exit;
        }
        self::redirect($fallback);
    }

    /** Mensaje temporal (flash) que la vista muestra como modal de confirmación */
    public static function mensaje(string $msg, string $tipo = 'ok'): void
    {
        Session::mensaje($msg, $tipo);
    }

    public static function download(string $filename, string $content, string $mime): never
    {
        http_response_code(200);
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store');
        echo $content;
        exit;
    }
}
