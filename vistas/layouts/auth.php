<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= APP_SUBTITLE ?>">
    <meta name="theme-color" content="#063B68">
    <title><?= APP_NAME ?> - Iniciar sesión</title>
    <link rel="icon" type="image/png" sizes="any" href="<?= BASE_URL ?>/public/img/login/hoja-titulo.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/public/img/login/hoja-titulo.png">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/fonts/fonts.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/phosphor/regular/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/vendor/phosphor/fill/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/styles.css?v=<?= filemtime(BASE_PATH . '/public/css/styles.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/public/css/login.css?v=<?= is_file(BASE_PATH . '/public/css/login.css') ? filemtime(BASE_PATH . '/public/css/login.css') : time() ?>">
</head>
<body class="auth-body">
    <!-- Fondo de pantalla completa SIN oscurecer: img-fondo2 (escritorio) / fondo-celular (móvil) -->
    <div class="auth-fondo" aria-hidden="true">
        <picture>
            <source media="(max-width: 820px)" srcset="<?= BASE_URL ?>/public/img/fondo-celular.png">
            <img class="auth-fondo-img" src="<?= BASE_URL ?>/public/img/img-fondo2.png" alt="">
        </picture>
    </div>

    <div class="auth-layout">
        <main class="auth-main">
            <!-- Panel de login (diseño ecoloop-login): a la derecha en escritorio, centrado en móvil -->
            <section class="auth-panel">
                <?php require BASE_PATH . '/vistas/partials/flash.php'; ?>
                <?= $content ?>
            </section>
        </main>
    </div>

    <script src="<?= BASE_URL ?>/public/js/app.js?v=<?= is_file(BASE_PATH . '/public/js/app.js') ? filemtime(BASE_PATH . '/public/js/app.js') : time() ?>"></script>
</body>
</html>
