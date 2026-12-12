<?php
$loginUsername = (string) Session::get('login_username', '');
Session::remove('login_username');
$redirect = isset($redirect) && is_string($redirect) ? $redirect : '';
?>
<div class="card">

  <img class="hoja-superior" src="<?= BASE_URL ?>/public/img/login/hoja-superior.png" alt="" aria-hidden="true">
  <img class="marca" src="<?= BASE_URL ?>/public/img/login/marca.png" alt="EcoLoop · Conectando acciones, cuidando el planeta">

  <div class="divisor"></div>

  <h2 class="titulo">
    <img src="<?= BASE_URL ?>/public/img/login/hoja-titulo.png" alt="" aria-hidden="true">
    Iniciar Sesión
  </h2>

  <form id="loginForm" method="post" action="<?= BASE_URL ?>/login" novalidate>
    <?php if ($redirect !== ''): ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
    <?php endif; ?>

    <div class="campo usuario">
      <svg class="icono" viewBox="0 0 32 38" aria-hidden="true">
        <circle cx="16" cy="9" r="8"/>
        <path d="M1 38v-6c0-5 4-9 9-9h12c5 0 9 4 9 9v6z"/>
      </svg>
      <input type="text" id="usuario" name="username" value="<?= htmlspecialchars($loginUsername) ?>" placeholder="Usuario o correo electrónico"
             autocomplete="username" aria-label="Usuario o correo electrónico" required>
    </div>

    <div class="campo clave">
      <svg class="icono" viewBox="0 0 32 38" aria-hidden="true">
        <path fill-rule="evenodd" d="M16 0c-5.500 0-9.500 4-9.500 9.500V14h-2C2.600 14 1 15.600 1 17.500v17C1 36.400 2.600 38 4.500 38h23c1.900 0 3.500-1.600 3.500-3.500v-17c0-1.900-1.600-3.500-3.500-3.500h-2V9.500C25.500 4 21.500 0 16 0zm-5.500 14V9.500C10.500 6.500 12.800 4 16 4s5.500 2.500 5.500 5.500V14zM16 21a3 3 0 0 0-1.800 5.400V31h3.600v-4.600A3 3 0 0 0 16 21z"/>
      </svg>
      <input type="password" id="clave" name="password" placeholder="Contraseña"
             autocomplete="current-password" aria-label="Contraseña" required>
      <button type="button" class="ojo" id="verClave" aria-label="Mostrar contraseña" aria-pressed="false">
        <svg id="iconoOculto" viewBox="0 0 32 32" aria-hidden="true">
          <path d="M3 3l26 26"/>
          <path d="M14.200 8.100Q15 8 16 8c8 0 13 8 13 8a21 21 0 0 1-4.300 5M8.600 10.300C5 12.700 3 16 3 16s5 8 13 8c1.800 0 3.400-.4 4.800-1"/>
          <path d="M13.200 13.300a4 4 0 0 0 5.500 5.500"/>
        </svg>
        <svg id="iconoVisible" viewBox="0 0 32 32" aria-hidden="true" style="display:none">
          <path d="M3 16s5-8 13-8 13 8 13 8-5 8-13 8S3 16 3 16z"/>
          <circle cx="16" cy="16" r="4"/>
        </svg>
      </button>
    </div>

    <p class="error" id="error" role="alert"></p>

    
    <a href="#modal-olvido" class="olvido">¿Olvidaste tu contraseña?</a>

    <button type="submit" class="btn" id="btnIngresar">
      <svg viewBox="0 0 32 32" aria-hidden="true">
        <path d="M18 5h7a3 3 0 0 1 3 3v16a3 3 0 0 1-3 3h-7"/>
        <path d="M4 16h15M13 9.500L19.500 16 13 22.500"/>
      </svg>
      Ingresar
    </button>
  </form>

  <img class="pie" src="<?= BASE_URL ?>/public/img/login/pie.png" alt="" aria-hidden="true">
  <img class="udi" src="<?= BASE_URL ?>/public/img/login/udi-logo.png" alt="UDI · Universidad de Investigación y Desarrollo">

</div>
<!-- Modal FUERA de la tarjeta: ocupa toda la pantalla (position: fixed) -->
<div class="modal-overlay" id="modal-olvido">
    <div class="modal">
        <div class="modal-header"><h3><i class="ph ph-key"></i> Recuperar usuario o contraseña</h3></div>
        <div class="modal-body">
            <p>Por seguridad, las credenciales de acceso <strong>no se recuperan desde esta pantalla</strong>.</p>
            <p>Comuníquese con el <strong>administrador del sistema</strong> (Área de Bienestar Universitario), quien le restablecerá su usuario o contraseña de acceso a EcoLoop.</p>
            <p class="muted small">Si escaneó un código QR de una zona, al iniciar sesión será enviado automáticamente al formulario de registro de recolección.</p>
        </div>
        <div class="modal-footer">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/login"><i class="ph ph-check"></i> Entendido</a>
        </div>
    </div>
</div>
