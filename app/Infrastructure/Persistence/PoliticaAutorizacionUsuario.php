<?php

namespace App\Infrastructure\Persistence;

use App\Application\Account\PoliticaAutorizacion;
use App\Application\Loan\PoliticaAutorizacionPrestamos;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class PoliticaAutorizacionUsuario implements PoliticaAutorizacion, PoliticaAutorizacionPrestamos
{
    public function __construct(private string $permisoCuentas = 'manage-accounts') {}

    public function autorizar(int $actorId): void
    {
        $this->autorizarPermiso($actorId, $this->permisoCuentas);
    }

    public function autorizarSolicitud(int $actorId): void
    {
        $this->autorizarPermiso($actorId, 'request-loans');
    }

    public function autorizarGestion(int $actorId): void
    {
        $this->autorizarPermiso($actorId, 'manage-loans');
    }

    private function autorizarPermiso(int $actorId, string $permission): void
    {
        $usuario = User::find($actorId);

        if ($usuario === null) {
            throw new \RuntimeException('Loan actor not found.');
        }

        Gate::forUser($usuario)->authorize($permission);
    }
}
