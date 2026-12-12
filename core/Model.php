<?php
/**
 * Modelo base: acceso a PDO y utilidades comunes con sentencias preparadas.
 * Las subclases pueden redefinir find() para devolver una entidad.
 */
abstract class Model
{
    protected PDO $db;
    protected string $table = '';
    protected string $pk = 'id';

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array|null fila como arreglo (las subclases pueden devolver una entidad) */
    public function find(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE {$this->pk} = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function all(string $orderBy = ''): array
    {
        $sql = "SELECT * FROM {$this->table}" . ($orderBy ? " ORDER BY $orderBy" : '');
        return $this->db->query($sql)->fetchAll();
    }
}
