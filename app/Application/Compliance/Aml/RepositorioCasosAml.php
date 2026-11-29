<?php

namespace App\Application\Compliance\Aml;

interface RepositorioCasosAml
{
    /** Crea el caso abierto salvo que ya exista uno para el mismo cliente, regla y período. */
    public function registrarSiNoExiste(int $customerId, HallazgoAml $hallazgo): bool;
}
