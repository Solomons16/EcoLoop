<?php
/**
 * Modelo de roles (model/RolModel.php).
 */
class RolModel extends Model
{
    protected string $table = 'rol';
    protected string $pk = 'id_rol';

    public function find(int $id): ?Rol
    {
        $stmt = $this->db->prepare('SELECT * FROM rol WHERE id_rol = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Rol::desdeFila($row) : null;
    }

    public function todos(): array
    {
        return $this->db->query('SELECT * FROM rol ORDER BY id_rol')->fetchAll();
    }
}

