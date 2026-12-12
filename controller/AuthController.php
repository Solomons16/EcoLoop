<?php
/**
 * Controlador de autenticación (controller/AuthController.php):
 * inicio de sesión, cierre de sesión y página raíz.
 */
class AuthController extends Controller
{
    /** GET / — raíz: según el usuario autenticado */
    public static function inicio(): never
    {
        $u = Autenticacion::usuario();
        Response::redirect($u ? Autenticacion::home($u) : '/login');
    }

    /** GET /login — formulario público de inicio de sesión */
    public static function formLogin(): never
    {
        $u = Autenticacion::usuario();
        if ($u !== null) {
            Response::redirect(Autenticacion::home($u));
        }
        // Destino pendiente (p. ej. /operativo?id_zona=5 de un QR) para volver tras iniciar sesión
        $redirect = Session::get('url_despues_login', '');
        Response::view('auth/login', ['redirect' => is_string($redirect) ? $redirect : ''], 'auth');
    }

    /** POST /login — procesa credenciales (contraseña en texto plano) y registra auditoría */
    public static function login(Request $request): never
    {
        $username = trim((string) $request->input('username', ''));
        $password = (string) $request->input('password', '');

        if ($username === '' || $password === '') {
            Session::set('login_username', $username);
            Response::mensaje('Ingrese usuario y contraseña.', 'error');
            Response::redirect('/login');
        }

        try {
            $modelo  = new UsuarioModel();
            $auditoria = new AuditoriaModel();
            $usuario = $modelo->findByUsername($username);

            if ($usuario === null || !hash_equals($usuario->getPassword(), $password)) {
                $auditoria->registrar(null, 'LOGIN_FALLIDO', 'usuario', null,
                    "Intento de acceso fallido para usuario '$username'");
                throw new RuntimeException('Usuario o contraseña incorrectos.');
            }
            if ($usuario->getEstado() !== 'activo') {
                $auditoria->registrar($usuario->getIdUsuario(), 'LOGIN_BLOQUEADO', 'usuario',
                    $usuario->getIdUsuario(), 'Cuenta inactiva');
                throw new RuntimeException('La cuenta está inactiva. Contacte al administrador.');
            }

            $auditoria->registrar($usuario->getIdUsuario(), 'LOGIN_OK', 'usuario',
                $usuario->getIdUsuario(), 'Inicio de sesión exitoso');

            Autenticacion::login($usuario->aFila());

            // Destino tras el login: campo hidden del formulario o sesión (QR con zona)
            $dest = trim((string) ($request->input('redirect') ?? ''));
            if ($dest === '') {
                $dest = (string) (Session::get('url_despues_login') ?? '');
            }
            Session::remove('url_despues_login');
            $home = Autenticacion::home($usuario->aFila());
            if ($dest !== '' && str_starts_with($dest, '/') && !str_starts_with($dest, '//')
                && preg_match('#^/[A-Za-z0-9_\-./?&=%]*$#', $dest) === 1) {
                $home = $dest; // ruta interna válida (solo rutas de la propia app)
            }

            Response::mensaje('Bienvenido, ' . $usuario->getNombre() . '.');
            Response::redirect($home);
        } catch (RuntimeException $e) {
            Session::set('login_username', $username);
            Response::mensaje($e->getMessage(), 'error');
            Response::redirect('/login');
        }
    }

    /** GET /logout — cierra la sesión */
    public static function logout(): never
    {
        $u = Autenticacion::usuario();
        if ($u !== null) {
            (new AuditoriaModel())->registrar($u['id_usuario'], 'LOGOUT', 'usuario',
                $u['id_usuario'], 'Cierre de sesión');
        }
        Autenticacion::logout();
        Response::mensaje('Sesión cerrada correctamente.');
        Response::redirect('/login');
    }
}

