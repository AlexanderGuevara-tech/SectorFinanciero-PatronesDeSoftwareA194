<?php

namespace App\Domain\Customer;

final class Cliente
{
    public const TIPO_PERSONA = 'person';

    public const TIPO_EMPRESA = 'company';

    public function __construct(
        private string $nombre,
        private string $tipoDocumento,
        private string $numeroDocumento,
        private ?string $email = null,
        private ?string $telefono = null,
        private ?int $id = null,
        private ?PerfilKyc $perfil = null,
        private ?PerfilEmpresa $perfilEmpresa = null,
        private string $tipo = self::TIPO_PERSONA,
        private EstadoKyc $estadoKyc = EstadoKyc::Pending,
        private NivelRiesgoKyc $nivelRiesgo = NivelRiesgoKyc::Low,
        private ?string $notasKyc = null,
        private ?int $creadoPor = null,
    ) {
        if ($perfilEmpresa !== null) {
            $this->tipo = self::TIPO_EMPRESA;
        }
    }

    public function tipo(): string
    {
        return $this->tipo;
    }

    public function esEmpresa(): bool
    {
        return $this->tipo === self::TIPO_EMPRESA;
    }

    public function perfilEmpresa(): ?PerfilEmpresa
    {
        return $this->perfilEmpresa;
    }

    public function perfil(): ?PerfilKyc
    {
        return $this->perfil;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function tipoDocumento(): string
    {
        return $this->tipoDocumento;
    }

    public function numeroDocumento(): string
    {
        return $this->numeroDocumento;
    }

    public function email(): ?string
    {
        return $this->email;
    }

    public function telefono(): ?string
    {
        return $this->telefono;
    }

    public function estadoKyc(): EstadoKyc
    {
        return $this->estadoKyc;
    }

    public function nivelRiesgo(): NivelRiesgoKyc
    {
        return $this->nivelRiesgo;
    }

    public function notasKyc(): ?string
    {
        return $this->notasKyc;
    }

    public function creadoPor(): ?int
    {
        return $this->creadoPor;
    }

    public function registrarCreador(int $usuarioId): void
    {
        $this->creadoPor = $usuarioId;
    }

    /**
     * Sanctions reject automatically; PEP raises the risk and keeps the customer pending for manual review.
     */
    public function aplicarResultadoListas(ResultadoListasRestrictivas $resultado): void
    {
        if ($resultado === ResultadoListasRestrictivas::Sanctioned) {
            $this->estadoKyc = EstadoKyc::Rejected;
            $this->nivelRiesgo = NivelRiesgoKyc::High;
            $this->notasKyc = 'Coincidencia en lista de sanciones (simulación).';
        } elseif ($resultado === ResultadoListasRestrictivas::Pep) {
            $this->estadoKyc = EstadoKyc::Pending;
            $this->nivelRiesgo = NivelRiesgoKyc::High;
            $this->notasKyc = 'Persona expuesta políticamente (PEP) según lista simulada.';
        }
    }

    public function asignarId(int $id): void
    {
        $this->id = $id;
    }
}
