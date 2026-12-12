<?php
/**
 * Entidad Usuario (entities/Usuario.php).
 * Clase de datos con constructor y getters/setters (estilo extensión
 * "Getters and Setters" de PHP): cada propiedad se lee y escribe por método.
 */
class Usuario
{
    private ?int $id_usuario = null;
    private string $nombre = '';
    private string $apellido = '';
    private string $correo = '';
    private string $username = '';
    private string $password = '';
    private int $id_rol = 0;
    private string $estado = 'activo';
    private ?string $creado_en = null;

    public function __construct(
        ?int $id_usuario = null,
        string $nombre = '',
        string $apellido = '',
        string $correo = '',
        string $username = '',
        string $password = '',
        int $id_rol = 0,
        string $estado = 'activo',
        ?string $creado_en = null
    ) {
        $this->id_usuario    = $id_usuario;
        $this->nombre        = $nombre;
        $this->apellido      = $apellido;
        $this->correo        = $correo;
        $this->username      = $username;
        $this->password = $password;
        $this->id_rol        = $id_rol;
        $this->estado        = $estado;
        $this->creado_en     = $creado_en;
    }

    /** Construye la entidad desde una fila de la base de datos */
    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_usuario']) ? (int) $fila['id_usuario'] : null,
            (string) ($fila['nombre'] ?? ''),
            (string) ($fila['apellido'] ?? ''),
            (string) ($fila['correo'] ?? ''),
            (string) ($fila['username'] ?? ''),
            (string) ($fila['password'] ?? ''),
            (int) ($fila['id_rol'] ?? 0),
            (string) ($fila['estado'] ?? 'activo'),
            $fila['creado_en'] ?? null
        );
    }

    /** Convierte la entidad a un arreglo asociativo */
    public function aFila(): array
    {
        return [
            'id_usuario'    => $this->id_usuario,
            'nombre'        => $this->nombre,
            'apellido'      => $this->apellido,
            'correo'        => $this->correo,
            'username'      => $this->username,
            'password' => $this->password,
            'id_rol'        => $this->id_rol,
            'estado'        => $this->estado,
            'creado_en'     => $this->creado_en,
        ];
    }

    public function getIdUsuario(): ?int { return $this->id_usuario; }
    public function setIdUsuario(?int $id_usuario): void { $this->id_usuario = $id_usuario; }

    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $nombre): void { $this->nombre = $nombre; }

    public function getApellido(): string { return $this->apellido; }
    public function setApellido(string $apellido): void { $this->apellido = $apellido; }

    public function getCorreo(): string { return $this->correo; }
    public function setCorreo(string $correo): void { $this->correo = $correo; }

    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): void { $this->username = $username; }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): void { $this->password = $password; }

    public function getIdRol(): int { return $this->id_rol; }
    public function setIdRol(int $id_rol): void { $this->id_rol = $id_rol; }

    public function getEstado(): string { return $this->estado; }
    public function setEstado(string $estado): void { $this->estado = $estado; }

    public function getCreadoEn(): ?string { return $this->creado_en; }
    public function setCreadoEn(?string $creado_en): void { $this->creado_en = $creado_en; }
}
