<?php
/** Vista móvil del Personal Operativo (renderizada en PHP) */
$catLabels = ['aprovechable' => 'Aprovechable', 'no_aprovechable' => 'No aprovechable', 'organico' => 'Orgánico'];
$estLabels = ['activo' => 'Activo', 'corregido' => 'Corregido', 'anulado' => 'Anulado'];
$badges = ['activo' => 'badge-ok', 'corregido' => 'badge-warn', 'anulado' => 'badge-danger'];
?>
<section class="mobile-view">
    <div class="mobile-hero">
        <h2><i class="ph-fill ph-warehouse"></i> Centro de acopio</h2>
        <p class="muted">Registre las recolecciones de residuos del campus. La fecha, la hora y el usuario se asignan automáticamente.</p>
        <?php if (!empty($zona_qr)): ?>
            <p class="zona-qr-aviso"><i class="ph-fill ph-qr-code"></i> Zona preseleccionada desde el código QR: <strong><?= htmlspecialchars($zona_qr['nombre']) ?></strong></p>
        <?php endif; ?>
        <a class="btn btn-primary btn-big" href="#modal-nueva"><i class="ph ph-plus"></i> Registrar recolección</a>
    </div>

    <div class="card">
        <div class="card-header"><h3>Mi historial</h3></div>

        <form class="filters" method="get" action="<?= BASE_URL ?>/operativo">
            <div class="filters-grid">
                <label>Desde <input type="date" name="fecha_desde" value="<?= htmlspecialchars($filtros['fecha_desde']) ?>"></label>
                <label>Hasta <input type="date" name="fecha_hasta" value="<?= htmlspecialchars($filtros['fecha_hasta']) ?>"></label>
                <label>Material
                    <select name="id_material">
                        <option value="">Todos</option>
                        <?php foreach ($materiales as $m): ?>
                            <option value="<?= $m['id_material'] ?>" <?= (string)$filtros['id_material'] === (string)$m['id_material'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m['nombre']) ?> (<?= $catLabels[$m['categoria']] ?? $m['categoria'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Estado
                    <select name="estado">
                        <option value="">Todos</option>
                        <?php foreach ($estLabels as $v => $l): ?>
                            <option value="<?= $v ?>" <?= $filtros['estado'] === $v ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="ph ph-funnel"></i> Aplicar filtros</button>
            <a class="btn btn-ghost btn-sm" href="<?= BASE_URL ?>/operativo"><i class="ph ph-eraser"></i> Limpiar</a>
        </form>

        <div class="list">
            <?php if (!$mis): ?>
                <p class="muted center">No tiene recolecciones registradas con esos filtros.</p>
            <?php endif; ?>
            <?php foreach ($mis as $r): ?>
                <a class="list-item" href="#modal-detalle-<?= $r['id_recoleccion'] ?>">
                    <div class="list-item-main">
                        <strong><?= htmlspecialchars($r['material_nombre']) ?></strong>
                        <span class="muted"><?= $catLabels[$r['material_categoria']] ?? $r['material_categoria'] ?> · <?= htmlspecialchars($r['zona_nombre']) ?></span>
                    </div>
                    <div class="list-item-side">
                        <span class="cantidad"><?= number_format((float)$r['cantidad'], 2) ?> <?= $r['unidad'] ?></span>
                        <span class="badge <?= $badges[$r['estado']] ?? '' ?>"><?= $estLabels[$r['estado']] ?? $r['estado'] ?></span>
                        <span class="muted"><?= htmlspecialchars($r['fecha'] . ' ' . $r['hora']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Modal: registrar recolección (se abre solo si se llegó con ?id_zona= del QR) -->
<div class="modal-overlay <?= !empty($zona_qr) ? 'open' : '' ?>" id="modal-nueva">
    <div class="modal">
        <div class="modal-header">
            <h3>Registrar recolección</h3>
        </div>
        <form method="post" action="<?= BASE_URL ?>/recolecciones" enctype="multipart/form-data">
            <div class="modal-body">
                <label>Tipo de material *</label>
                <select name="id_material" required>
                    <option value="">Seleccione…</option>
                    <?php foreach ($materiales as $m): ?>
                        <option value="<?= $m['id_material'] ?>">
                            <?= htmlspecialchars($m['nombre']) ?> — <?= $catLabels[$m['categoria']] ?? $m['categoria'] ?> (<?= $m['unidad'] === 'kg' ? 'kg' : 'litros' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Cantidad * (en kg o litros según el material; debe ser mayor a cero)</label>
                <input type="number" name="cantidad" min="0.01" step="0.01" required placeholder="Ej: 5.5">

                <label>Zona / dependencia de origen *</label>
                <select name="id_zona" required>
                    <option value="">Seleccione…</option>
                    <?php foreach ($zonas as $z): ?>
                        <option value="<?= $z['id_zona'] ?>" <?= !empty($zona_qr) && (int) $zona_qr['id_zona'] === (int) $z['id_zona'] ? 'selected' : '' ?>><?= htmlspecialchars($z['nombre'] . ($z['dependencia'] ? ' — ' . $z['dependencia'] : '')) ?></option>
                    <?php endforeach; ?>
                </select>

                <label>Observaciones (opcional)</label>
                <textarea name="observaciones" rows="3" placeholder="Ej: material limpio y separado"></textarea>

                <label>Foto de evidencia (opcional)</label>
                <div class="foto-campo">
                    <input type="file" id="foto" name="foto" accept="image/*" hidden>
                    <input type="file" id="foto-camara-input" accept="image/*" capture="environment" hidden>
                    <input type="file" id="foto-galeria-input" accept="image/*" hidden>

                    <div class="foto-botones">
                        <button type="button" class="btn btn-secondary btn-foto-opcion" id="btn-abrir-camara"><i class="ph ph-camera"></i> Abrir cámara</button>
                        <button type="button" class="btn btn-secondary btn-foto-opcion" id="btn-abrir-galeria"><i class="ph ph-images"></i> Abrir galería</button>
                    </div>

                    <div id="camara-pc-box" hidden>
                        <video id="camara-pc-video" autoplay playsinline></video>
                        <div class="foto-acciones">
                            <button type="button" class="btn btn-primary btn-sm" id="btn-capturar-pc"><i class="ph ph-camera"></i> Tomar foto</button>
                            <button type="button" class="btn btn-ghost btn-sm" id="btn-cerrar-camara"><i class="ph ph-x"></i> Cerrar cámara</button>
                        </div>
                    </div>

                    <div class="foto-estado" id="foto-estado" style="display:none;">
                        <i class="ph ph-file-image"></i>
                        <span id="foto-nombre"></span>
                        <button type="button" class="btn btn-danger btn-sm" id="foto-quitar"><i class="ph ph-trash"></i> Quitar</button>
                    </div>

                    <p class="muted small">Tome la foto con la cámara o elija una de la galería. Se comprime automáticamente antes de enviarse (JPEG máx. 1600px).</p>
                </div>

                <p class="muted small">La fecha, la hora y el usuario se asignan automáticamente en el servidor.</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-ghost" href="<?= BASE_URL ?>/operativo">Cancelar</a>
                <button type="submit" class="btn btn-primary"><i class="ph ph-check"></i> Guardar registro</button>
            </div>
        </form>
    </div>
</div>

<!-- Modales de detalle de cada registro -->
<?php foreach ($mis as $r): ?>
<div class="modal-overlay" id="modal-detalle-<?= $r['id_recoleccion'] ?>">
    <div class="modal">
        <div class="modal-header">
            <h3>Recolección #<?= $r['id_recoleccion'] ?></h3>
        </div>
        <div class="modal-body">
            <dl class="detail">
                <dt>Material</dt><dd><?= htmlspecialchars($r['material_nombre']) ?> (<?= $catLabels[$r['material_categoria']] ?? $r['material_categoria'] ?>)</dd>
                <dt>Cantidad</dt><dd><?= number_format((float)$r['cantidad'], 2) ?> <?= $r['unidad'] ?></dd>
                <dt>Zona de origen</dt><dd><?= htmlspecialchars($r['zona_nombre'] . ($r['zona_dependencia'] ? ' — ' . $r['zona_dependencia'] : '')) ?></dd>
                <dt>Fecha</dt><dd><?= htmlspecialchars($r['fecha']) ?></dd>
                <dt>Hora</dt><dd><?= htmlspecialchars($r['hora']) ?></dd>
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
                <?php if (!empty($r['motivo_cambio'])): ?>
                    <dt>Motivo de cambio</dt><dd><?= htmlspecialchars($r['motivo_cambio']) ?></dd>
                    <dt>Modificado por</dt><dd><?= htmlspecialchars(trim(($r['modificado_por_nombre'] ?? '') . ' ' . ($r['modificado_por_apellido'] ?? '')) . ' el ' . ($r['fecha_modificacion'] ?? '')) ?></dd>
                <?php endif; ?>
            </dl>
        </div>
        <div class="modal-footer">
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/operativo">Cerrar</a>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script src="<?= BASE_URL ?>/public/js/foto.js?v=<?= is_file(BASE_PATH . '/public/js/foto.js') ? filemtime(BASE_PATH . '/public/js/foto.js') : time() ?>"></script>
