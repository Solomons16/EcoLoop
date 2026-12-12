<?php
/**
 * Entidad Zona (entities/Zona.php) - catálogo de zonas/dependencias del campus.
 */
class Zona
{
    private ?int $id_zona = null;
    private string $nombre = '';
    private ?string $dependencia = null;
    private int $activo = 1;
    private ?string $creado_en = null;

    public function __construct(
        ?int $id_zona = null,
        string $nombre = '',
        ?string $dependencia = null,
        int $activo = 1,
        ?string $creado_en = null
    ) {
        $this->id_zona     = $id_zona;
        $this->nombre      = $nombre;
        $this->dependencia = $dependencia;
        $this->activo      = $activo;
        $this->creado_en   = $creado_en;
    }

    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_zona']) ? (int) $fila['id_zona'] : null,
            (string) ($fila['nombre'] ?? ''),
            $fila['dependencia'] ?? null,
            (int) ($fila['activo'] ?? 1),
            $fila['creado_en'] ?? null
        );
    }

    public function aFila(): array
    {
        return [
            'id_zona'     => $this->id_zona,
            'nombre'      => $this->nombre,
            'dependencia' => $this->dependencia,
            'activo'      => $this->activo,
            'creado_en'   => $this->creado_en,
        ];
    }

    public function getIdZona(): ?int { return $this->id_zona; }
    public function setIdZona(?int $id_zona): void { $this->id_zona = $id_zona; }

    public function getNombre(): string { return $this->nombre; }
    public function setNombre(string $nombre): void { $this->nombre = $nombre; }

    public function getDependencia(): ?string { return $this->dependencia; }
    public function setDependencia(?string $dependencia): void { $this->dependencia = $dependencia; }

    public function getActivo(): int { return $this->activo; }
    public function setActivo(int $activo): void { $this->activo = $activo; }

    public function getCreadoEn(): ?string { return $this->creado_en; }
    public function setCreadoEn(?string $creado_en): void { $this->creado_en = $creado_en; }
}
