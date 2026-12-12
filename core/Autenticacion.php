<?php
/**
 * Control de acceso por sesión y por rol (core/Autenticacion.php).
 * El usuario autenticado vive en la sesión bajo la clave 'ecoloop_user',
 * gestionada únicamente por la clase Session.
 */
final class Autenticacion
{
    public static function usuario(): ?array
    {
        $u = Session::get('ecoloop_user');
        return is_array($u) ? $u : null;
    }

    public static function login(array $usuario): void
    {
        Session::regenerarId();
        unset($usuario['password']);
        $usuario['id_usuario'] = (int) $usuario['id_usuario'];
        $usuario['id_rol']     = (int) $usuario['id_rol'];
        Session::set('ecoloop_user', $usuario);
    }

    public static function logout(): void
    {
        Session::destruir();
    }

    /** Exige sesión iniciada (y opcionalmente uno de los roles indicados) */
    public static function require(array $roles = []): array
    {
        $u = self::usuario();
        if ($u === null) {
            // Recuerda el destino pedido (p. ej. /operativo?id_zona=5 al escanear un QR)
            // para enviarlo al formulario de Registrar Recolección justo después del login.
            Session::set('url_despues_login', (new Request())->fullPath());
            Response::mensaje('Inicie sesión para continuar.', 'error');
            Response::redirect('/login');
        }
        if ($roles !== [] && !in_array((int) $u['id_rol'], $roles, true)) {
            Response::mensaje('No tiene permisos para ver esa página.', 'error');
            Response::redirect(self::home($u));
        }
        return $u;
    }

    public static function home(array $u): string
    {
        return (int) $u['id_rol'] === ROL_OPERATIVO ? '/operativo' : '/panel';
    }
}

