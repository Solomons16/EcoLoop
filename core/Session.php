<?php
/**
 * EcoLoop - Manejo de sesión propio (core/Session.php).
 * No usa superglobales de sesión: el navegador solo envía una cookie
 * con el ID de sesión (ecoloop_sid) y los datos viven en un archivo
 * JSON del lado del servidor.
 */
final class Session
{
    private const COOKIE = 'ecoloop_sid';

    private static ?string $sid = null;
    private static array $datos = [];
    private static bool $cargada = false;

    /** Carpeta de archivos de sesión en el servidor */
    private static function dir(): string
    {
        $dir = sys_get_temp_dir() . '/ecoloop_sesiones';
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        return $dir;
    }

    private static function archivo(): ?string
    {
        if (self::$sid === null) {
            return null;
        }
        return self::dir() . '/sess_' . self::$sid . '.json';
    }

    private static function sidValido(string $sid): bool
    {
        return preg_match('/^[a-f0-9]{32,64}$/', $sid) === 1;
    }

    /** Inicia la sesión: crea el ID (cookie) si el navegador no lo tiene */
    public static function iniciar(): void
    {
        if (self::$sid !== null) {
            return;
        }
        $sid = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($sid) || !self::sidValido($sid)) {
            $sid = bin2hex(random_bytes(24));
            self::enviarCookie($sid, time() + 86400);
            $_COOKIE[self::COOKIE] = $sid;
        }
        self::$sid = $sid;
        self::cargar();
    }

    private static function enviarCookie(string $valor, int $expira): void
    {
        setcookie(self::COOKIE, $valor, [
            'expires'  => $expira,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function cargar(): void
    {
        if (self::$cargada) {
            return;
        }
        self::$cargada = true;
        $f = self::archivo();
        if ($f !== null && is_file($f)) {
            $datos = json_decode((string) file_get_contents($f), true);
            self::$datos = is_array($datos) ? $datos : [];
        }
    }

    private static function guardar(): void
    {
        $f = self::archivo();
        if ($f !== null) {
            file_put_contents($f, json_encode(self::$datos), LOCK_EX);
        }
    }

    public static function get(string $clave, mixed $defecto = null): mixed
    {
        self::iniciar();
        return self::$datos[$clave] ?? $defecto;
    }

    public static function set(string $clave, mixed $valor): void
    {
        self::iniciar();
        self::$datos[$clave] = $valor;
        self::guardar();
    }

    public static function has(string $clave): bool
    {
        self::iniciar();
        return isset(self::$datos[$clave]);
    }

    public static function remove(string $clave): void
    {
        self::iniciar();
        unset(self::$datos[$clave]);
        self::guardar();
    }

    /** Mensaje temporal (flash) para mostrar tras un redirect */
    public static function mensaje(string $msg, string $tipo = 'ok'): void
    {
        self::set('mensaje', ['tipo' => $tipo, 'msg' => $msg]);
    }

    /** Lee y elimina el mensaje temporal pendiente */
    public static function sacarMensaje(): ?array
    {
        $m = self::get('mensaje');
        if ($m !== null) {
            self::remove('mensaje');
        }
        return is_array($m) ? $m : null;
    }

    /** Regenera el ID de sesión (se usa al iniciar sesión) */
    public static function regenerarId(): void
    {
        self::iniciar();
        $viejo = self::archivo();
        $nuevo = bin2hex(random_bytes(24));
        self::enviarCookie($nuevo, time() + 86400);
        $_COOKIE[self::COOKIE] = $nuevo;
        self::$sid = $nuevo;
        if ($viejo !== null && is_file($viejo)) {
            rename($viejo, (string) self::archivo());
        }
        self::guardar();
    }

    /** Cierra la sesión: borra el archivo del servidor y la cookie */
    public static function destruir(): void
    {
        self::iniciar();
        $f = self::archivo();
        if ($f !== null && is_file($f)) {
            unlink($f);
        }
        self::enviarCookie('', time() - 42000);
        unset($_COOKIE[self::COOKIE]);
        self::$sid = null;
        self::$datos = [];
        self::$cargada = false;
    }
}
