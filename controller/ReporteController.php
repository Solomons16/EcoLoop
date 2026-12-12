<?php
/**
 * Descarga de reportes consolidados semanales/mensuales en CSV o PDF
 * (controller/ReporteController.php).
 */
class ReporteController extends Controller
{
    /** GET /reportes/{semanal|mensual}?formato=csv|pdf */
    public static function descargar(Request $request, string $tipo): never
    {
        Autenticacion::require([ROL_ADMIN, ROL_COORDINADOR]);
        if (!in_array($tipo, ['semanal', 'mensual'], true)) {
            Response::mensaje('Tipo de reporte no válido.', 'error');
            Response::back('/panel');
        }
        $formato = $request->query('formato', 'csv');
        if (!in_array($formato, ['csv', 'pdf'], true)) {
            $formato = 'csv';
        }

        $modelo  = new ReporteModel();
        $nombre  = 'ecoloop_reporte_' . $tipo . '_' . date('Ymd_His');
        if ($formato === 'csv') {
            Response::download($nombre . '.csv', $modelo->csv($tipo), 'text/csv; charset=utf-8');
        }
        Response::download($nombre . '.pdf', $modelo->pdf($tipo), 'application/pdf');
    }
}

