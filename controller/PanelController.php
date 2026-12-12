<?php
/**
 * Panel de gestión del Coordinador de Bienestar / Administrador
 * (controller/PanelController.php).
 * GET /panel muestra la pestaña pedida (?tab=...) ya renderizada en PHP;
 * las acciones son POST sencillos que redirigen de vuelta con mensaje
 * temporal (modal de confirmación).
 */
class PanelController extends Controller
{
    /** GET /panel?tab=resumen|recolecciones|reportes|usuarios|materiales|zonas|qr|auditoria */
    public static function index(Request $request): never
    {
        $user    = Autenticacion::require([ROL_ADMIN, ROL_COORDINADOR]);
        $esAdmin = (int) $user['id_rol'] === ROL_ADMIN;

        $tab = (string) $request->query('tab', 'resumen');
        if (!in_array($tab, ['resumen', 'recolecciones', 'reportes', 'usuarios', 'materiales', 'zonas', 'qr', 'auditoria'], true)) {
            $tab = 'resumen';
        }

        $modeloRec = new RecoleccionModel();
        $data = [
            'title'      => 'Panel de gestión',
            'user'       => $user,
            'tab'        => $tab,
            'esAdmin'    => $esAdmin,
            'materiales' => (new TipoMaterialModel())->todos(),
            'zonas'      => (new ZonaModel())->todos(),
            'roles'      => (new RolModel())->todos(),
            'usuarios'   => (new UsuarioModel())->listarConRol(),
        ];

        if ($tab === 'resumen') {
            $desde = $request->query('fecha_desde');
            $hasta = $request->query('fecha_hasta');
            $data['ind'] = [
                'totales'         => $modeloRec->totalRecolectado($desde, $hasta),
                'aprovechamiento' => $modeloRec->porcentajeAprovechamiento($desde, $hasta),
                'zonas_top'       => $modeloRec->zonasMayorGeneracion(5, $desde, $hasta),
                'por_categoria'   => $modeloRec->distribucionPorCategoria($desde, $hasta),
                'serie_diaria'    => $modeloRec->serieDiaria(14),
                // Datos para las gráficas interactivas (responden al filtro de fechas)
                'serie_rango'     => $modeloRec->serieRango($desde, $hasta),
                'por_zona'        => $modeloRec->zonasMayorGeneracion(50, $desde, $hasta),
                'por_material'    => $modeloRec->distribucionPorMaterial($desde, $hasta),
            ];
            $data['f_ind'] = ['fecha_desde' => $desde ?? '', 'fecha_hasta' => $hasta ?? ''];
        }

        if ($tab === 'qr') {
            // Zonas activas del catálogo y URL absoluta base para los códigos QR
            // (el QR debe apuntar a una URL completa para poder escanearse desde el celular)
            $scheme = (getenv('HTTPS') && getenv('HTTPS') !== 'off') ? 'https' : 'http';
            $host   = getenv('HTTP_HOST') ?: 'localhost';
            $data['zonas_qr'] = (new ZonaModel())->activos();
            $data['base_abs'] = $scheme . '://' . $host . rtrim(BASE_URL, '/');
        }

        if ($tab === 'recolecciones') {
            $f = array_filter([
                'fecha_desde' => $request->query('fecha_desde'),
                'fecha_hasta' => $request->query('fecha_hasta'),
                'id_zona'     => $request->query('id_zona'),
                'id_material' => $request->query('id_material'),
                'id_usuario'  => $request->query('id_usuario'),
                'categoria'   => $request->query('categoria'),
                'estado'      => $request->query('estado', 'activo'),
            ]);
            $pagina = max(1, (int) $request->query('pagina', 1));
            $tam    = 20;
            $data['filtros'] = $f + ['fecha_desde' => '', 'fecha_hasta' => '', 'id_zona' => '', 'id_material' => '', 'id_usuario' => '', 'categoria' => '', 'estado' => 'activo'];
            $data['registros'] = $modeloRec->consultar($f, $tam, ($pagina - 1) * $tam);
            $total = $modeloRec->contar($f);
            $data['pag'] = ['pagina' => $pagina, 'paginas' => max(1, (int) ceil($total / $tam)), 'total' => $total];
            foreach (['ver', 'corregir', 'anular'] as $k) {
                $id = (int) $request->query($k, 0);
                $data[$k . '_rec'] = $id > 0 ? ($modeloRec->consultar(['id_recoleccion' => $id])[0] ?? null) : null;
            }
        }

        $idEditar = (int) $request->query('editar', 0);
        if ($tab === 'usuarios' && $idEditar > 0) {
            $data['editar_usuario'] = (new UsuarioModel())->find($idEditar)?->aFila();
        }
        if ($tab === 'materiales' && $idEditar > 0) {
            $data['editar_material'] = (new TipoMaterialModel())->find($idEditar)?->aFila();
        }
        if ($tab === 'zonas' && $idEditar > 0) {
            $data['editar_zona'] = (new ZonaModel())->find($idEditar)?->aFila();
        }

        if ($tab === 'auditoria') {
            $modeloAud = new AuditoriaModel();
            $fa = array_filter([
                'accion'      => $request->query('accion'),
                'id_usuario'  => $request->query('id_usuario'),
                'fecha_desde' => $request->query('fecha_desde'),
                'fecha_hasta' => $request->query('fecha_hasta'),
            ]);
            $pagina = max(1, (int) $request->query('pagina', 1));
            $data['aud'] = $modeloAud->listar($fa, 50, ($pagina - 1) * 50);
            $data['aud_acciones'] = $modeloAud->acciones();
            $data['f_aud'] = $fa + ['accion' => '', 'id_usuario' => '', 'fecha_desde' => '', 'fecha_hasta' => ''];
            $data['aud_pag'] = $pagina;
        }

        Response::view('panel/dashboard', $data);
    }

    // ---------------- Recolecciones: corregir / anular (borrado lógico) ----------------

    public static function corregirRecoleccion(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN, ROL_COORDINADOR]);
        try {
            $r = (new RecoleccionModel())->corregirValidado((int) $id, $request->all(), $user['id_usuario']);
            Response::mensaje("Recolección #$id corregida (estado: {$r['estado']}). No se eliminó el registro.");
            // URL limpia (sin ?corregir=...): el modal de corrección no se reabre y solo queda la confirmación
            Response::redirect('/panel?tab=recolecciones');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=recolecciones');
        }
    }

    public static function anularRecoleccion(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN, ROL_COORDINADOR]);
        try {
            (new RecoleccionModel())->anularValidado((int) $id, (string) $request->input('motivo', ''), $user['id_usuario']);
            Response::mensaje("Recolección #$id anulada (borrado lógico, no se eliminó).");
            // URL limpia (sin ?anular=...): el modal "Anular registro" se cierra al mostrar la confirmación
            Response::redirect('/panel?tab=recolecciones');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=recolecciones');
        }
    }

    // ---------------- Usuarios (solo Administrador) ----------------

    /** Construye la entidad Usuario desde el formulario, validando reglas */
    private static function validarUsuario(Request $request, bool $esEdicion): Usuario
    {
        $u = new Usuario();
        $u->setNombre(trim((string) $request->input('nombre', '')));
        $u->setApellido(trim((string) $request->input('apellido', '')));
        $u->setCorreo(trim((string) $request->input('correo', '')));
        $u->setUsername(trim((string) $request->input('username', '')));
        $u->setPassword((string) $request->input('password', ''));
        $u->setIdRol((int) $request->input('id_rol', 0));
        $estado = (string) $request->input('estado', 'activo');
        $u->setEstado(in_array($estado, ['activo', 'inactivo'], true) ? $estado : 'activo');

        if ($u->getNombre() === '' || $u->getApellido() === '') {
            throw new RuntimeException('Nombre y apellido son obligatorios.');
        }
        if (!filter_var($u->getCorreo(), FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Correo no válido.');
        }
        if ($u->getUsername() === '') {
            throw new RuntimeException('El nombre de usuario es obligatorio.');
        }
        if (!in_array($u->getIdRol(), [ROL_ADMIN, ROL_COORDINADOR, ROL_OPERATIVO], true)) {
            throw new RuntimeException('Rol no válido.');
        }
        if (!$esEdicion && strlen($u->getPassword()) < 6) {
            throw new RuntimeException('La contraseña debe tener al menos 6 caracteres.');
        }
        return $u;
    }

    public static function crearUsuario(Request $request): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        $modelo = new UsuarioModel();
        try {
            $u = self::validarUsuario($request, false);
            if ($modelo->existeUsernameOCorreo($u->getUsername(), $u->getCorreo())) {
                throw new RuntimeException('Ya existe un usuario con ese nombre de usuario o correo.');
            }
            $id = $modelo->crear($u);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'CREAR_USUARIO', 'usuario', $id,
                "Usuario {$u->getUsername()} creado con rol {$u->getIdRol()}");
            Response::mensaje("Usuario '{$u->getUsername()}' creado correctamente.");
            // URL limpia (sin #modal-nuevo-usuario): el modal de creación se cierra tras guardar
            Response::redirect('/panel?tab=usuarios');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=usuarios');
        }
    }

    public static function editarUsuario(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        $modelo = new UsuarioModel();
        try {
            if ($modelo->find((int) $id) === null) {
                throw new RuntimeException('Usuario no encontrado.');
            }
            $u = self::validarUsuario($request, true);
            if ($modelo->existeUsernameOCorreo($u->getUsername(), $u->getCorreo(), (int) $id)) {
                throw new RuntimeException('Ya existe otro usuario con ese nombre de usuario o correo.');
            }
            $modelo->actualizar((int) $id, $u);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'EDITAR_USUARIO', 'usuario', (int) $id,
                "Usuario {$u->getUsername()} actualizado");
            Response::mensaje("Usuario '{$u->getUsername()}' editado correctamente.");
            // URL limpia (sin ?editar=...): el modal "Editar usuario" se cierra al mostrar la confirmación
            Response::redirect('/panel?tab=usuarios');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=usuarios');
        }
    }

    public static function toggleUsuario(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        $modelo = new UsuarioModel();
        $actual = $modelo->find((int) $id);
        if ($actual === null) {
            Response::mensaje('Usuario no encontrado.', 'error');
        } elseif ($actual->getIdUsuario() === $user['id_usuario']) {
            Response::mensaje('No puede desactivar su propia cuenta.', 'error');
        } else {
            $nuevo = $actual->getEstado() === 'activo' ? 'inactivo' : 'activo';
            $modelo->cambiarEstado((int) $id, $nuevo);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'TOGGLE_USUARIO', 'usuario', (int) $id,
                "Estado cambiado a '$nuevo'");
            Response::mensaje("Cuenta {$actual->getUsername()} ahora está '$nuevo'.");
        }
        Response::back('/panel?tab=usuarios');
    }

    // ---------------- Materiales (solo Administrador) ----------------

    private static function validarMaterial(Request $request): TipoMaterial
    {
        $m = new TipoMaterial();
        $m->setNombre(trim((string) $request->input('nombre', '')));
        $categoria = (string) $request->input('categoria', '');
        if (!in_array($categoria, ['aprovechable', 'no_aprovechable', 'organico'], true)) {
            throw new RuntimeException('Categoría no válida.');
        }
        $m->setCategoria($categoria);
        $unidad = (string) $request->input('unidad', 'kg');
        $m->setUnidad(in_array($unidad, ['kg', 'l'], true) ? $unidad : 'kg');
        $m->setActivo((int) $request->input('activo', 1));
        if ($m->getNombre() === '') {
            throw new RuntimeException('El nombre del material es obligatorio.');
        }
        return $m;
    }

    public static function crearMaterial(Request $request): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        try {
            $m = self::validarMaterial($request);
            $id = (new TipoMaterialModel())->crear($m);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'CREAR_MATERIAL', 'tipo_material', $id,
                "Material {$m->getNombre()} ({$m->getCategoria()}, {$m->getUnidad()})");
            Response::mensaje("Material '{$m->getNombre()}' creado.");
            Response::redirect('/panel?tab=materiales');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=materiales');
        }
    }

    public static function editarMaterial(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        try {
            $m = self::validarMaterial($request);
            (new TipoMaterialModel())->actualizar((int) $id, $m);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'EDITAR_MATERIAL', 'tipo_material', (int) $id,
                "Material {$m->getNombre()} actualizado");
            Response::mensaje("Material '{$m->getNombre()}' editado correctamente.");
            // URL limpia (sin ?editar=...): el modal de edición se cierra al mostrar la confirmación
            Response::redirect('/panel?tab=materiales');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=materiales');
        }
    }

    public static function toggleMaterial(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        (new TipoMaterialModel())->toggle((int) $id);
        (new AuditoriaModel())->registrar($user['id_usuario'], 'TOGGLE_MATERIAL', 'tipo_material', (int) $id,
            'activar/desactivar');
        Response::mensaje('Estado del material actualizado.');
        Response::back('/panel?tab=materiales');
    }

    // ---------------- Zonas (solo Administrador) ----------------

    private static function validarZona(Request $request): Zona
    {
        $z = new Zona();
        $z->setNombre(trim((string) $request->input('nombre', '')));
        $dependencia = trim((string) $request->input('dependencia', ''));
        $z->setDependencia($dependencia !== '' ? $dependencia : null);
        $z->setActivo((int) $request->input('activo', 1));
        if ($z->getNombre() === '') {
            throw new RuntimeException('El nombre de la zona es obligatorio.');
        }
        return $z;
    }

    public static function crearZona(Request $request): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        try {
            $z = self::validarZona($request);
            $id = (new ZonaModel())->crear($z);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'CREAR_ZONA', 'zona', $id,
                "Zona {$z->getNombre()}");
            Response::mensaje("Zona '{$z->getNombre()}' creada.");
            Response::redirect('/panel?tab=zonas');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=zonas');
        }
    }

    public static function editarZona(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        try {
            $z = self::validarZona($request);
            (new ZonaModel())->actualizar((int) $id, $z);
            (new AuditoriaModel())->registrar($user['id_usuario'], 'EDITAR_ZONA', 'zona', (int) $id,
                "Zona {$z->getNombre()} actualizada");
            Response::mensaje("Zona '{$z->getNombre()}' editada correctamente.");
            // URL limpia (sin ?editar=...): el modal de edición se cierra al mostrar la confirmación
            Response::redirect('/panel?tab=zonas');
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
            Response::back('/panel?tab=zonas');
        }
    }

    public static function toggleZona(Request $request, string $id): never
    {
        $user = Autenticacion::require([ROL_ADMIN]);
        (new ZonaModel())->toggle((int) $id);
        (new AuditoriaModel())->registrar($user['id_usuario'], 'TOGGLE_ZONA', 'zona', (int) $id,
            'activar/desactivar');
        Response::mensaje('Estado de la zona actualizado.');
        Response::back('/panel?tab=zonas');
    }
}
