<?php
/**
 * EcoLoop - Seeder: inserta roles, usuarios de prueba, catálogos iniciales
 * y algunas recolecciones de ejemplo para el prototipo.
 * Uso:  php BD/seed.php   (requiere que exista la BD ecoloop creada con ecoloop.sql)
 */

require_once dirname(__DIR__) . '/core/database.php';

$pdo = Database::connection();
$pdo->exec('USE `' . DB_NAME . '`');

echo "== EcoLoop Seeder ==\n";

// ---------------- Roles ----------------
$roles = [
    [ROL_ADMIN,      'Administrador',            'Acceso total al sistema: usuarios, catálogos, reportes y auditoría.'],
    [ROL_COORDINADOR,'Coordinador de Bienestar', 'Consulta global, corrección/anulación de registros, reportes e indicadores.'],
    [ROL_OPERATIVO,  'Personal Operativo',       'Registra recolecciones en el centro de acopio y consulta su propio historial.'],
];
$stmt = $pdo->prepare('INSERT IGNORE INTO rol (id_rol, nombre, descripcion) VALUES (?, ?, ?)');
foreach ($roles as $r) { $stmt->execute($r); }
echo "Roles insertados.\n";

// ---------------- Usuarios de prueba ----------------
$usuarios = [
    ['Ana',   'Gómez',    'ana.gomez@udi.edu.co',    'admin',       'admin123',   ROL_ADMIN],
    ['Carlos','Ríos',     'carlos.rios@udi.edu.co',  'coordinador', 'coord123',   ROL_COORDINADOR],
    ['María', 'López',    'maria.lopez@udi.edu.co',  'operario',    'oper123',    ROL_OPERATIVO],
    ['Pedro', 'Suárez',   'pedro.suarez@udi.edu.co', 'operario2',   'oper123',    ROL_OPERATIVO],
];
$stmt = $pdo->prepare(
    'INSERT IGNORE INTO usuario (nombre, apellido, correo, username, password, id_rol, estado)
     VALUES (?, ?, ?, ?, ?, ?, \'activo\')'
);
foreach ($usuarios as $u) {
    // Contraseña en texto plano (sin hash)
    $stmt->execute([$u[0], $u[1], $u[2], $u[3], $u[4], $u[5]]);
}
echo "Usuarios insertados (admin/admin123, coordinador/coord123, operario/oper123, operario2/oper123).\n";

// ---------------- Tipos de material ----------------
$materiales = [
    ['Plástico PET',            'aprovechable',    'kg'],
    ['Papel y cartón',          'aprovechable',    'kg'],
    ['Vidrio',                  'aprovechable',    'kg'],
    ['Metal (latas, aluminio)', 'aprovechable',    'kg'],
    ['Residuos orgánicos',      'organico',        'kg'],
    ['Residuos no aprovechables','no_aprovechable','kg'],
    ['Aceite usado',            'no_aprovechable', 'l'],
];
$stmt = $pdo->prepare('INSERT IGNORE INTO tipo_material (nombre, categoria, unidad, activo) VALUES (?, ?, ?, 1)');
foreach ($materiales as $m) { $stmt->execute($m); }
echo "Tipos de material insertados.\n";

// ---------------- Zonas del campus ----------------
$zonas = [
    ['Biblioteca Central',          'Servicios académicos'],
    ['Edificio de Ingenierías',     'Facultad de Ingenierías'],
    ['Cafetería Central',           'Bienestar Universitario'],
    ['Laboratorios de Ciencias',    'Facultad de Ciencias'],
    ['Edificio Administrativo',     'Rectoría y áreas administrativas'],
    ['Auditorio y aulas múltiples', 'Bienestar Universitario'],
    ['Zonas verdes y plazoletas',   'Campus exterior'],
];
$stmt = $pdo->prepare('INSERT INTO zona (nombre, dependencia, activo) VALUES (?, ?, 1)');
foreach ($zonas as $z) { $stmt->execute($z); }
echo "Zonas insertadas.\n";

// ---------------- Recolecciones de ejemplo (solo si la tabla está vacía) ----------------
$count = (int) $pdo->query('SELECT COUNT(*) FROM recoleccion')->fetchColumn();
if ($count === 0) {
    $hoy = date('Y-m-d');
    $ejemplos = [
        [3, 1, 1, 12.50, 'kg', 'Bolsas de plástico separadas en biblioteca', $hoy, '08:15:00'],
        [3, 2, 3, 5.20,  'kg', 'Cajas de la cafetería', $hoy, '09:40:00'],
        [4, 5, 3, 18.00, 'kg', 'Residuos de comida del comedor', $hoy, '12:30:00'],
        [3, 6, 5, 7.80,  'kg', '', date('Y-m-d', strtotime('-1 day')), '10:05:00'],
        [4, 3, 4, 3.40,  'kg', 'Vidrio de laboratorio (embalado)', date('Y-m-d', strtotime('-1 day')), '15:20:00'],
        [3, 1, 7, 22.10, 'kg', '', date('Y-m-d', strtotime('-3 day')), '07:50:00'],
        [4, 7, 3, 4.50,  'l',  'Aceite vegetal usado recolectado', date('Y-m-d', strtotime('-2 day')), '11:10:00'],
    ];
    $stmt = $pdo->prepare(
        'INSERT INTO recoleccion (id_usuario, id_material, id_zona, cantidad, unidad, observaciones, fecha, hora, estado)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'activo\')'
    );
    foreach ($ejemplos as $e) { $stmt->execute($e); }
    echo "Recolecciones de ejemplo insertadas.\n";
}

echo "== Seeder finalizado ==\n";
