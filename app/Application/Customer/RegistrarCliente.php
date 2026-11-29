<?php

namespace App\Application\Customer;

use App\Domain\Customer\Cliente;
use App\Domain\Customer\PuertoListasRestrictivas;
use App\Domain\Customer\RepositorioClientes;

/**
 * Onboards a customer: screens the document against restrictive lists and stores it pending KYC review.
 */
final class RegistrarCliente
{
    public function __construct(
        private RepositorioClientes $repositorio,
        private PuertoListasRestrictivas $listas,
    ) {}

    public function ejecutar(Cliente $cliente, int $creadoPor): void
    {
        $cliente->registrarCreador($creadoPor);
        $cliente->aplicarResultadoListas($this->listas->evaluar($cliente->numeroDocumento()));
        $this->repositorio->guardar($cliente);
    }
}
