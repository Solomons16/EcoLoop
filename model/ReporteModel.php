<?php
/**
 * Modelo de reportes consolidados semanales/mensuales (model/ReporteModel.php).
 * Exporta en CSV o PDF (la librería tFPDF genera el PDF: libs/tfpdf/).
 */
require_once BASE_PATH . '/libs/tfpdf/tfpdf.php';

class ReporteModel
{
    private RecoleccionModel $recoleccion;

    public function __construct()
    {
        $this->recoleccion = new RecoleccionModel();
    }

    /**
     * Calcula el rango de fechas del reporte.
     * tipo = 'semanal' (últimos 7 días) o 'mensual' (mes actual).
     * @return array{desde:string, hasta:string}
     */
    public function rango(string $tipo): array
    {
        if ($tipo === 'mensual') {
            return ['desde' => date('Y-m-01'), 'hasta' => date('Y-m-t')];
        }
        // semanal: lunes de la semana actual hasta hoy
        $desde = date('Y-m-d', strtotime('monday this week'));
        $hasta = date('Y-m-d');
        return ['desde' => $desde, 'hasta' => $hasta];
    }

    /** Filas consolidadas del período (solo registros activos) */
    public function filas(string $desde, string $hasta): array
    {
        $f = ['fecha_desde' => $desde, 'fecha_hasta' => $hasta];
        return $this->recoleccion->consultar($f);
    }

    /** Resumen del período para el encabezado del reporte */
    public function resumen(string $desde, string $hasta): array
    {
        return [
            'totales'         => $this->recoleccion->totalRecolectado($desde, $hasta),
            'aprovechamiento' => $this->recoleccion->porcentajeAprovechamiento($desde, $hasta),
            'zonas_top'       => $this->recoleccion->zonasMayorGeneracion(5, $desde, $hasta),
            'por_categoria'   => $this->recoleccion->distribucionPorCategoria($desde, $hasta),
        ];
    }

    /**
     * Genera el contenido CSV del reporte como tabla limpia y única:
     * la primera fila es el encabezado de columnas y cada fila siguiente
     * es un registro (sin filas de metadatos ni bloques sueltos, para que
     * Excel lo abra ordenado en columnas).
     * Usa «;» como separador (Excel en español) y BOM UTF-8.
     */
    public function csv(string $tipo): string
    {
        [$desde, $hasta] = array_values($this->rango($tipo));
        $filas = $this->filas($desde, $hasta);

        $header = ['ID','Fecha','Hora','Responsable','Material','Categoria','Zona','Dependencia','Cantidad','Unidad','Estado','Observaciones'];
        $out = $this->csvRow($header) . "\r\n";
        foreach ($filas as $r) {
            $out .= $this->csvRow([
                $r['id_recoleccion'], $r['fecha'], $this->hora12($r['hora']),
                $r['usuario_nombre'] . ' ' . $r['usuario_apellido'],
                $r['material_nombre'], $r['material_categoria'],
                $r['zona_nombre'], $r['zona_dependencia'] ?? '',
                $r['cantidad'], $r['unidad'], $r['estado'],
                $r['observaciones'] ?? '',
            ]) . "\r\n";
        }
        return "\xEF\xBB\xBF" . $out; // BOM UTF-8 para Excel
    }

    /** Hora en formato 12 horas con AM/PM (p. ej. "1:45 PM") */
    private function hora12(string $hora): string
    {
        $ts = strtotime($hora);
        if ($ts === false) { return $hora; }
        $h = (int) date('G', $ts);
        $h12 = $h % 12;
        if ($h12 === 0) { $h12 = 12; }
        return sprintf('%d:%s %s', $h12, date('i', $ts), $h < 12 ? 'AM' : 'PM');
    }

    /** Fecha-hora en formato 12 horas con AM/PM (p. ej. "2026-11-19 1:45 PM") */
    private function fechaHora12(string $fechaHora): string
    {
        $ts = strtotime($fechaHora);
        if ($ts === false) { return $fechaHora; }
        return date('Y-m-d', $ts) . ' ' . $this->hora12(date('H:i:s', $ts));
    }

    private function csvRow(array $cols): string
    {
        $cells = array_map(function ($c) {
            $c = (string) $c;
            if (preg_match('/[";\r\n]/', $c)) {
                $c = '"' . str_replace('"', '""', $c) . '"';
            }
            return $c;
        }, $cols);
        return implode(';', $cells); // «;»: separador de columnas en Excel (español)
    }

    /**
     * Convierte texto UTF-8 a Windows-1252, la codificación que usan las
     * fuentes base (core fonts) de tFPDF. Así las tildes (gestión), la ñ y
     * los nombres propios (Gómez, etc.) se renderizan correctamente en el
     * PDF en lugar de mostrarse con símbolos alterados.
     */
    private function t(string $texto): string
    {
        $conv = @mb_convert_encoding($texto, 'Windows-1252', 'UTF-8');
        if ($conv !== false && $conv !== '') {
            return $conv;
        }
        $iconv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
        return $iconv !== false ? $iconv : $texto;
    }

    /** Genera el contenido PDF del reporte usando la librería tFPDF */
    public function pdf(string $tipo): string
    {
        [$desde, $hasta] = array_values($this->rango($tipo));
        $filas = $this->filas($desde, $hasta);
        $resumen = $this->resumen($desde, $hasta);

        $pdf = new tFPDF('P', 'mm', 'Letter');
        $pdf->SetTitle($this->t('EcoLoop - Reporte ' . ucfirst($tipo)));
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        // Encabezado
        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->Cell(0, 10, $this->t('EcoLoop - Gestión de residuos sólidos'), 0, 1, 'C');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->Cell(0, 7, $this->t('UDI - Sede Barrancabermeja - Bienestar Universitario'), 0, 1, 'C');
        $pdf->Cell(0, 7, $this->t('Reporte ' . ucfirst($tipo) . "  |  Período: $desde a $hasta"), 0, 1, 'C');
        $pdf->SetFont('helvetica', 'I', 9);
        $pdf->Cell(0, 6, $this->t('Generado: ' . $this->fechaHora12(date('Y-m-d H:i:s'))), 0, 1, 'C');
        $pdf->Ln(4);

        // Resumen
        $t = $resumen['totales'];
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'RESUMEN', 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        $pdf->Cell(0, 6, $this->t("Total recolectado: {$t['total_kg']} kg  |  {$t['total_l']} l  |  {$t['total_registros']} registros activos"), 0, 1);
        $pdf->Cell(0, 6, $this->t('Porcentaje de aprovechamiento: ' . $resumen['aprovechamiento']['porcentaje_aprovechamiento'] . ' %'), 0, 1);
        $pdf->Ln(2);

        $pdf->SetFont('helvetica', 'B', 11);
        $pdf->Cell(0, 7, $this->t('Zonas con mayor generación:'), 0, 1);
        $pdf->SetFont('helvetica', '', 10);
        foreach ($resumen['zonas_top'] as $z) {
            $pdf->Cell(0, 6, $this->t("  - {$z['zona']}: {$z['kg']} kg ({$z['registros']} registros)"), 0, 1);
        }
        if (!$resumen['zonas_top']) {
            $pdf->Cell(0, 6, $this->t('  Sin datos en el período.'), 0, 1);
        }
        $pdf->Ln(2);

        // Detalle
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'DETALLE DE RECOLECCIONES', 0, 1);
        $pdf->SetFont('courier', '', 8);
        foreach ($filas as $r) {
            $pdf->SetFont('courier', 'B', 8);
            $pdf->Cell(0, 5, $this->t("#{$r['id_recoleccion']} | {$r['fecha']} {$this->hora12($r['hora'])} | {$r['usuario_nombre']} {$r['usuario_apellido']}"), 0, 1);
            $pdf->SetFont('courier', '', 8);
            $pdf->Cell(0, 5, $this->t("    {$r['material_nombre']} ({$r['material_categoria']}) - {$r['cantidad']} {$r['unidad']} - {$r['zona_nombre']} - estado: {$r['estado']}"), 0, 1);
            if (!empty($r['observaciones'])) {
                $pdf->Cell(0, 5, $this->t('    Obs: ' . $r['observaciones']), 0, 1);
            }
        }
        if (!$filas) {
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, $this->t('No hay recolecciones activas en el período.'), 0, 1);
        }

        return $pdf->Output('reporte.pdf', 'S');
    }
}
