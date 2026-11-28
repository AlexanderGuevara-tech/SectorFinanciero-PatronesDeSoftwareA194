<?php

namespace App\Domain\Customer;

/**
 * Know-your-customer profile captured when a natural person is onboarded.
 */
final class PerfilKyc
{
    public function __construct(
        public readonly string $nombres,
        public readonly string $apellidos,
        public readonly string $fechaNacimiento,
        public readonly string $nacionalidad,
        public readonly string $sexo,
        public readonly string $estadoCivil,
        public readonly string $estado,
        public readonly string $ciudad,
        public readonly string $direccion,
        public readonly string $codigoPostal,
        public readonly string $ocupacion,
        public readonly string $situacionLaboral,
        public readonly ?string $empleador,
        public readonly string $ingresoMensual,
        public readonly string $monedaIngreso,
        public readonly string $origenFondos,
    ) {}
}
