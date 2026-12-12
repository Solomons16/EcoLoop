<?php
/**
 * Modelo de recolecciones (model/RecoleccionModel.php).
 * Todas las consultas usan sentencias preparadas.
 * Los registros nunca se eliminan físicamente: se marcan 'corregido'/'anulado'.
 * Incluye la lógica de negocio (validaciones + auditoría) que antes vivía
 * en un servicio aparte.
 */
class RecoleccionModel extends Model
{
    protected string $table = 'recoleccion';
    protected string $pk = 'id_recoleccion';

    /** Busca una recolección por PK y la devuelve como entidad Recoleccion */
    public function find(int $id): ?Recoleccion
    {
        $stmt = $this->db->prepare('SELECT * FROM recoleccion WHERE id_recoleccion = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Recoleccion::desdeFila($row) : null;
    }

    /**
     * Consulta con JOIN a usuario/material/zona y filtros opcionales.
     * Filtros: fecha_desde, fecha_hasta, id_zona, id_material, id_usuario, estado, categoria
     */
    public function consultar(array $f = [], ?int $limit = null, ?int $offset = null): array
    {
        $where = [];
        $params = [];

        if (!empty($f['id_recoleccion'])) { $where[] = 'r.id_recoleccion = ?'; $params[] = (int) $f['id_recoleccion']; }
        if (!empty($f['fecha_desde'])) { $where[] = 'r.fecha >= ?';    $params[] = $f['fecha_desde']; }
        if (!empty($f['fecha_hasta'])) { $where[] = 'r.fecha <= ?';    $params[] = $f['fecha_hasta']; }
        if (!empty($f['id_zona']))     { $where[] = 'r.id_zona = ?';    $params[] = (int) $f['id_zona']; }
        if (!empty($f['id_material'])) { $where[] = 'r.id_material = ?'; $params[] = (int) $f['id_material']; }
        if (!empty($f['id_usuario']))  { $where[] = 'r.id_usuario = ?'; $params[] = (int) $f['id_usuario']; }
        if (!empty($f['estado']))      { $where[] = 'r.estado = ?';     $params[] = $f['estado']; }
        if (!empty($f['categoria']))   { $where[] = 'tm.categoria = ?'; $params[] = $f['categoria']; }

        $sql = 'SELECT r.*, u.nombre AS usuario_nombre, u.apellido AS usuario_apellido,
                       tm.nombre AS material_nombre, tm.categoria AS material_categoria,
                       z.nombre AS zona_nombre, z.dependencia AS zona_dependencia,
                       um.nombre AS modificado_por_nombre, um.apellido AS modificado_por_apellido
                FROM recoleccion r
                JOIN usuario u        ON u.id_usuario    = r.id_usuario
                JOIN tipo_material tm ON tm.id_material  = r.id_material
                JOIN zona z           ON z.id_zona       = r.id_zona
                LEFT JOIN usuario um  ON um.id_usuario   = r.modificado_por';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY r.fecha DESC, r.hora DESC, r.id_recoleccion DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, (int) $limit) . ' OFFSET ' . max(0, (int) ($offset ?? 0));
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contar(array $f = []): int
    {
        $where = [];
        $params = [];
        if (!empty($f['fecha_desde'])) { $where[] = 'r.fecha >= ?';    $params[] = $f['fecha_desde']; }
        if (!empty($f['fecha_hasta'])) { $where[] = 'r.fecha <= ?';    $params[] = $f['fecha_hasta']; }
        if (!empty($f['id_zona']))     { $where[] = 'r.id_zona = ?';    $params[] = (int) $f['id_zona']; }
        if (!empty($f['id_material'])) { $where[] = 'r.id_material = ?'; $params[] = (int) $f['id_material']; }
        if (!empty($f['id_usuario']))  { $where[] = 'r.id_usuario = ?'; $params[] = (int) $f['id_usuario']; }
        if (!empty($f['estado']))      { $where[] = 'r.estado = ?';     $params[] = $f['estado']; }
        if (!empty($f['categoria']))   { $where[] = 'tm.categoria = ?'; $params[] = $f['categoria']; }

        $sql = 'SELECT COUNT(*) FROM recoleccion r
                JOIN tipo_material tm ON tm.id_material = r.id_material';
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Historial propio del operativo */
    public function historialDeUsuario(int $idUsuario, array $f = []): array
    {
        $f['id_usuario'] = $idUsuario;
        return $this->consultar($f);
    }

    public function crear(array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO recoleccion
                (id_usuario, id_material, id_zona, cantidad, unidad, observaciones, foto, fecha, hora, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'activo\')'
        );
        $stmt->execute([
            (int) $d['id_usuario'], (int) $d['id_material'], (int) $d['id_zona'],
            $d['cantidad'], $d['unidad'], $d['observaciones'] ?? null,
            $d['foto'] ?? null,
            $d['fecha'], $d['hora'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Vincula la foto de evidencia a un registro ya creado (ruta relativa pública) */
    public function asignarFoto(int $id, string $rutaFoto): bool
    {
        $stmt = $this->db->prepare('UPDATE recoleccion SET foto = ? WHERE id_recoleccion = ?');
        return $stmt->execute([$rutaFoto, $id]);
    }

    /** Corrección (borrado lógico suave): marca 'corregido' con motivo */
    public function corregir(int $id, array $d, int $modificadoPor, string $motivo): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE recoleccion SET
                id_material = ?, id_zona = ?, cantidad = ?, unidad = ?,
                observaciones = ?, estado = \'corregido\',
                modificado_por = ?, motivo_cambio = ?, fecha_modificacion = NOW()
             WHERE id_recoleccion = ? AND estado <> \'anulado\''
        );
        return $stmt->execute([
            (int) $d['id_material'], (int) $d['id_zona'], $d['cantidad'], $d['unidad'],
            $d['observaciones'] ?? null, $modificadoPor, $motivo, $id,
        ]);
    }

    /** Anulación (borrado lógico): marca 'anulado', no se elimina el registro */
    public function anular(int $id, int $modificadoPor, string $motivo): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE recoleccion SET
                estado = \'anulado\', modificado_por = ?, motivo_cambio = ?,
                fecha_modificacion = NOW()
             WHERE id_recoleccion = ? AND estado <> \'anulado\''
        );
        return $stmt->execute([$modificadoPor, $motivo, $id]);
    }

    // -----------------------------------------------------------------
    // Lógica de negocio (validaciones + auditoría)
    // -----------------------------------------------------------------

    /**
     * Crea una recolección con validación de reglas de negocio.
     * El servidor asigna fecha, hora y usuario.
     * @throws RuntimeException con mensaje de validación
     */
    public function crearValidado(array $input, int $idUsuario): array
    {
        $idMaterial = (int) ($input['id_material'] ?? 0);
        $idZona     = (int) ($input['id_zona'] ?? 0);
        $cantidad   = $input['cantidad'] ?? null;
        $unidad     = $input['unidad'] ?? 'kg';
        $observaciones = trim((string) ($input['observaciones'] ?? ''));

        // --- Reglas de negocio ---
        if ($idMaterial <= 0) { throw new RuntimeException('Debe seleccionar un tipo de material.'); }
        if ($idZona <= 0)     { throw new RuntimeException('Debe seleccionar la zona o dependencia de origen.'); }
        if ($cantidad === null || !is_numeric($cantidad)) {
            throw new RuntimeException('La cantidad es obligatoria y debe ser numérica.');
        }
        $cantidad = round((float) $cantidad, 2);
        if ($cantidad <= 0) { throw new RuntimeException('La cantidad debe ser mayor a cero.'); }
        if (!in_array($unidad, ['kg', 'l'], true)) { throw new RuntimeException('Unidad no válida (kg o l).'); }

        $material = (new TipoMaterialModel())->find($idMaterial);
        if ($material === null || $material->getActivo() !== 1) {
            throw new RuntimeException('El tipo de material seleccionado no existe o está inactivo.');
        }
        // Coherencia: la unidad se toma del catálogo del material
        if ($material->getUnidad() !== $unidad) {
            $unidad = $material->getUnidad();
        }

        $zona = (new ZonaModel())->find($idZona);
        if ($zona === null || $zona->getActivo() !== 1) {
            throw new RuntimeException('La zona seleccionada no existe o está inactiva.');
        }

        // --- Fecha y hora asignadas por el servidor ---
        $fecha = date('Y-m-d');
        $hora  = date('H:i:s');

        $id = $this->crear([
            'id_usuario'    => $idUsuario,
            'id_material'   => $idMaterial,
            'id_zona'       => $idZona,
            'cantidad'      => $cantidad,
            'unidad'        => $unidad,
            'observaciones' => $observaciones !== '' ? $observaciones : null,
            'fecha'         => $fecha,
            'hora'          => $hora,
        ]);

        (new AuditoriaModel())->registrar($idUsuario, 'CREAR_RECOLECCION', 'recoleccion', $id,
            "Registro #$id: {$material->getNombre()} {$cantidad} {$unidad} en {$zona->getNombre()} ($fecha $hora)");

        return $this->consultar(['id_recoleccion' => $id])[0] ?? ['id_recoleccion' => $id];
    }

    /** Corrige un registro (sin eliminarlo). Solo Admin/Coordinador. */
    public function corregirValidado(int $id, array $input, int $idUsuario): array
    {
        $actual = $this->find($id);
        if ($actual === null) { throw new RuntimeException('El registro no existe.'); }
        if ($actual->getEstado() === EST_ANULADO) { throw new RuntimeException('No se puede corregir un registro anulado.'); }

        $idMaterial = (int) ($input['id_material'] ?? $actual->getIdMaterial());
        $idZona     = (int) ($input['id_zona'] ?? $actual->getIdZona());
        $cantidad   = $input['cantidad'] ?? $actual->getCantidad();
        $unidad     = $input['unidad'] ?? $actual->getUnidad();
        $observaciones = trim((string) ($input['observaciones'] ?? $actual->getObservaciones()));
        $motivo     = trim((string) ($input['motivo'] ?? ''));

        if (!is_numeric($cantidad) || (float) $cantidad <= 0) {
            throw new RuntimeException('La cantidad debe ser mayor a cero.');
        }
        if ($motivo === '') { throw new RuntimeException('Debe indicar el motivo de la corrección.'); }
        $material = (new TipoMaterialModel())->find($idMaterial);
        if ($material === null) { throw new RuntimeException('Material no válido.'); }
        if ($material->getUnidad() !== $unidad) { $unidad = $material->getUnidad(); }

        $this->corregir($id, [
            'id_material' => $idMaterial, 'id_zona' => $idZona,
            'cantidad' => round((float) $cantidad, 2), 'unidad' => $unidad,
            'observaciones' => $observaciones !== '' ? $observaciones : null,
        ], $idUsuario, $motivo);

        (new AuditoriaModel())->registrar($idUsuario, 'CORREGIR_RECOLECCION', 'recoleccion', $id,
            "Corrección registro #$id. Motivo: $motivo");

        return $this->consultar(['id_recoleccion' => $id])[0] ?? ['id_recoleccion' => $id];
    }

    /** Anula un registro (borrado lógico, sin eliminar). Solo Admin/Coordinador. */
    public function anularValidado(int $id, string $motivo, int $idUsuario): void
    {
        $actual = $this->find($id);
        if ($actual === null) { throw new RuntimeException('El registro no existe.'); }
        if ($actual->getEstado() === EST_ANULADO) { throw new RuntimeException('El registro ya está anulado.'); }
        $motivo = trim($motivo);
        if ($motivo === '') { throw new RuntimeException('Debe indicar el motivo de la anulación.'); }

        $this->anular($id, $idUsuario, $motivo);

        (new AuditoriaModel())->registrar($idUsuario, 'ANULAR_RECOLECCION', 'recoleccion', $id,
            "Anulación registro #$id. Motivo: $motivo");
    }

    // -----------------------------------------------------------------
    // Indicadores de gestión
    // -----------------------------------------------------------------

    /** Total recolectado (solo registros activos), por rango opcional */
    public function totalRecolectado(?string $desde = null, ?string $hasta = null): array
    {
        $where = "r.estado = 'activo'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }

        $stmt = $this->db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN r.unidad = 'kg' THEN r.cantidad END), 0) AS total_kg,
                COALESCE(SUM(CASE WHEN r.unidad = 'l'  THEN r.cantidad END), 0) AS total_l,
                COUNT(*) AS total_registros
             FROM recoleccion r WHERE $where"
        );
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Porcentaje de aprovechamiento = aprovechable / (aprovechable + no_aprovechable) en kg */
    public function porcentajeAprovechamiento(?string $desde = null, ?string $hasta = null): array
    {
        $where = "r.estado = 'activo' AND r.unidad = 'kg'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }

        $stmt = $this->db->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN tm.categoria = 'aprovechable'    THEN r.cantidad END), 0) AS aprovechable_kg,
                COALESCE(SUM(CASE WHEN tm.categoria = 'no_aprovechable' THEN r.cantidad END), 0) AS no_aprovechable_kg,
                COALESCE(SUM(CASE WHEN tm.categoria = 'organico'        THEN r.cantidad END), 0) AS organico_kg
             FROM recoleccion r
             JOIN tipo_material tm ON tm.id_material = r.id_material
             WHERE $where"
        );
        $stmt->execute($params);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        $ap = (float) $r['aprovechable_kg'];
        $no = (float) $r['no_aprovechable_kg'];
        $den = $ap + $no;
        $r['porcentaje_aprovechamiento'] = $den > 0 ? round($ap / $den * 100, 2) : 0.0;
        return $r;
    }

    /** Zonas con mayor generación (registros activos) */
    public function zonasMayorGeneracion(int $limite = 5, ?string $desde = null, ?string $hasta = null): array
    {
        $where = "r.estado = 'activo'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }

        $stmt = $this->db->prepare(
            "SELECT z.id_zona, z.nombre AS zona, z.dependencia,
                    COALESCE(SUM(CASE WHEN r.unidad = 'kg' THEN r.cantidad END), 0) AS kg,
                    COALESCE(SUM(CASE WHEN r.unidad = 'l'  THEN r.cantidad END), 0) AS litros,
                    COUNT(*) AS registros
             FROM recoleccion r JOIN zona z ON z.id_zona = r.id_zona
             WHERE $where
             GROUP BY z.id_zona, z.nombre, z.dependencia
             ORDER BY kg DESC, registros DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Distribución por categoría de material (indicadores) */
    public function distribucionPorCategoria(?string $desde = null, ?string $hasta = null): array
    {
        $where = "r.estado = 'activo' AND r.unidad = 'kg'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }

        $stmt = $this->db->prepare(
            "SELECT tm.categoria, COALESCE(SUM(r.cantidad), 0) AS kg, COUNT(*) AS registros
             FROM recoleccion r JOIN tipo_material tm ON tm.id_material = r.id_material
             WHERE $where GROUP BY tm.categoria"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Serie diaria (últimos N días) para la gráfica del panel */
    public function serieDiaria(int $dias = 14): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.fecha,
                    COALESCE(SUM(CASE WHEN r.unidad = 'kg' THEN r.cantidad END), 0) AS kg
             FROM recoleccion r
             WHERE r.estado = 'activo' AND r.fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY r.fecha ORDER BY r.fecha"
        );
        $stmt->execute([$dias]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Serie temporal de kg y litros por día para la gráfica de tendencia del resumen.
     * Si se indica rango de fechas se usa ese rango; si no, los últimos $dias días.
     */
    public function serieRango(?string $desde = null, ?string $hasta = null, int $dias = 30): array
    {
        $where = "r.estado = 'activo'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }
        if (!$desde && !$hasta) {
            $where .= ' AND r.fecha >= DATE_SUB(CURDATE(), INTERVAL ? DAY)';
            $params[] = max(1, $dias);
        }

        $stmt = $this->db->prepare(
            "SELECT r.fecha,
                    COALESCE(SUM(CASE WHEN r.unidad = 'kg' THEN r.cantidad END), 0) AS kg,
                    COALESCE(SUM(CASE WHEN r.unidad = 'l'  THEN r.cantidad END), 0) AS litros
             FROM recoleccion r
             WHERE $where
             GROUP BY r.fecha ORDER BY r.fecha"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Distribución por tipo de material (nombre del catálogo), en kg, para la gráfica circular */
    public function distribucionPorMaterial(?string $desde = null, ?string $hasta = null): array
    {
        $where = "r.estado = 'activo' AND r.unidad = 'kg'";
        $params = [];
        if ($desde) { $where .= ' AND r.fecha >= ?'; $params[] = $desde; }
        if ($hasta) { $where .= ' AND r.fecha <= ?'; $params[] = $hasta; }

        $stmt = $this->db->prepare(
            "SELECT tm.nombre AS material, COALESCE(SUM(r.cantidad), 0) AS kg, COUNT(*) AS registros
             FROM recoleccion r JOIN tipo_material tm ON tm.id_material = r.id_material
             WHERE $where
             GROUP BY tm.id_material, tm.nombre
             ORDER BY kg DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}


