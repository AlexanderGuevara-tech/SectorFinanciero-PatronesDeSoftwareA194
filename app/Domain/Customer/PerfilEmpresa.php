<?php

namespace App\Domain\Customer;

/**
 * Know-your-customer profile captured when a company (persona jurídica) is onboarded.
 */
final class PerfilEmpresa
{
    public function __construct(
        public readonly ?string $nombreComercial,
        public readonly string $digitoVerificacion,
        public readonly string $tipoSociedad,
        public readonly string $fechaConstitucion,
        public readonly string $codigoCiiu,
        public readonly string $departamento,
        public readonly string $ciudad,
        public readonly string $direccion,
        public readonly string $codigoPostal,
        public readonly string $representanteNombres,
        public readonly string $representanteApellidos,
        public readonly string $representanteTipoDocumento,
        public readonly string $representanteNumeroDocumento,
        public readonly string $representanteCargo,
        public readonly string $ingresoMensual,
        public readonly string $activosTotales,
        public readonly string $monedaIngreso,
        public readonly string $origenFondos,
    ) {}
}
