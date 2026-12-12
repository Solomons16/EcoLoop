<?php
/**
 * Vista móvil del Personal Operativo (controller/OperativoController.php):
 * registrar recolecciones en el centro de acopio y consultar su historial.
 */
class OperativoController extends Controller
{
    /** GET /operativo — admite ?id_zona= (QR de zona) para preseleccionar la zona */
    public static function index(Request $request): never
    {
        $user = Autenticacion::require([ROL_OPERATIVO]);

        $filtros = array_filter([
            'fecha_desde' => $request->query('fecha_desde'),
            'fecha_hasta' => $request->query('fecha_hasta'),
            'id_material' => $request->query('id_material'),
            'estado'      => $request->query('estado'),
        ]);

        // Zona indicada por el código QR escaneado (?id_zona=N): se valida que exista y esté activa
        $zonaQr = null;
        $idZonaQr = (int) $request->query('id_zona', 0);
        if ($idZonaQr > 0) {
            $z = (new ZonaModel())->find($idZonaQr);
            if ($z !== null && $z->getActivo() === 1) {
                $zonaQr = $z->aFila();
            }
        }

        Response::view('operativo/index', [
            'title'      => 'Centro de acopio',
            'user'       => $user,
            'materiales' => (new TipoMaterialModel())->activos(),
            'zonas'      => (new ZonaModel())->activos(),
            'mis'        => (new RecoleccionModel())->historialDeUsuario($user['id_usuario'], $filtros),
            'filtros'    => $filtros + ['fecha_desde' => '', 'fecha_hasta' => '', 'id_material' => '', 'estado' => ''],
            'zona_qr'    => $zonaQr,
        ]);
    }

    /** POST /recolecciones — registra una recolección (fecha/hora/usuario automáticos) + foto opcional */
    public static function crear(Request $request): never
    {
        $user = Autenticacion::require([ROL_ADMIN, ROL_COORDINADOR, ROL_OPERATIVO]);
        try {
            $modelo   = new RecoleccionModel();
            $registro = $modelo->crearValidado($request->all(), $user['id_usuario']);

            // Foto de evidencia (opcional): se guarda en public/uploads/recolecciones
            $foto = self::guardarFotoSiExiste($_FILES['foto'] ?? null);
            if ($foto !== null) {
                $modelo->asignarFoto((int) $registro['id_recoleccion'], $foto);
            }

            $aviso = $foto !== null ? ' (con foto de evidencia)' : '';
            Response::mensaje("Recolección #{$registro['id_recoleccion']} registrada{$aviso}: {$registro['cantidad']} {$registro['unidad']} de {$registro['material_nombre']}.");
        } catch (RuntimeException $e) {
            Response::mensaje($e->getMessage(), 'error');
        }
        Response::back('/operativo');
    }

    /**
     * Guarda la foto subida (multipart) en public/uploads/recolecciones y devuelve
     * la ruta relativa pública; null si no se envió archivo.
     * @throws RuntimeException si el archivo no es válido
     */
    private static function guardarFotoSiExiste(?array $file): ?string
    {
        if ($file === null || !isset($file['error'])) {
            return null;
        }
        if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('No se pudo recibir la foto (código de error ' . (int) $file['error'] . '). Intente de nuevo.');
        }
        if ((int) $file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('La foto supera el tamaño máximo permitido de 5 MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file((string) $file['tmp_name']);
        $ext   = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => null,
        };
        if ($ext === null) {
            throw new RuntimeException('Formato de imagen no válido: use JPG, PNG o WebP.');
        }
        $dir = BASE_PATH . '/public/uploads/recolecciones';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $nombre = 'rec_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $nombre)) {
            throw new RuntimeException('No se pudo guardar la foto en el servidor.');
        }
        return 'public/uploads/recolecciones/' . $nombre;
    }
}

