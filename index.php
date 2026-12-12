<?php
/**
 * EcoLoop - Front controller (MVC clásico).
 * Todas las peticiones pasan por aquí (ver .htaccess).
 * Formularios GET/POST normales y vistas renderizadas en PHP.
 */

require_once __DIR__ . '/core/database.php'; // carga config/configuracion.php + clase Database

// Con el servidor embebido (php -S): dejar que sirva los estáticos de public/
$__uri = getenv('REQUEST_URI') ?: '';
$__path = parse_url($__uri, PHP_URL_PATH) ?: '';
if (str_starts_with($__path, '/public/') && is_file(__DIR__ . $__path)) {
    return false;
}

Session::iniciar();

$request = new Request();
$method  = $request->method();
$path    = $request->path();

// Rutas: [método, patrón, callable]
$routes = [
    ['GET',  '/',                                  fn() => AuthController::inicio()],
    ['GET',  '/login',                             fn() => AuthController::formLogin()],
    ['POST', '/login',                             fn() => AuthController::login($request)],
    ['GET',  '/logout',                            fn() => AuthController::logout()],

    ['GET',  '/operativo',                         fn() => OperativoController::index($request)],
    ['POST', '/recolecciones',                     fn() => OperativoController::crear($request)],

    ['GET',  '/panel',                             fn() => PanelController::index($request)],
    ['POST', '/panel/recolecciones/{id}/corregir', fn($r, $id) => PanelController::corregirRecoleccion($r, $id)],
    ['POST', '/panel/recolecciones/{id}/anular',   fn($r, $id) => PanelController::anularRecoleccion($r, $id)],

    ['POST', '/panel/usuarios',                    fn() => PanelController::crearUsuario($request)],
    ['POST', '/panel/usuarios/{id}/editar',        fn($r, $id) => PanelController::editarUsuario($r, $id)],
    ['POST', '/panel/usuarios/{id}/toggle',        fn($r, $id) => PanelController::toggleUsuario($r, $id)],

    ['POST', '/panel/materiales',                  fn() => PanelController::crearMaterial($request)],
    ['POST', '/panel/materiales/{id}/editar',      fn($r, $id) => PanelController::editarMaterial($r, $id)],
    ['POST', '/panel/materiales/{id}/toggle',      fn($r, $id) => PanelController::toggleMaterial($r, $id)],

    ['POST', '/panel/zonas',                       fn() => PanelController::crearZona($request)],
    ['POST', '/panel/zonas/{id}/editar',           fn($r, $id) => PanelController::editarZona($r, $id)],
    ['POST', '/panel/zonas/{id}/toggle',           fn($r, $id) => PanelController::toggleZona($r, $id)],

    ['GET',  '/reportes/{tipo}',                   fn($r, $tipo) => ReporteController::descargar($r, $tipo)],
];

foreach ($routes as [$rmethod, $pattern, $handler]) {
    if ($rmethod !== $method) { continue; }
    $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern);
    if (preg_match('#^' . $regex . '$#', $path, $matches)) {
        $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
        try {
            $handler($request, ...$params);
        } catch (Throwable $e) {
            error_log('[EcoLoop] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            Response::mensaje('Ocurrió un error interno. Intente de nuevo.', 'error');
            Response::back('/panel');
        }
        exit;
    }
}

http_response_code(404);
Response::view('error/404', [], 'auth', 404);

