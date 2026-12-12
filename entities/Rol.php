<?php
/**
 * Entidad Rol (entities/Rol.php) - catálogo de roles del sistema.
 */
class Rol
{
    private ?int $id_rol = null;
    private string $nombre = '';
    private ?string $descripcion = null;

    public function __construct(?int $id_rol = null, string $nombre = '', ?string $descripcion = null)
    {
        $this->id_rol      = $id_rol;
        $this->nombre      = $nombre;
        $this->descripcion = $descripcion;
    }

    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_rol']) ? (int) $fila['id_rol'] : null,
            (string) ($fila['nombre'] ?? ''),
            $fila['descripcion'] ?? null
        );
    }

    public function aFila(): array
    {
        return [
            'id_rol'      => $this->id_rol,
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
        ];
    }

    public function getIdRol(): ?int { return $this->id_rol; }
    public function setIdRol(?int $id_rol): void { $this->id_rol = $id_rol; }

    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $nombre): void { $this->nombre = $nombre; }

    public function getDescripcion(): ?string { return $this->descripcion; }
    public function setDescripcion(?string $descripcion): void { $this->descripcion = $descripcion; }
}
