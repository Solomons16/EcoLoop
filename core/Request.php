<?php
/**
 * Petición HTTP sencilla: solo formularios GET/POST ($_GET / $_POST).
 * No usa superglobales de servidor: los datos de la petición se obtienen
 * con getenv() (p. ej. REQUEST_URI, REQUEST_METHOD) y, como
 * respaldo, del parámetro ?url= que añade .htaccess.
 */
final class Request
{
    public function method(): string
    {
        $m = getenv('REQUEST_METHOD');
        if (is_string($m) && $m !== '') {
            return strtoupper($m);
        }
        return !empty($_POST) ? 'POST' : 'GET';
    }

    public function path(): string
    {
        // 1) Parámetro ?url= (lo añade .htaccess al reescribir a index.php)
        $url = $_GET['url'] ?? null;
        if (is_string($url) && trim($url, '/') !== '') {
            return '/' . trim($url, '/');
        }
        // 2) URI expuesta por el entorno (getenv), quitando la base de la app
        $uri = getenv('REQUEST_URI');
        $path = (is_string($uri) && $uri !== '') ? (parse_url($uri, PHP_URL_PATH) ?: '/') : '/';
        $base = rtrim(BASE_URL, '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : $path;
    }

    /** Ruta completa con query string (sin el parámetro interno ?url=): sirve para
     *  recordar el destino tras el login (p. ej. /operativo?id_zona=5 del QR). */
    public function fullPath(): string
    {
        $qs = $_GET;
        unset($qs['url']);
        $qs = array_filter($qs, fn($v) => $v !== null && $v !== '');
        return $this->path() . ($qs ? '?' . http_build_query($qs) : '');
    }

    /** Campo del formulario (POST primero, luego GET) */
    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }
}

