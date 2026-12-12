<?php
/**
 * Modelo de zonas (model/ZonaModel.php).
 */
class ZonaModel extends Model
{
    protected string $table = 'zona';
    protected string $pk = 'id_zona';

    public function find(int $id): ?Zona
    {
        $stmt = $this->db->prepare('SELECT * FROM zona WHERE id_zona = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Zona::desdeFila($row) : null;
    }

    public function activos(): array
    {
        return $this->db->query('SELECT * FROM zona WHERE activo = 1 ORDER BY nombre')->fetchAll();
    }

    public function todos(): array
    {
        return $this->db->query('SELECT * FROM zona ORDER BY nombre')->fetchAll();
    }

    public function crear(Zona $z): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO zona (nombre, dependencia, activo) VALUES (?, ?, ?)'
        );
        $stmt->execute([$z->getNombre(), $z->getDependencia(), $z->getActivo()]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, Zona $z): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE zona SET nombre = ?, dependencia = ?, activo = ? WHERE id_zona = ?'
        );
        return $stmt->execute([$z->getNombre(), $z->getDependencia(), $z->getActivo(), $id]);
    }

    public function toggle(int $id): bool
    {
        $stmt = $this->db->prepare('UPDATE zona SET activo = 1 - activo WHERE id_zona = ?');
        return $stmt->execute([$id]);
    }
}

