<?php
/**
 * Layout principal (vistas/layouts/main.php).
 * Barra lateral izquierda (expandible/contraíble en escritorio,
 * desplegable en móvil) + área de contenido a la derecha.
 */
$u = $user ?? Autenticacion::usuario();
$ruta = (new Request())->path();
$tabActual = $tab ?? null;

$rolesTxt = [ROL_ADMIN => 'Administrador', ROL_COORDINADOR => 'Coordinador de Bienestar', ROL_OPERATIVO => 'Personal Operativo'];
$rolTxt = $u ? ($rolesTxt[(int) $u['id_rol']] ?? '') : '';

// Menú lateral según el rol del usuario
if ($u && (int) $u['id_rol'] === ROL_OPERATIVO) {
    $menu = [
        ['/operativo', 'Centro de acopio', '<i class="ph-fill ph-recycle"></i>', 'operativo'],
    ];
} else {
    $menu = [
        ['/panel?tab=resumen',       'Resumen',       '<i class="ph-fill ph-house"></i>',        'resumen'],
        ['/panel?tab=recolecciones', 'Recolecciones', '<i class="ph-fill ph-file-text"></i>',    'recolecciones'],
        ['/panel?tab=reportes',      'Reportes',      '<i class="ph-fill ph-chart-bar"></i>',    'reportes'],
        ['/panel?tab=usuarios',      'Usuarios',      '<i class="ph-fill ph-users"></i>',        'usuarios'],
        ['/panel?tab=materiales',    'Materiales',    '<i class="ph-fill ph-truck"></i>',        'materiales'],
        ['/panel?tab=zonas',         'Zonas',         '<i class="ph-fill ph-map-pin"></i>',      'zonas'],
        ['/panel?tab=qr',            'Códigos QR',    '<i class="ph-fill ph-qr-code"></i>',      'qr'],
        ['/panel?tab=auditoria',     'Bitácora',      '<i class="ph-fill ph-shield-check"></i>', 'auditoria'],
    ];
}
$menuActivo = function (string $clave) use ($ruta, $tabActual): bool {
    if ($clave === 'operativo') { return $ruta === '/operativo'; }
    return $ruta === '/panel' && ($tabActual ?? 'resumen') === $clave;
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= APP_SUBTITLE ?>">
    <meta name="theme-color" content="#0a3d24">
    <title><?= APP_NAME ?> - <?= $title ?? 'EcoLoop' ?></title>
    <link rel="icon" type="image/png" sizes="any" href="<?= BASE_URL ?>/public/img/login/hoja-titulo.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/public/img/login/hoja-titulo.png">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/fonts/fonts.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/phosphor/regular/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/phosphor/fill/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/styles.css?v=<?= filemtime(BASE_PATH . '/public/css/styles.css') ?>">
</head>
<body class="app">
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <!-- Barra lateral izquierda -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <img class="brand-udi-full" src="<?= BASE_URL ?>/public/img/iconos/01_logo_udi_completo.png" alt="UDI · Universidad de Investigación y Desarrollo">
            <div class="brand-divider"></div>
            <img class="brand-ecoloop-full" src="<?= BASE_URL ?>/public/img/iconos/ecoloopc.png" alt="EcoLoop · Conectando acciones, cuidando el planeta">
            <img class="brand-udi-mini" src="<?= BASE_URL ?>/public/img/iconos/02_logo_udi_siglas.png" alt="UDI">
        </div>

        <nav class="nav">
            <?php foreach ($menu as [$href,$label, $icono,$clave]): ?>
                <a class="nav-item <?= $menuActivo($clave) ? 'active' : '' ?>" href="<?= BASE_URL . $href ?>">
                    <span class="nav-icon"><?= $icono ?></span>
                    <span class="nav-label"><?= $label ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-divider"></div>

        <?php if ($u): ?>
            <a class="nav-item btn-salir" href="<?= BASE_URL ?>/logout">
                <span class="nav-icon"><i class="ph ph-sign-out"></i></span>
                <span class="nav-label">Cerrar Sesión</span>
            </a>
        <?php endif; ?>

        <div class="sidebar-planet">
            <img src="<?= BASE_URL ?>/public/img/iconos/34_ilustracion_planeta_tierra_hojas.png" alt="" aria-hidden="true">
        </div>
    </aside>

    <!-- Área principal -->
    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn" id="btn-menu" aria-label="Abrir menú"><img class="hdr-ico" src="<?= BASE_URL ?>/public/img/iconos/13_icono_header_menu.png" alt=""></button>
            <button type="button" class="icon-btn desktop-only" id="btn-collapse" aria-label="Contraer/expandir menú" title="Contraer / expandir menú"><img class="hdr-ico" src="<?= BASE_URL ?>/public/img/iconos/13_icono_header_menu.png" alt=""></button>
            <h1 class="page-title"><?= htmlspecialchars($title ?? APP_NAME) ?></h1>
            <div class="topbar-right">
                <?php if ($u): ?>
                    <span class="topbar-user">
                        <i class="ph-fill ph-user-circle" style="font-size: 2rem; color: #05365D;"></i>
                        <span class="topbar-user-text">
                            <strong><?= htmlspecialchars($u['nombre'] . ' ' . $u['apellido']) ?></strong>
                            <small><?= htmlspecialchars($rolTxt) ?></small>
                        </span>
                    </span>
                <?php endif; ?>
            </div>
        </header>

        <main class="container">
            <?php require BASE_PATH . '/vistas/partials/flash.php'; ?>
            <?= $content ?>
        </main>
    </div>

    <script src="<?= BASE_URL ?>/public/js/app.js?v=<?= is_file(BASE_PATH . '/public/js/app.js') ? filemtime(BASE_PATH . '/public/js/app.js') : time() ?>"></script>
</body>
</html>

