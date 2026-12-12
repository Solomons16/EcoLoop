<?php
/**
 * Entidad TipoMaterial (entities/TipoMaterial.php) - catálogo de materiales.
 */
class TipoMaterial
{
    private ?int $id_material = null;
    private string $nombre = '';
    private string $categoria = 'aprovechable';
    private string $unidad = 'kg';
    private int $activo = 1;
    private ?string $creado_en = null;

    public function __construct(
        ?int $id_material = null,
        string $nombre = '',
        string $categoria = 'aprovechable',
        string $unidad = 'kg',
        int $activo = 1,
        ?string $creado_en = null
    ) {
        $this->id_material = $id_material;
        $this->nombre      = $nombre;
        $this->categoria   = $categoria;
        $this->unidad      = $unidad;
        $this->activo      = $activo;
        $this->creado_en   = $creado_en;
    }

    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_material']) ? (int) $fila['id_material'] : null,
            (string) ($fila['nombre'] ?? ''),
            (string) ($fila['categoria'] ?? 'aprovechable'),
            (string) ($fila['unidad'] ?? 'kg'),
            (int) ($fila['activo'] ?? 1),
            $fila['creado_en'] ?? null
        );
    }

    public function aFila(): array
    {
        return [
            'id_material' => $this->id_material,
            'nombre'      => $this->nombre,
            'categoria'   => $this->categoria,
            'unidad'      => $this->unidad,
            'activo'      => $this->activo,
            'creado_en'   => $this->creado_en,
        ];
    }

    public function getIdMaterial(): ?int { return $this->id_material; }
    public function setIdMaterial(?int $id_material): void { $this->id_material = $id_material; }

    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $nombre): void { $this->nombre = $nombre; }

    public function getCategoria(): string { return $this->categoria; }
    public function setCategoria(string $categoria): void { $this->categoria = $categoria; }

    public function getUnidad(): string { return $this->unidad; }
    public function setUnidad(string $unidad): void { $this->unidad = $unidad; }

    public function getActivo(): int { return $this->activo; }
    public function setActivo(int $activo): void { $this->activo = $activo; }

    public function getCreadoEn(): ?string { return $this->creado_en; }
    public function setCreadoEn(?string $creado_en): void { $this->creado_en = $creado_en; }
}
