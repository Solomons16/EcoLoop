<?php
/** Formulario parcial de zona. $camposZona = null (nuevo) o array (edición). */
$z = $camposZona ?? [];
?>
<label>Nombre de la zona *</label><input name="nombre" required value="<?= htmlspecialchars($z['nombre'] ?? '') ?>" placeholder="Ej: Biblioteca Central">
<label>Dependencia</label><input name="dependencia" value="<?= htmlspecialchars($z['dependencia'] ?? '') ?>" placeholder="Ej: Bienestar Universitario">
