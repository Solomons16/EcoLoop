<?php
/**
 * Modelo de usuarios (model/UsuarioModel.php).
 * Todas las consultas usan sentencias preparadas (PDO).
 */
class UsuarioModel extends Model
{
    protected string $table = 'usuario';
    protected string $pk = 'id_usuario';

    /** Busca un usuario por PK y lo devuelve como entidad Usuario */
    public function find(int $id): ?Usuario
    {
        $stmt = $this->db->prepare('SELECT * FROM usuario WHERE id_usuario = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Usuario::desdeFila($row) : null;
    }

    public function findByUsername(string $username): ?Usuario
    {
        $stmt = $this->db->prepare('SELECT * FROM usuario WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ? Usuario::desdeFila($row) : null;
    }

    public function findByCorreo(string $correo): ?Usuario
    {
        $stmt = $this->db->prepare('SELECT * FROM usuario WHERE correo = ? LIMIT 1');
        $stmt->execute([$correo]);
        $row = $stmt->fetch();
        return $row ? Usuario::desdeFila($row) : null;
    }

    /** Listado con nombre de rol, para el panel de administración */
    public function listarConRol(): array
    {
        $sql = 'SELECT u.id_usuario, u.nombre, u.apellido, u.correo, u.username,
                       u.id_rol, r.nombre AS rol, u.estado, u.creado_en
                FROM usuario u JOIN rol r ON r.id_rol = u.id_rol
                ORDER BY u.id_usuario';
        return $this->db->query($sql)->fetchAll();
    }

    /** Crea un usuario a partir de la entidad (usa sus getters) */
    public function crear(Usuario $u): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO usuario (nombre, apellido, correo, username, password, id_rol, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $u->getNombre(), $u->getApellido(), $u->getCorreo(), $u->getUsername(),
            $u->getPassword(), // texto plano (sin hash)
            $u->getIdRol(), $u->getEstado() ?: 'activo',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function actualizar(int $id, Usuario $u): bool
    {
        $campos = ['nombre = ?', 'apellido = ?', 'correo = ?', 'username = ?', 'id_rol = ?', 'estado = ?'];
        $valores = [$u->getNombre(), $u->getApellido(), $u->getCorreo(), $u->getUsername(), $u->getIdRol(), $u->getEstado()];
        if ($u->getPassword() !== '') {
            $campos[] = 'password = ?';
            $valores[] = $u->getPassword(); // texto plano (sin hash)
        }
        $valores[] = $id;
        $stmt = $this->db->prepare('UPDATE usuario SET ' . implode(', ', $campos) . ' WHERE id_usuario = ?');
        return $stmt->execute($valores);
    }

    public function cambiarEstado(int $id, string $estado): bool
    {
        $stmt = $this->db->prepare('UPDATE usuario SET estado = ? WHERE id_usuario = ?');
        return $stmt->execute([$estado, $id]);
    }

    public function existeUsernameOCorreo(string $username, string $correo, ?int $excluirId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM usuario WHERE (username = ? OR correo = ?)';
        $params = [$username, $correo];
        if ($excluirId !== null) {
            $sql .= ' AND id_usuario <> ?';
            $params[] = $excluirId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}

