<?php
/**
 * Modelo de tipos de material (model/TipoMaterialModel.php).
 */
class TipoMaterialModel extends Model
{
    protected string $table = 'tipo_material';
    protected string $pk = 'id_material';

    public function find(int $id): ?TipoMaterial
    {
        $stmt = $this->db->prepare('SELECT * FROM tipo_material WHERE id_material = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? TipoMaterial::desdeFila($row) : null;
    }

    public function activos(): array
    {
        $stmt = $this->db->query('SELECT * FROM tipo_material WHERE activo = 1 ORDER BY nombre');
        return $stmt->fetchAll();
    }

    public function todos(): array
    {
        return $this->db->query('SELECT * FROM tipo_material ORDER BY nombre')->fetchAll();
    }

    public function crear(TipoMaterial $m): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tipo_material (nombre, categoria, unidad, activo) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$m->getNombre(), $m->getCategoria(), $m->getUnidad(), $m->getActivo()]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, TipoMaterial $m): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE tipo_material SET nombre = ?, categoria = ?, unidad = ?, activo = ? WHERE id_material = ?'
        );
        return $stmt->execute([$m->getNombre(), $m->getCategoria(), $m->getUnidad(), $m->getActivo(), $id]);
    }

    public function toggle(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE tipo_material SET activo = 1 - activo WHERE id_material = ?');
        return $stmt->execute([$id]);
    }
}

