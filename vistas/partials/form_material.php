<?php
/** Formulario parcial de material. $camposMaterial = null (nuevo) o array (edición). */
$m = $camposMaterial ?? [];
$cats = ['aprovechable' => 'Aprovechable', 'no_aprovechable' => 'No aprovechable', 'organico' => 'Orgánico'];
?>
<label>Nombre *</label><input name="nombre" required value="<?= htmlspecialchars($m['nombre'] ?? '') ?>">
<label>Categoría *</label>
<select name="categoria">
    <?php foreach ($cats as $v => $l): ?>
        <option value="<?= $v ?>" <?= ($m['categoria'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
    <?php endforeach; ?>
</select>
<label>Unidad *</label>
<select name="unidad">
    <option value="kg" <?= ($m['unidad'] ?? 'kg') === 'kg' ? 'selected' : '' ?>>Kilogramos (kg)</option>
    <option value="l" <?= ($m['unidad'] ?? '') === 'l' ? 'selected' : '' ?>>Litros (l)</option>
</select>
