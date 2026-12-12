<?php
/** Formulario parcial de usuario. $camposUsuario = null (nuevo) o array (edición). $roles disponible desde el controlador. */
$u = $camposUsuario ?? [];
$esNuevo = $u === null || $u === [];
?>
<div class="grid-2-form">
    <div><label>Nombre *</label><input name="nombre" required value="<?= htmlspecialchars($u['nombre'] ?? '') ?>"></div>
    <div><label>Apellido *</label><input name="apellido" required value="<?= htmlspecialchars($u['apellido'] ?? '') ?>"></div>
    <div><label>Correo *</label><input type="email" name="correo" required value="<?= htmlspecialchars($u['correo'] ?? '') ?>"></div>
    <div><label>Usuario *</label><input name="username" required value="<?= htmlspecialchars($u['username'] ?? '') ?>"></div>
    <div><label>Contraseña <?= $esNuevo ? '*' : '<small class="muted">(vacía = sin cambio)</small>' ?></label>
        <input type="password" name="password" <?= $esNuevo ? 'required minlength="6"' : '' ?> placeholder="mínimo 6 caracteres"></div>
    <div><label>Rol *</label>
        <select name="id_rol">
            <?php foreach ($roles as $rol): ?>
                <option value="<?= $rol['id_rol'] ?>" <?= (int)($u['id_rol'] ?? 0) === (int)$rol['id_rol'] ? 'selected' : '' ?>><?= htmlspecialchars($rol['nombre']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <div><label>Estado</label>
        <select name="estado">
            <option value="activo" <?= ($u['estado'] ?? 'activo') === 'activo' ? 'selected' : '' ?>>activo</option>
            <option value="inactivo" <?= ($u['estado'] ?? '') === 'inactivo' ? 'selected' : '' ?>>inactivo</option>
        </select></div>
</div>
