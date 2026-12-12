<?php
/**
 * Entidad Recoleccion (entities/Recoleccion.php).
 * Los registros nunca se eliminan físicamente: pasan a 'corregido'/'anulado'.
 */
class Recoleccion
{
    private ?int $id_recoleccion = null;
    private int $id_usuario = 0;
    private int $id_material = 0;
    private int $id_zona = 0;
    private float $cantidad = 0.0;
    private string $unidad = 'kg';
    private ?string $observaciones = null;
    private ?string $foto = null;
    private ?string $fecha = null;
    private ?string $hora = null;
    private string $estado = 'activo';
    private ?int $modificado_por = null;
    private ?string $motivo_cambio = null;
    private ?string $fecha_modificacion = null;
    private ?string $creado_en = null;

    public function __construct(
        ?int $id_recoleccion = null,
        int $id_usuario = 0,
        int $id_material = 0,
        int $id_zona = 0,
        float $cantidad = 0.0,
        string $unidad = 'kg',
        ?string $observaciones = null,
        ?string $foto = null,
        ?string $fecha = null,
        ?string $hora = null,
        string $estado = 'activo',
        ?int $modificado_por = null,
        ?string $motivo_cambio = null,
        ?string $fecha_modificacion = null,
        ?string $creado_en = null
    ) {
        $this->id_recoleccion     = $id_recoleccion;
        $this->id_usuario         = $id_usuario;
        $this->id_material        = $id_material;
        $this->id_zona            = $id_zona;
        $this->cantidad           = $cantidad;
        $this->unidad             = $unidad;
        $this->observaciones      = $observaciones;
        $this->foto               = $foto;
        $this->fecha              = $fecha;
        $this->hora               = $hora;
        $this->estado             = $estado;
        $this->modificado_por     = $modificado_por;
        $this->motivo_cambio      = $motivo_cambio;
        $this->fecha_modificacion = $fecha_modificacion;
        $this->creado_en          = $creado_en;
    }

    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_recoleccion']) ? (int) $fila['id_recoleccion'] : null,
            (int) ($fila['id_usuario'] ?? 0),
            (int) ($fila['id_material'] ?? 0),
            (int) ($fila['id_zona'] ?? 0),
            (float) ($fila['cantidad'] ?? 0),
            (string) ($fila['unidad'] ?? 'kg'),
            $fila['observaciones'] ?? null,
            $fila['foto'] ?? null,
            $fila['fecha'] ?? null,
            $fila['hora'] ?? null,
            (string) ($fila['estado'] ?? 'activo'),
            isset($fila['modificado_por']) ? (int) $fila['modificado_por'] : null,
            $fila['motivo_cambio'] ?? null,
            $fila['fecha_modificacion'] ?? null,
            $fila['creado_en'] ?? null
        );
    }

    public function aFila(): array
    {
        return [
            'id_recoleccion'     => $this->id_recoleccion,
            'id_usuario'         => $this->id_usuario,
            'id_material'        => $this->id_material,
            'id_zona'            => $this->id_zona,
            'cantidad'           => $this->cantidad,
            'unidad'             => $this->unidad,
            'observaciones'      => $this->observaciones,
            'foto'               => $this->foto,
            'fecha'              => $this->fecha,
            'hora'               => $this->hora,
            'estado'             => $this->estado,
            'modificado_por'     => $this->modificado_por,
            'motivo_cambio'      => $this->motivo_cambio,
            'fecha_modificacion' => $this->fecha_modificacion,
            'creado_en'          => $this->creado_en,
        ];
    }

    public function getIdRecoleccion(): ?int { return $this->id_recoleccion; }
    public function setIdRecoleccion(?int $id_recoleccion): void { $this->id_recoleccion = $id_recoleccion; }

    public function getIdUsuario(): int { return $this->id_usuario; }
    public function setIdUsuario(int $id_usuario): void { $this->id_usuario = $id_usuario; }

    public function getIdMaterial(): int { return $this->id_material; }
    public function setIdMaterial(int $id_material): void { $this->id_material = $id_material; }

    public function getIdZona(): int { return $this->id_zona; }
    public function setIdZona(int $id_zona): void { $this->id_zona = $id_zona; }

    public function getCantidad(): float { return $this->cantidad; }
    public function setCantidad(float $cantidad): void { $this->cantidad = $cantidad; }

    public function getUnidad(): string { return $this->unidad; }
    public function setUnidad(string $unidad): void { $this->unidad = $unidad; }

    public function getObservaciones(): ?string { return $this->observaciones; }
    public function setObservaciones(?string $observaciones): void { $this->observaciones = $observaciones; }

    public function getFoto(): ?string { return $this->foto; }
    public function setFoto(?string $foto): void { $this->foto = $foto; }

    public function getFecha(): ?string { return $this->fecha; }
    public function setFecha(?string $fecha): void { $this->fecha = $fecha; }

    public function getHora(): ?string { return $this->hora; }
    public function setHora(?string $hora): void { $this->hora = $hora; }

    public function getEstado(): string { return $this->estado; }
    public function setEstado(string $estado): void { $this->estado = $estado; }

    public function getModificadoPor(): ?int { return $this->modificado_por; }
    public function setModificadoPor(?int $modificado_por): void { $this->modificado_por = $modificado_por; }

    public function getMotivoCambio(): ?string { return $this->motivo_cambio; }
    public function setMotivoCambio(?string $motivo_cambio): void { $this->motivo_cambio = $motivo_cambio; }

    public function getFechaModificacion(): ?string { return $this->fecha_modificacion; }
    public function setFechaModificacion(?string $fecha_modificacion): void { $this->fecha_modificacion = $fecha_modificacion; }

    public function getCreadoEn(): ?string { return $this->creado_en; }
    public function setCreadoEn(?string $creado_en): void { $this->creado_en = $creado_en; }
}
