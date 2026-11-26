<?php

namespace App\Application\Loan;

interface PoliticaAutorizacionPrestamos
{
    public function autorizarSolicitud(int $actorId): void;

    public function autorizarGestion(int $actorId): void;
}
