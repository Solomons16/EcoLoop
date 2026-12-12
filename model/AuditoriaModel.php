<?php
/**
 * Modelo de la bitácora de auditoría (model/AuditoriaModel.php):
 * registra quién hizo qué y cuándo. (La dirección IP ya no se registra.)
 */
class AuditoriaModel extends Model
{
    protected string $table = 'auditoria';
    protected string $pk = 'id_auditoria';

    public function registrar(?int $idUsuario, string $accion, ?string $tabla, ?int $registroId, ?string $detalle): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO auditoria (id_usuario, accion, tabla_afectada, registro_id, detalle, fecha_hora)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$idUsuario, $accion, $tabla, $registroId, $detalle]);
    }

    public function listar(array $f = [], int $limit = 100, int $offset = 0): array
    {
        $where = [];
        $params = [];
        if (!empty($f['accion']))      { $where[] = 'a.accion = ?';       $params[] = $f['accion']; }
        if (!empty($f['id_usuario']))  { $where[] = 'a.id_usuario = ?';   $params[] = (int) $f['id_usuario']; }
        if (!empty($f['fecha_desde'])) { $where[] = 'DATE(a.fecha_hora) >= ?'; $params[] = $f['fecha_desde']; }
        if (!empty($f['fecha_hasta'])) { $where[] = 'DATE(a.fecha_hora) <= ?'; $params[] = $f['fecha_hasta']; }

        $sql = 'SELECT a.*, u.nombre AS usuario_nombre, u.apellido AS usuario_apellido, u.username
                FROM auditoria a LEFT JOIN usuario u ON u.id_usuario = a.id_usuario';
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= ' ORDER BY a.fecha_hora DESC, a.id_auditoria DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acciones(): array
    {
        return $this->db->query('SELECT DISTINCT accion FROM auditoria ORDER BY accion')->fetchAll(PDO::FETCH_COLUMN);
    }
}

