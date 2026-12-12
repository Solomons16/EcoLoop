<?php
/**
 * Mensaje temporal (flash) mostrado como ventana modal de confirmación
 * (p. ej. la bienvenida al iniciar sesión).
 * Dura 2 segundos y se cierra sola (JS en public/js/app.js con
 * data-autoclose="2000"; si no hay JS, la animación CSS también la oculta).
 */
$f = Session::sacarMensaje();
?>
<?php if ($f !== null): ?>
<div class="modal-overlay open modal-confirm" id="modal-confirm" data-autoclose="2000">
    <div class="modal modal-confirm-box confirm-<?= $f['tipo'] === 'error' ? 'error' : 'ok' ?>">
        <div class="modal-body confirm-body">
            <div class="confirm-icon"><?= $f['tipo'] === 'error' ? '<i class="ph-fill ph-x-circle"></i>' : '<i class="ph-fill ph-check-circle"></i>' ?></div>
            <p class="confirm-msg"><?= htmlspecialchars($f['msg']) ?></p>
        </div>
    </div>
</div>
<?php endif; ?>

