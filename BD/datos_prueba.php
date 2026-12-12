<?php
/**
 * EcoLoop - Datos de prueba (BD/datos_prueba.php)
 * Inserta datos variados en TODAS las tablas para probar la aplicación:
 * usuarios de cada rol (activos e inactivos), catálogos de materiales y
 * zonas, ~90 recolecciones en los últimos 20 días (estados activo/corregido/
 * anulado) y ~50 eventos de auditoría.
 *
 * Idempotente: las filas de prueba llevan la marca [DATOS-PRUEBA] y se
 * limpian antes de reinsertar (en recoleccion y auditoria sí se borran las
 * de prueba; el resto usa INSERT IGNORE / existe-por-nombre).
 *
 * Uso:  php BD/datos_prueba.php
 */
require_once dirname(__DIR__) . '/core/database.php';

$pdo = Database::connection();
$pdo->exec('USE `' . DB_NAME . '`');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$log = [];
function logln(string $s): void { global $log; $log[] = $s; echo $s . "\n"; }

logln('== EcoLoop datos_prueba ==');

// ---------------- 1) ROL: asegurar los 3 roles con descripción ----------------
$roles = [
    [ROL_ADMIN,       'Administrador',            'Acceso total: usuarios, catálogos, reportes y auditoría.'],
    [ROL_COORDINADOR, 'Coordinador de Bienestar', 'Consulta global, corrección/anulación, reportes e indicadores.'],
    [ROL_OPERATIVO,   'Personal Operativo',       'Registra recolecciones y consulta su propio historial.'],
];
$stmt = $pdo->prepare('INSERT IGNORE INTO rol (id_rol, nombre, descripcion) VALUES (?, ?, ?)');
foreach ($roles as $r) { $stmt->execute($r); }
logln('Rol: 3 roles asegurados.');

// ---------------- 2) USUARIO: cuentas de prueba (INSERT IGNORE por username/correo UNIQUE) ----------------
$usuarios = [
    ['Luis',     'Pérez',    'luis.perez@udi.edu.co',    'admin2',  'prueba123', ROL_ADMIN,       'activo'],
    ['Diana',    'Torres',   'diana.torres@udi.edu.co',  'coord2',  'prueba123', ROL_COORDINADOR, 'activo'],
    ['Jorge',    'Mora',     'jorge.mora@udi.edu.co',    'oper3',   'prueba123', ROL_OPERATIVO,   'activo'],
    ['Lucía',    'Ruiz',     'lucia.ruiz@udi.edu.co',    'oper4',   'prueba123', ROL_OPERATIVO,   'activo'],
    ['Andrés',   'Castro',   'andres.castro@udi.edu.co', 'oper5',   'prueba123', ROL_OPERATIVO,   'activo'],
    ['Valentina','Ortiz',    'valentina.ortiz@udi.edu.co','oper6',  'prueba123', ROL_OPERATIVO,   'activo'],
    ['Kevin',    'Bravo',    'kevin.bravo@udi.edu.co',   'baja1',   'prueba123', ROL_OPERATIVO,   'inactivo'],
    ['Sofía',    'Navarro',  'sofia.navarro@udi.edu.co', 'baja2',   'prueba123', ROL_COORDINADOR, 'inactivo'],
];
$stmt = $pdo->prepare('INSERT IGNORE INTO usuario (nombre, apellido, correo, username, password, id_rol, estado) VALUES (?,?,?,?,?,?,?)');
foreach ($usuarios as $u) {
    // Contraseña en texto plano (sin hash)
    $stmt->execute([$u[0], $u[1], $u[2], $u[3], $u[4], $u[5], $u[6]]);
}
logln('Usuario: ' . count($usuarios) . ' cuentas de prueba (clave: prueba123).');

// ---------------- 3) TIPO_MATERIAL: nuevos solo si el nombre no existe ----------------
$materiales = [
    ['Botellas de vidrio verde',            'aprovechable',    'kg', 1],
    ['Tetrapak (envases mixtos)',           'aprovechable',    'kg', 1],
    ['Pilas y baterías usadas',             'no_aprovechable', 'kg', 1],
    ['Residuos de jardinería',              'organico',        'kg', 1],
    ['Textiles y ropa usada',               'no_aprovechable', 'kg', 1],
    ['Electrónicos pequeños (RAEE)',        'no_aprovechable', 'kg', 1],
    ['Agua residual de laboratorios',       'no_aprovechable', 'l',  1],
    ['Aceite de cocina usado',              'no_aprovechable', 'l',  1],
    ['Archivadores de oficina usados',     'no_aprovechable', 'kg', 0], // inactivo para probar el toggle
];
$selMat = $pdo->prepare('SELECT id_material FROM tipo_material WHERE nombre = ? LIMIT 1');
$insMat = $pdo->prepare('INSERT INTO tipo_material (nombre, categoria, unidad, activo) VALUES (?,?,?,?)');
$nMat = 0;
foreach ($materiales as $m) {
    $selMat->execute([$m[0]]);
    if (!$selMat->fetchColumn()) { $insMat->execute($m); $nMat++; }
}
logln("Tipo_material: $nMat nuevos (de " . count($materiales) . ' pretendidos).');

// ---------------- 4) ZONA: nuevas solo si el nombre no existe ----------------
$zonas = [
    ['Bloque de Derecho',        'Facultad de Derecho',              1],
    ['Escuela de Enfermería',    'Facultad de Ciencias de la Salud', 1],
    ['Gimnasio y polideportivo', 'Bienestar Universitario',          1],
    ['Residencias estudiantiles','Vida universitaria',               1],
    ['Parqueadero norte',        'Campus exterior',                  1],
    ['Capilla',                  'Bienestar Universitario',          1],
    ['Talleres de artes',        'Facultad de Artes',                1],
    ['Laboratorio de química avanzada', 'Facultad de Ciencias',      0], // inactivo
];
$selZon = $pdo->prepare('SELECT id_zona FROM zona WHERE nombre = ? LIMIT 1');
$insZon = $pdo->prepare('INSERT INTO zona (nombre, dependencia, activo) VALUES (?,?,?)');
$nZon = 0;
foreach ($zonas as $z) {
    $selZon->execute([$z[0]]);
    if (!$selZon->fetchColumn()) { $insZon->execute($z); $nZon++; }
}
logln("Zona: $nZon nuevas (de " . count($zonas) . ' pretendidas).');

// ---------------- 5) RECOLECCION: limpiar pruebas previas y generar 90 ----------------
$pdo->exec("DELETE FROM recoleccion WHERE observaciones LIKE '%[DATOS-PRUEBA]%'");
$ops    = $pdo->query('SELECT id_usuario FROM usuario WHERE id_rol = ' . ROL_OPERATIVO . " AND estado='activo'")->fetchAll(PDO::FETCH_COLUMN);
$mats   = $pdo->query('SELECT id_material, unidad FROM tipo_material WHERE activo = 1')->fetchAll(PDO::FETCH_ASSOC);
$zn     = $pdo->query('SELECT id_zona FROM zona WHERE activo = 1')->fetchAll(PDO::FETCH_COLUMN);
$admins = $pdo->query('SELECT id_usuario FROM usuario WHERE id_rol IN (' . ROL_ADMIN . ',' . ROL_COORDINADOR . ") AND estado='activo'")->fetchAll(PDO::FETCH_COLUMN);
if (!$ops || !$mats || !$zn) { logln('ERROR: faltan usuarios operativos, materiales o zonas activos.'); exit(1); }

$obs = ['Material limpio y separado', 'Mezcla con algo de orgánico', 'Embalado en bolsas resistentes',
        'Recolección de la mañana', 'Recolección de la tarde', '', 'Contenedor casi lleno', 'Poco volumen hoy',
        'Separado en origen por el personal', 'Lluvia leve durante la recolección'];
$motivos = ['Cantidad corregida tras pesar de nuevo', 'Error de digitación en la zona', 'Material reclasificado',
            'Registro duplicado', 'Observación ampliada por el coordinador', 'Peso ajustado en báscula'];

$insRec = $pdo->prepare(
    'INSERT INTO recoleccion (id_usuario, id_material, id_zona, cantidad, unidad, observaciones, fecha, hora, estado, modificado_por, motivo_cambio, fecha_modificacion)
     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)'
);
$hoy = new DateTimeImmutable('today');
$nRec = 0; $nCorr = 0; $nAnul = 0;
for ($i = 0; $i < 90; $i++) {
    $fecha  = $hoy->modify('-' . mt_rand(0, 19) . ' days')->format('Y-m-d');
    $hora   = sprintf('%02d:%02d:00', mt_rand(7, 17), mt_rand(0, 59));
    $m      = $mats[array_rand($mats)];
    $cant   = $m['unidad'] === 'l' ? mt_rand(10, 90) / 10 : mt_rand(5, 480) / 10; // l: 1.0-9.0, kg: 0.5-48.0
    $r      = mt_rand(1, 100);
    $estado = $r <= 72 ? 'activo' : ($r <= 88 ? 'corregido' : 'anulado');
    $modPor = null; $motivo = null; $fMod = null;
    if ($estado !== 'activo' && $admins) {
        $modPor = $admins[array_rand($admins)];
        $motivo = $motivos[array_rand($motivos)];
        $fMod   = $fecha . ' ' . sprintf('%02d:%02d:00', mt_rand(8, 18), mt_rand(0, 59));
        if ($estado === 'corregido') { $nCorr++; } else { $nAnul++; }
    }
    $insRec->execute([
        $ops[array_rand($ops)], (int) $m['id_material'], $zn[array_rand($zn)],
        $cant, $m['unidad'], $obs[array_rand($obs)] . ' [DATOS-PRUEBA]', $fecha, $hora, $estado, $modPor, $motivo, $fMod,
    ]);
    $nRec++;
}
logln("Recoleccion: $nRec nuevas (activo/corregido/anulado: " . ($nRec - $nCorr - $nAnul) . "/$nCorr/$nAnul), últimos 20 días.");

// ---------------- 6) AUDITORIA: limpiar pruebas previas y generar 50 ----------------
$pdo->exec("DELETE FROM auditoria WHERE detalle LIKE '%[DATOS-PRUEBA]%'");
$acciones = [
    ['LOGIN_OK', 'usuario', 'Inicio de sesión exitoso'],
    ['LOGIN_FALLIDO', 'usuario', 'Intento de acceso fallido'],
    ['LOGOUT', 'usuario', 'Cierre de sesión'],
    ['CREAR_RECOLECCION', 'recoleccion', 'Nueva recolección registrada'],
    ['CORREGIR_RECOLECCION', 'recoleccion', 'Recolección corregida'],
    ['ANULAR_RECOLECCION', 'recoleccion', 'Recolección anulada (borrado lógico)'],
    ['CREAR_USUARIO', 'usuario', 'Usuario creado'],
    ['EDITAR_USUARIO', 'usuario', 'Usuario editado'],
    ['TOGGLE_USUARIO', 'usuario', 'Estado de cuenta cambiado'],
    ['CREAR_MATERIAL', 'tipo_material', 'Material creado'],
    ['EDITAR_MATERIAL', 'tipo_material', 'Material editado'],
    ['TOGGLE_MATERIAL', 'tipo_material', 'Estado de material cambiado'],
    ['CREAR_ZONA', 'zona', 'Zona creada'],
    ['TOGGLE_ZONA', 'zona', 'Estado de zona cambiado'],
    ['DESCARGAR_REPORTE', 'reporte', 'Reporte descargado'],
];
$usuariosActivos = $pdo->query("SELECT id_usuario FROM usuario WHERE estado='activo'")->fetchAll(PDO::FETCH_COLUMN);
$insAud = $pdo->prepare('INSERT INTO auditoria (id_usuario, accion, tabla_afectada, registro_id, detalle, fecha_hora) VALUES (?,?,?,?,?,?)');
$nAud = 0;
for ($i = 0; $i < 50; $i++) {
    $a = $acciones[array_rand($acciones)];
    $idU = $a[0] === 'LOGIN_FALLIDO' ? null : ($usuariosActivos ? $usuariosActivos[array_rand($usuariosActivos)] : null);
    $regId = mt_rand(1, 100);
    $fh = $hoy->modify('-' . mt_rand(0, 15) . ' days')->format('Y-m-d') . ' ' . sprintf('%02d:%02d:00', mt_rand(7, 19), mt_rand(0, 59));
    $insAud->execute([$idU, $a[0], $a[1], $regId, $a[2] . ' (registro #' . $regId . ') [DATOS-PRUEBA]', $fh]);
    $nAud++;
}
logln("Auditoria: $nAud eventos nuevos, últimos 15 días.");

// ---------------- 7) Resumen final ----------------
foreach (['rol', 'usuario', 'tipo_material', 'zona', 'recoleccion', 'auditoria'] as $t) {
    $n = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    logln("Tabla $t: $n filas.");
}
logln('== datos_prueba finalizado ==');

file_put_contents(__DIR__ . '/.datos_prueba_log.txt', implode("\n", $log) . "\n");
