<?php
/**
 * Entidad Auditoria (entities/Auditoria.php) - bitácora de acciones del sistema.
 */
class Auditoria
{
    private ?int $id_auditoria = null;
    private ?int $id_usuario = null;
    private string $accion = '';
    private ?string $tabla_afectada = null;
    private ?int $registro_id = null;
    private ?string $detalle = null;
    private ?string $fecha_hora = null;

    public function __construct(
        ?int $id_auditoria = null,
        ?int $id_usuario = null,
        string $accion = '',
        ?string $tabla_afectada = null,
        ?int $registro_id = null,
        ?string $detalle = null,
        ?string $fecha_hora = null
    ) {
        $this->id_auditoria   = $id_auditoria;
        $this->id_usuario     = $id_usuario;
        $this->accion         = $accion;
        $this->tabla_afectada = $tabla_afectada;
        $this->registro_id    = $registro_id;
        $this->detalle        = $detalle;
        $this->fecha_hora     = $fecha_hora;
    }

    public static function desdeFila(array $fila): self
    {
        return new self(
            isset($fila['id_auditoria']) ? (int) $fila['id_auditoria'] : null,
            isset($fila['id_usuario']) ? (int) $fila['id_usuario'] : null,
            (string) ($fila['accion'] ?? ''),
            $fila['tabla_afectada'] ?? null,
            isset($fila['registro_id']) ? (int) $fila['registro_id'] : null,
            $fila['detalle'] ?? null,
            $fila['fecha_hora'] ?? null
        );
    }

    public function aFila(): array
    {
        return [
            'id_auditoria'   => $this->id_auditoria,
            'id_usuario'     => $this->id_usuario,
            'accion'         => $this->accion,
            'tabla_afectada' => $this->tabla_afectada,
            'registro_id'    => $this->registro_id,
            'detalle'        => $this->detalle,
            'fecha_hora'     => $this->fecha_hora,
        ];
    }

    public function getIdAuditoria(): ?int { return $this->id_auditoria; }
    public function setIdAuditoria(?int $id_auditoria): void { $this->id_auditoria = $id_auditoria; }

    public function getIdUsuario(): ?int { return $this->id_usuario; }
    public function setIdUsuario(?int $id_usuario): void { $this->id_usuario = $id_usuario; }

    public function getAccion(): string { return $this->accion; }
    public function setAccion(string $accion): void { $this->accion = $accion; }

    public function getTablaAfectada(): ?string { return $this->tabla_afectada; }
    public function setTablaAfectada(?string $tabla_afectada): void { $this->tabla_afectada = $tabla_afectada; }

    public function getRegistroId(): ?int { return $this->registro_id; }
    public function setRegistroId(?int $registro_id): void { $this->registro_id = $registro_id; }

    public function getDetalle(): ?string { return $this->detalle; }
    public function setDetalle(?string $detalle): void { $this->detalle = $detalle; }

    public function getFechaHora(): ?string { return $this->fecha_hora; }
    public function setFechaHora(?string $fecha_hora): void { $this->fecha_hora = $fecha_hora; }
}
