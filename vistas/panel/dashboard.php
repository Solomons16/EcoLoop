<?php
/** Panel de gestión (renderizado en PHP). Variables: $tab, $user, $esAdmin, $materiales, $zonas, $roles, $usuarios, ... */
$catLabels = ['aprovechable' => 'Aprovechable', 'no_aprovechable' => 'No aprovechable', 'organico' => 'Orgánico'];
$estLabels = ['activo' => 'Activo', 'corregido' => 'Corregido', 'anulado' => 'Anulado'];
$badges = ['activo' => 'badge-ok', 'corregido' => 'badge-warn', 'anulado' => 'badge-danger'];
$qs = function (array $extra = []) use ($tab) {
    return BASE_URL . '/panel?' . http_build_query(array_merge(['tab' => $tab], $extra));
};
// Formato de hora 12 horas (a. m. / p. m.) para la visualización
$fmtHora = function (string $hora): string {
    $ts = strtotime($hora);
    if ($ts === false) { return $hora; }
    $h = (int) date('G', $ts);
    $h12 = $h % 12;
    if ($h12 === 0) { $h12 = 12; }
    return sprintf('%d:%s %s', $h12, date('i', $ts), $h < 12 ? 'a. m.' : 'p. m.');
};
?>

<?php if ($tab === 'resumen'): ?>
<section class="tab-panel active">
    <div class="banner-resumen">
        <img class="banner-img" src="<?= BASE_URL ?>/public/img/iconos/banner.png" alt="Juntos por un campus más sostenible">
    </div>
    <form class="filters" method="get" action="<?= BASE_URL ?>/panel">
        <input type="hidden" name="tab" value="resumen">
        <div class="filters-grid">
            <label>Desde <input type="date" name="fecha_desde" value="<?= htmlspecialchars($f_ind['fecha_desde']) ?>"></label>
            <label>Hasta <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($f_ind['fecha_hasta']) ?>"></label>
        </div>
        <button type="submit" class="btn btn-secondary btn-sm"><i class="ph ph-magnifying-glass"></i> Aplicar</button>
    </form>
    <div class="cards">
        <div class="card stat"><span class="stat-icon stat-img"><img src="<?= BASE_URL ?>/public/img/iconos/17_badge_kpi_reciclaje_verde.png" alt=""></span><span class="stat-value"><?= number_format((float)$ind['totales']['total_kg'], 2) ?></span><span class="stat-label">Total recolectado (kg)</span></div>
        <div class="card stat"><span class="stat-icon stat-img"><img src="<?= BASE_URL ?>/public/img/iconos/18_badge_kpi_papelera_azul.png" alt=""></span><span class="stat-value"><?= number_format((float)$ind['totales']['total_l'], 2) ?></span><span class="stat-label">Total (litros)</span></div>
        <div class="card stat"><span class="stat-icon stat-img"><img src="<?= BASE_URL ?>/public/img/iconos/19_badge_kpi_hoja_verde.png" alt=""></span><span class="stat-value"><?= (int)$ind['totales']['total_registros'] ?></span><span class="stat-label">Registros activos</span></div>
        <div class="card stat"><span class="stat-icon stat-circular"><i class="ph-fill ph-arrows-clockwise"></i></span><span class="stat-value"><?= $ind['aprovechamiento']['porcentaje_aprovechamiento'] ?> %</span><span class="stat-label">% Aprovechamiento</span></div>
    </div>

    <?php
    // Datos para las gráficas interactivas (Chart.js): responden al filtro de fechas aplicado
    $fmtFechaCorta = function (string $f): string {
        $ts = strtotime($f);
        return $ts ? date('d/m', $ts) : $f;
    };
    $datosGraficas = [
        'tendencia' => [
            'labels' => array_map(fn($s) => $fmtFechaCorta((string) $s['fecha']), $ind['serie_rango']),
            'kg'     => array_map(fn($s) => (float) $s['kg'], $ind['serie_rango']),
            'litros' => array_map(fn($s) => (float) $s['litros'], $ind['serie_rango']),
        ],
        'zonas' => [
            'labels' => array_map(fn($z) => (string) $z['zona'], $ind['por_zona']),
            'kg'     => array_map(fn($z) => (float) $z['kg'], $ind['por_zona']),
            'litros' => array_map(fn($z) => (float) $z['litros'], $ind['por_zona']),
        ],
        'materiales' => [
            'labels' => array_map(fn($m) => (string) $m['material'], $ind['por_material']),
            'kg'     => array_map(fn($m) => (float) $m['kg'], $ind['por_material']),
        ],
    ];
    ?>
    <div class="grid-charts">
        <div class="card chart-card chart-wide">
            <div class="card-header"><h3><i class="ph ph-chart-line-up"></i> Tendencia de recolección (kg y litros)</h3></div>
            <?php if (!$ind['serie_rango']): ?><p class="muted center">Sin datos en el periodo seleccionado.</p><?php endif; ?>
            <div class="chart-box chart-tall"><canvas id="chart-tendencia" role="img" aria-label="Gráfica de tendencia de kilogramos y litros recolectados"></canvas></div>
        </div>
        <div class="card chart-card">
            <div class="card-header"><h3><i class="ph ph-chart-bar"></i> Volumen por zona del campus</h3></div>
            <?php if (!$ind['por_zona']): ?><p class="muted center">Sin datos en el periodo seleccionado.</p><?php endif; ?>
            <div class="chart-box"><canvas id="chart-zonas" role="img" aria-label="Gráfica de barras de volumen recolectado por zona"></canvas></div>
        </div>
        <div class="card chart-card">
            <div class="card-header"><h3><i class="ph ph-chart-pie-slice"></i> Distribución por tipo de material (kg)</h3></div>
            <?php if (!$ind['por_material']): ?><p class="muted center">Sin datos en el periodo seleccionado.</p><?php endif; ?>
            <div class="chart-box"><canvas id="chart-materiales" role="img" aria-label="Gráfica circular de distribución por tipo de material"></canvas></div>
        </div>
    </div>
    <script id="datos-graficas" type="application/json"><?= json_encode($datosGraficas, JSON_UNESCAPED_UNICODE) ?></script>
    <script src="<?= BASE_URL ?>/public/vendor/chartjs/chart.umd.min.js?v=<?= filemtime(BASE_PATH . '/public/vendor/chartjs/chart.umd.min.js') ?>"></script>
    <script src="<?= BASE_URL ?>/public/js/charts.js?v=<?= is_file(BASE_PATH . '/public/js/charts.js') ? filemtime(BASE_PATH . '/public/js/charts.js') : time() ?>"></script>

    <div class="grid-3">
        <div class="card card-logro">
            <div class="card-header"><h3><img class="sec-ico" src="<?= BASE_URL ?>/public/img/iconos/26_icono_alerta_hoja_verde.png" alt=""> Zonas con mayor generación</h3></div>
            <div class="list">
                <?php if (!$ind['zonas_top']): ?><p class="muted center">Sin datos en el periodo.</p><?php endif; ?>
                <?php foreach ($ind['zonas_top'] as $z): ?>
                    <div class="list-item">
                        <div class="list-item-main"><strong><?= htmlspecialchars($z['zona']) ?></strong>
                        <span class="muted"><?= htmlspecialchars($z['dependencia'] ?? '') ?> · <?= (int)$z['registros'] ?> registros</span></div>
                        <div class="list-item-side"><span class="cantidad"><?= number_format((float)$z['kg'], 2) ?> kg</span>
                        <?php if ((float)$z['litros'] > 0): ?><span class="cantidad"><?= number_format((float)$z['litros'], 2) ?> l</span><?php endif; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3><i class="ph ph-chart-pie-slice"></i> Distribución por categoría (kg)</h3></div>
            <div class="list">
                <?php if (!$ind['por_categoria']): ?><p class="muted center">Sin datos.</p><?php endif; ?>
                <?php foreach ($ind['por_categoria'] as $c): ?>
                    <div class="list-item">
                        <div class="list-item-main"><strong><?= $catLabels[$c['categoria']] ?? $c['categoria'] ?></strong>
                        <span class="muted"><?= (int)$c['registros'] ?> registros</span></div>
                        <div class="list-item-side"><span class="cantidad"><?= number_format((float)$c['kg'], 2) ?> kg</span></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card-header"><h3><i class="ph ph-chart-bar"></i> Últimos 14 días (kg)</h3></div>
            <div class="bars">
                <?php $serie = $ind['serie_diaria'] ?: [['kg' => 0]]; $max = max(1, ...array_map(fn($s) => (float)$s['kg'], $serie)); ?>
                <?php if (!$ind['serie_diaria']): ?><p class="muted center">Sin datos.</p><?php endif; ?>
                <?php foreach ($ind['serie_diaria'] as $s): ?>
                    <div class="bar-row" title="<?= htmlspecialchars($s['fecha']) ?>: <?= number_format((float)$s['kg'], 2) ?> kg">
                        <span class="bar-label"><?= htmlspecialchars(substr($s['fecha'], 5)) ?></span>
                        <div class="bar" style="width:<?= round((float)$s['kg'] / $max * 100, 1) ?>%"></div>
                        <span class="bar-val"><?= number_format((float)$s['kg'], 1) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card card-motivacion" style="background-image: linear-gradient(90deg, #013856 0%, #013856 44%, rgba(1, 56, 86, 0.25) 68%, rgba(1, 56, 86, 0) 85%), url('<?= BASE_URL ?>/public/img/iconos/img-target.png');">
            <img class="mot-leaf" src="<?= BASE_URL ?>/public/img/iconos/35_icono_banner_doble_hoja.png" alt="" aria-hidden="true">
            <div class="mot-content">
                <h3>Pequeñas acciones,<br>grandes cambios</h3>
                <a class="btn btn-lima" href="<?= BASE_URL ?>/panel?tab=qr">Ver códigos QR →</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'recolecciones'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header">
            <h3><i class="ph ph-clipboard-text"></i> Historial global de recolecciones</h3>
            <span class="muted"><?= $pag['total'] ?> registros</span>
        </div>
        <form class="filters" method="get" action="<?= BASE_URL ?>/panel">
            <input type="hidden" name="tab" value="recolecciones">
            <div class="filters-grid">
                <label>Desde <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>"></label>
                <label>Hasta <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>"></label>
                <label>Zona
                    <select name="id_zona">
                        <option value="">Todas</option>
                        <?php foreach ($zonas as $z): ?><option value="<?= $z['id_zona'] ?>" <?= (string)$filtros['id_zona'] === (string)$z['id_zona'] ? 'selected' : '' ?>><?= htmlspecialchars($z['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Material
                    <select name="id_material">
                        <option value="">Todos</option>
                        <?php foreach ($materiales as $m): ?><option value="<?= $m['id_material'] ?>" <?= (string)$filtros['id_material'] === (string)$m['id_material'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nombre']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Responsable
                    <select name="id_usuario">
                        <option value="">Todos</option>
                        <?php foreach ($usuarios as $u): ?><option value="<?= $u['id_usuario'] ?>" <?= (string)$filtros['id_usuario'] === (string)$u['id_usuario'] ? 'selected' : '' ?>><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Estado
                    <select name="estado">
                        <option value="">Todos</option>
                        <?php foreach ($estLabels as $v => $l): ?><option value="<?= $v ?>" <?= $filtros['estado'] === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" class="btn btn-secondary"><i class="ph ph-magnifying-glass"></i> Buscar</button>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/panel?tab=recolecciones"><i class="ph ph-eraser"></i> Limpiar</a>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Fecha</th><th>Hora</th><th>Material</th><th>Categoría</th><th>Zona</th><th>Cantidad</th><th>Responsable</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php if (!$registros): ?><tr><td colspan="10" class="muted center">Sin resultados.</td></tr><?php endif; ?>
                <?php foreach ($registros as $r): ?>
                    <tr>
                        <td><?= $r['id_recoleccion'] ?></td>
                        <td><?= htmlspecialchars($r['fecha']) ?></td>
                        <td><?= htmlspecialchars($fmtHora($r['hora'])) ?></td>
                        <td><?= htmlspecialchars($r['material_nombre']) ?></td>
                        <td><?= $catLabels[$r['material_categoria']] ?? $r['material_categoria'] ?></td>
                        <td><?= htmlspecialchars($r['zona_nombre']) ?></td>
                        <td><?= number_format((float)$r['cantidad'], 2) ?> <?= $r['unidad'] ?></td>
                        <td><?= htmlspecialchars($r['usuario_nombre'] . ' ' . $r['usuario_apellido']) ?></td>
                        <td><span class="badge <?= $badges[$r['estado']] ?? '' ?>"><?= $estLabels[$r['estado']] ?? $r['estado'] ?></span></td>
                        <td class="actions">
                            <a class="btn btn-ghost btn-sm" href="<?= $qs(['ver' => $r['id_recoleccion']]) ?>#modal-ver"><i class="ph ph-eye"></i> Ver</a>
                            <?php if ($r['estado'] !== 'anulado'): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= $qs(['corregir' => $r['id_recoleccion']]) ?>#modal-corregir"><i class="ph ph-pencil-simple"></i> Corregir</a>
                                <a class="btn btn-danger btn-sm" href="<?= $qs(['anular' => $r['id_recoleccion']]) ?>#modal-anular"><i class="ph ph-trash"></i> Anular</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pager">
            <?php if ($pag['pagina'] > 1): ?><a class="btn btn-ghost btn-sm" href="<?= $qs(array_merge($filtros, ['pagina' => $pag['pagina'] - 1])) ?>"><i class="ph ph-caret-left"></i> Anterior</a><?php endif; ?>
            <span class="muted">Página <?= $pag['pagina'] ?> de <?= $pag['paginas'] ?></span>
            <?php if ($pag['pagina'] < $pag['paginas']): ?><a class="btn btn-ghost btn-sm" href="<?= $qs(array_merge($filtros, ['pagina' => $pag['pagina'] + 1])) ?>">Siguiente <i class="ph ph-caret-right"></i></a><?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'reportes'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header"><h3><i class="ph ph-file-text"></i> Reportes consolidados</h3></div>
        <p class="muted">Reportes de recolecciones activas del periodo, exportables en CSV o PDF.</p>
        <div class="report-grid">
            <div class="report-box">
                <h4><i class="ph ph-calendar-blank"></i> Reporte semanal</h4>
                <p class="muted">Semana en curso (lunes a hoy)</p>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/reportes/semanal?formato=csv"><i class="ph ph-file-csv"></i> Descargar CSV</a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/reportes/semanal?formato=pdf"><i class="ph ph-file-text"></i> Descargar PDF</a>
            </div>
            <div class="report-box">
                <h4><i class="ph ph-calendar-blank"></i> Reporte mensual</h4>
                <p class="muted">Mes en curso</p>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/reportes/mensual?formato=csv"><i class="ph ph-file-csv"></i> Descargar CSV</a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/reportes/mensual?formato=pdf"><i class="ph ph-file-text"></i> Descargar PDF</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'usuarios'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header">
            <h3><i class="ph ph-users"></i> Cuentas de usuario</h3>
            <?php if ($esAdmin): ?><a class="btn btn-primary btn-sm" href="#modal-nuevo-usuario"><i class="ph ph-plus"></i> Nuevo usuario</a><?php endif; ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Nombre</th><th>Correo</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= $u['id_usuario'] ?></td>
                        <td><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></td>
                        <td><?= htmlspecialchars($u['correo']) ?></td>
                        <td><?= htmlspecialchars($u['username']) ?></td>
                        <td><?= htmlspecialchars($u['rol']) ?></td>
                        <td><?= $u['estado'] === 'activo' ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></td>
                        <td class="actions">
                            <?php if ($esAdmin): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= $qs(['editar' => $u['id_usuario']]) ?>#modal-editar-usuario"><i class="ph ph-pencil-simple"></i> Editar</a>
                                <a class="btn btn-ghost btn-sm" href="<?= $qs() ?>#modal-toggle-usuario-<?= $u['id_usuario'] ?>"><?= $u['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'materiales'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header">
            <h3><i class="ph ph-package"></i> Catálogo de tipos de material</h3>
            <?php if ($esAdmin): ?><a class="btn btn-primary btn-sm" href="#modal-nuevo-material"><i class="ph ph-plus"></i> Nuevo material</a><?php endif; ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Nombre</th><th>Categoría</th><th>Unidad</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($materiales as $m): ?>
                    <tr>
                        <td><?= $m['id_material'] ?></td>
                        <td><?= htmlspecialchars($m['nombre']) ?></td>
                        <td><?= $catLabels[$m['categoria']] ?? $m['categoria'] ?></td>
                        <td><?= $m['unidad'] === 'kg' ? 'kg' : 'litros' ?></td>
                        <td><?= (int)$m['activo'] === 1 ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></td>
                        <td class="actions">
                            <?php if ($esAdmin): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= $qs(['editar' => $m['id_material']]) ?>#modal-editar-material"><i class="ph ph-pencil-simple"></i> Editar</a>
                                <a class="btn btn-ghost btn-sm" href="<?= $qs() ?>#modal-toggle-material-<?= $m['id_material'] ?>"><?= (int)$m['activo'] === 1 ? 'Desactivar' : 'Activar' ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'zonas'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header">
            <h3><i class="ph ph-buildings"></i> Catálogo de zonas del campus</h3>
            <?php if ($esAdmin): ?><a class="btn btn-primary btn-sm" href="#modal-nueva-zona"><i class="ph ph-plus"></i> Nueva zona</a><?php endif; ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Nombre</th><th>Dependencia</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($zonas as $z): ?>
                    <tr>
                        <td><?= $z['id_zona'] ?></td>
                        <td><?= htmlspecialchars($z['nombre']) ?></td>
                        <td><?= htmlspecialchars($z['dependencia'] ?? '') ?></td>
                        <td><?= (int)$z['activo'] === 1 ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></td>
                        <td class="actions">
                            <?php if ($esAdmin): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= $qs(['editar' => $z['id_zona']]) ?>#modal-editar-zona"><i class="ph ph-pencil-simple"></i> Editar</a>
                                <a class="btn btn-ghost btn-sm" href="<?= $qs() ?>#modal-toggle-zona-<?= $z['id_zona'] ?>"><?= (int)$z['activo'] === 1 ? 'Desactivar' : 'Activar' ?></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'qr'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header">
            <h3><i class="ph ph-qr-code"></i> Códigos QR por zona del campus</h3>
        </div>
        <p class="muted">Cada código apunta al formulario de <strong>Registrar recolección</strong> con la zona ya seleccionada. Al escanearlo con el celular: si el operario <strong>no ha iniciado sesión</strong> lo llevará al login conservando la zona y, tras entrar, al formulario; si ya tiene sesión irá directo al formulario con la zona preseleccionada. Descargue el PNG de alta calidad (con el nombre de la zona) o imprima la etiqueta lista para pegarse en el punto de acopio.</p>
        <?php if (!$zonas_qr): ?>
            <p class="muted center">No hay zonas activas en el catálogo. Cree o active zonas desde la pestaña <a href="<?= BASE_URL ?>/panel?tab=zonas">Zonas</a>.</p>
        <?php endif; ?>
        <div class="qr-grid">
            <?php foreach ($zonas_qr as $z): $urlQr = $base_abs . '/operativo?id_zona=' . (int) $z['id_zona']; ?>
                <div class="card qr-card" data-id="<?= (int) $z['id_zona'] ?>"
                     data-url="<?= htmlspecialchars($urlQr) ?>"
                     data-nombre="<?= htmlspecialchars($z['nombre']) ?>"
                     data-dependencia="<?= htmlspecialchars($z['dependencia'] ?? '') ?>">
                    <div class="qr-canvas-wrap"><canvas class="qr-canvas" width="220" height="220"></canvas></div>
                    <h4 class="qr-nombre"><?= htmlspecialchars($z['nombre']) ?></h4>
                    <p class="muted small"><?= htmlspecialchars($z['dependencia'] ?? '') ?> · Zona #<?= (int) $z['id_zona'] ?></p>
                    <div class="qr-actions no-print">
                        <button type="button" class="btn btn-primary btn-sm btn-descargar-qr"><i class="ph ph-download-simple"></i> PNG</button>
                        <button type="button" class="btn btn-secondary btn-sm btn-imprimir-qr"><i class="ph ph-printer"></i> Imprimir</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<script src="<?= BASE_URL ?>/public/vendor/qrcode/qrcode.min.js?v=<?= filemtime(BASE_PATH . '/public/vendor/qrcode/qrcode.min.js') ?>"></script>
<script src="<?= BASE_URL ?>/public/js/qr.js?v=<?= is_file(BASE_PATH . '/public/js/qr.js') ? filemtime(BASE_PATH . '/public/js/qr.js') : time() ?>"></script>
<?php endif; ?>

<?php if ($tab === 'auditoria'): ?>
<section class="tab-panel active">
    <div class="card">
        <div class="card-header"><h3><i class="ph ph-shield-check"></i> Bitácora de auditoría</h3></div>
        <form class="filters" method="get" action="<?= BASE_URL ?>/panel">
            <input type="hidden" name="tab" value="auditoria">
            <div class="filters-grid">
                <label>Acción
                    <select name="accion">
                        <option value="">Todas</option>
                        <?php foreach ($aud_acciones as $a): ?><option value="<?= htmlspecialchars($a) ?>" <?= $f_aud['accion'] === $a ? 'selected' : '' ?>><?= htmlspecialchars($a) ?></option><?php endforeach; ?>
                    </select>
                </label>
                <label>Desde <input type="date" name="fecha_desde" value="<?= htmlspecialchars($f_aud['fecha_desde']) ?>"></label>
                <label>Hasta <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($f_aud['fecha_hasta']) ?>"></label>
            </div>
            <button type="submit" class="btn btn-secondary"><i class="ph ph-magnifying-glass"></i> Buscar</button>
        </form>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>ID</th><th>Fecha/hora</th><th>Usuario</th><th>Acción</th><th>Tabla</th><th>Reg.</th><th>Detalle</th></tr></thead>
                <tbody>
                <?php if (!$aud): ?><tr><td colspan="7" class="muted center">Sin registros.</td></tr><?php endif; ?>
                <?php foreach ($aud as $a): ?>
                    <tr>
                        <td><?= $a['id_auditoria'] ?></td>
                        <td><?= htmlspecialchars($a['fecha_hora']) ?></td>
                        <td><?= $a['usuario_nombre'] ? htmlspecialchars($a['usuario_nombre'] . ' ' . $a['usuario_apellido']) : '<span class="muted">—</span>' ?></td>
                        <td><span class="badge"><?= htmlspecialchars($a['accion']) ?></span></td>
                        <td><?= htmlspecialchars($a['tabla_afectada'] ?? '') ?></td>
                        <td><?= $a['registro_id'] ?? '' ?></td>
                        <td class="detalle"><?= htmlspecialchars($a['detalle'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pager">
            <?php if ($aud_pag > 1): ?><a class="btn btn-ghost btn-sm" href="<?= $qs(array_merge($f_aud, ['pagina' => $aud_pag - 1])) ?>"><i class="ph ph-caret-left"></i> Anterior</a><?php endif; ?>
            <span class="muted">Página <?= $aud_pag ?></span>
            <?php if (count($aud) >= 50): ?><a class="btn btn-ghost btn-sm" href="<?= $qs(array_merge($f_aud, ['pagina' => $aud_pag + 1])) ?>">Siguiente <i class="ph ph-caret-right"></i></a><?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($tab === 'recolecciones' && !empty($ver_rec)): $r = $ver_rec; ?>
<div class="modal-overlay open" id="modal-ver">
    <div class="modal">
        <div class="modal-header"><h3>Recolección #<?= $r['id_recoleccion'] ?></h3></div>
        <div class="modal-body">
            <dl class="detail">
                <dt>Material</dt><dd><?= htmlspecialchars($r['material_nombre']) ?> (<?= $catLabels[$r['material_categoria']] ?? $r['material_categoria'] ?>)</dd>
                <dt>Cantidad</dt><dd><?= number_format((float)$r['cantidad'], 2) ?> <?= $r['unidad'] ?></dd>
                <dt>Zona</dt><dd><?= htmlspecialchars($r['zona_nombre'] . ($r['zona_dependencia'] ? ' — ' . $r['zona_dependencia'] : '')) ?></dd>
                <dt>Responsable</dt><dd><?= htmlspecialchars($r['usuario_nombre'] . ' ' . $r['usuario_apellido']) ?></dd>
                <dt>Fecha / hora</dt><dd><?= htmlspecialchars($r['fecha'] . ' ' . $fmtHora($r['hora'])) ?></dd>
                <dt>Estado</dt><dd><span class="badge <?= $badges[$r['estado']] ?? '' ?>"><?= $estLabels[$r['estado']] ?? $r['estado'] ?></span></dd>
                <?php if (!empty($r['observaciones'])): ?><dt>Observaciones</dt><dd><?= htmlspecialchars($r['observaciones']) ?></dd><?php endif; ?>
                <?php if (!empty($r['foto'])): ?>
                    <dt>Foto de evidencia</dt>
                    <dd>
                        <a class="foto-evidencia-marco" href="<?= BASE_URL . '/' . htmlspecialchars($r['foto']) ?>" target="_blank" rel="noopener" title="Abrir foto en tamaño completo">
                            <img class="foto-rec" src="<?= BASE_URL . '/' . htmlspecialchars($r['foto']) ?>" alt="Foto de la recolección #<?= $r['id_recoleccion'] ?>" loading="lazy">
                            <span class="foto-evidencia-badge"><i class="ph ph-magnifying-glass-plus"></i> Ver completa</span>
                        </a>
                    </dd>
                <?php endif; ?>
                <?php if (!empty($r['motivo_cambio'])): ?><dt>Motivo de cambio</dt><dd><?= htmlspecialchars($r['motivo_cambio']) ?></dd><?php endif; ?>
                <?php if (!empty($r['modificado_por'])): ?><dt>Modificado por</dt><dd><?= htmlspecialchars(trim($r['modificado_por_nombre'] . ' ' . $r['modificado_por_apellido']) . ' el ' . $r['fecha_modificacion']) ?></dd><?php endif; ?>
            </dl>
        </div>
        <div class="modal-footer"><a class="btn btn-ghost" href="<?= $qs() ?>">Cerrar</a></div>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'recolecciones' && !empty($corregir_rec)): $r = $corregir_rec; ?>
<div class="modal-overlay open" id="modal-corregir">
    <div class="modal">
        <div class="modal-header"><h3>Corregir recolección #<?= $r['id_recoleccion'] ?></h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/recolecciones/<?= $r['id_recoleccion'] ?>/corregir">
            <div class="modal-body">
                <label>Material</label>
                <select name="id_material">
                    <?php foreach ($materiales as $m): ?><option value="<?= $m['id_material'] ?>" <?= (int)$m['id_material'] === (int)$r['id_material'] ? 'selected' : '' ?>><?= htmlspecialchars($m['nombre']) ?></option><?php endforeach; ?>
                </select>
                <label>Zona</label>
                <select name="id_zona">
                    <?php foreach ($zonas as $z): ?><option value="<?= $z['id_zona'] ?>" <?= (int)$z['id_zona'] === (int)$r['id_zona'] ? 'selected' : '' ?>><?= htmlspecialchars($z['nombre']) ?></option><?php endforeach; ?>
                </select>
                <label>Cantidad (<?= $r['unidad'] ?>) *</label>
                <input type="number" name="cantidad" min="0.01" step="0.01" value="<?= htmlspecialchars($r['cantidad']) ?>" required>
                <input type="hidden" name="unidad" value="<?= $r['unidad'] ?>">
                <label>Observaciones</label>
                <textarea name="observaciones" rows="2"><?= htmlspecialchars($r['observaciones'] ?? '') ?></textarea>
                <label>Motivo de la corrección *</label>
                <input type="text" name="motivo" required placeholder="Ej: error de digitación en la cantidad">
                <p class="muted small">El registro quedará marcado como <em>corregido</em>; no se elimina.</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar corrección</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'recolecciones' && !empty($anular_rec)): $r = $anular_rec; ?>
<div class="modal-overlay open" id="modal-anular">
    <div class="modal">
        <div class="modal-header"><h3>Anular recolección #<?= $r['id_recoleccion'] ?></h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/recolecciones/<?= $r['id_recoleccion'] ?>/anular">
            <div class="modal-body">
                <p>El registro quedará marcado como <strong>anulado</strong> (borrado lógico). No se eliminará físicamente.</p>
                <label>Motivo de la anulación *</label>
                <input type="text" name="motivo" required placeholder="Ej: registro duplicado">
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-danger">Anular registro</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'usuarios' && $esAdmin): ?>
<div class="modal-overlay" id="modal-nuevo-usuario">
    <div class="modal">
        <div class="modal-header"><h3>Nuevo usuario</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/usuarios">
            <div class="modal-body"><?php $camposUsuario = null; require BASE_PATH . '/vistas/partials/form_usuario.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear usuario</button>
            </div>
        </form>
    </div>
</div>
<?php if (!empty($editar_usuario)): ?>
<div class="modal-overlay open" id="modal-editar-usuario">
    <div class="modal">
        <div class="modal-header"><h3>Editar usuario #<?= $editar_usuario['id_usuario'] ?></h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/usuarios/<?= $editar_usuario['id_usuario'] ?>/editar">
            <div class="modal-body"><?php $camposUsuario = $editar_usuario; require BASE_PATH . '/vistas/partials/form_usuario.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php foreach ($usuarios as $u): ?>
<div class="modal-overlay" id="modal-toggle-usuario-<?= $u['id_usuario'] ?>">
    <div class="modal">
        <div class="modal-header"><h3><?= $u['estado'] === 'activo' ? 'Desactivar' : 'Activar' ?> cuenta</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/usuarios/<?= $u['id_usuario'] ?>/toggle">
            <div class="modal-body">
                <dl class="detail">
                    <dt>ID</dt><dd>#<?= $u['id_usuario'] ?></dd>
                    <dt>Nombre</dt><dd><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></dd>
                    <dt>Correo</dt><dd><?= htmlspecialchars($u['correo']) ?></dd>
                    <dt>Usuario</dt><dd><?= htmlspecialchars($u['username']) ?></dd>
                    <dt>Rol</dt><dd><?= htmlspecialchars($u['rol']) ?></dd>
                    <dt>Estado actual</dt><dd><?= $u['estado'] === 'activo' ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></dd>
                </dl>
                <p>¿Desea <?= $u['estado'] === 'activo' ? 'desactivar' : 'activar' ?> esta cuenta de usuario?</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Aceptar</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($tab === 'materiales' && $esAdmin): ?>
<div class="modal-overlay" id="modal-nuevo-material">
    <div class="modal">
        <div class="modal-header"><h3>Nuevo material</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/materiales">
            <div class="modal-body"><?php $camposMaterial = null; require BASE_PATH . '/vistas/partials/form_material.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear</button>
            </div>
        </form>
    </div>
</div>
<?php if (!empty($editar_material)): ?>
<div class="modal-overlay open" id="modal-editar-material">
    <div class="modal">
        <div class="modal-header"><h3>Editar material #<?= $editar_material['id_material'] ?></h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/materiales/<?= $editar_material['id_material'] ?>/editar">
            <input type="hidden" name="activo" value="<?= (int)$editar_material['activo'] ?>">
            <div class="modal-body"><?php $camposMaterial = $editar_material; require BASE_PATH . '/vistas/partials/form_material.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php foreach ($materiales as $m): ?>
<div class="modal-overlay" id="modal-toggle-material-<?= $m['id_material'] ?>">
    <div class="modal">
        <div class="modal-header"><h3><?= (int)$m['activo'] === 1 ? 'Desactivar' : 'Activar' ?> material</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/materiales/<?= $m['id_material'] ?>/toggle">
            <div class="modal-body">
                <dl class="detail">
                    <dt>ID</dt><dd>#<?= $m['id_material'] ?></dd>
                    <dt>Nombre</dt><dd><?= htmlspecialchars($m['nombre']) ?></dd>
                    <dt>Categoría</dt><dd><?= $catLabels[$m['categoria']] ?? $m['categoria'] ?></dd>
                    <dt>Unidad</dt><dd><?= $m['unidad'] === 'kg' ? 'kg' : 'litros' ?></dd>
                    <dt>Estado actual</dt><dd><?= (int)$m['activo'] === 1 ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></dd>
                </dl>
                <p>¿Desea <?= (int)$m['activo'] === 1 ? 'desactivar' : 'activar' ?> este material?</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Aceptar</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>

<?php if ($tab === 'zonas' && $esAdmin): ?>
<div class="modal-overlay" id="modal-nueva-zona">
    <div class="modal">
        <div class="modal-header"><h3>Nueva zona</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/zonas">
            <div class="modal-body"><?php $camposZona = null; require BASE_PATH . '/vistas/partials/form_zona.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear</button>
            </div>
        </form>
    </div>
</div>
<?php if (!empty($editar_zona)): ?>
<div class="modal-overlay open" id="modal-editar-zona">
    <div class="modal">
        <div class="modal-header"><h3>Editar zona #<?= $editar_zona['id_zona'] ?></h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/zonas/<?= $editar_zona['id_zona'] ?>/editar">
            <input type="hidden" name="activo" value="<?= (int)$editar_zona['activo'] ?>">
            <div class="modal-body"><?php $camposZona = $editar_zona; require BASE_PATH . '/vistas/partials/form_zona.php'; ?></div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php foreach ($zonas as $z): ?>
<div class="modal-overlay" id="modal-toggle-zona-<?= $z['id_zona'] ?>">
    <div class="modal">
        <div class="modal-header"><h3><?= (int)$z['activo'] === 1 ? 'Desactivar' : 'Activar' ?> zona</h3></div>
        <form method="post" action="<?= BASE_URL ?>/panel/zonas/<?= $z['id_zona'] ?>/toggle">
            <div class="modal-body">
                <dl class="detail">
                    <dt>ID</dt><dd>#<?= $z['id_zona'] ?></dd>
                    <dt>Nombre</dt><dd><?= htmlspecialchars($z['nombre']) ?></dd>
                    <dt>Dependencia</dt><dd><?= htmlspecialchars($z['dependencia'] ?? '') ?></dd>
                    <dt>Estado actual</dt><dd><?= (int)$z['activo'] === 1 ? '<span class="badge badge-ok">activo</span>' : '<span class="badge badge-danger">inactivo</span>' ?></dd>
                </dl>
                <p>¿Desea <?= (int)$z['activo'] === 1 ? 'desactivar' : 'activar' ?> esta zona?</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= $qs() ?>">Cancelar</a>
                <button type="submit" class="btn btn-primary">Aceptar</button>
            </div>
        </form>
    </div>
</div>
<?php endforeach; ?>
<?php endif; ?>






