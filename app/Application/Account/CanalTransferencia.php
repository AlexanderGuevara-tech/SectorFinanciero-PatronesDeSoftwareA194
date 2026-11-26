<?php

namespace App\Application\Account;

abstract class CanalTransferencia
{
    public function __construct(protected ProcesadorTransferencia $processor) {}

    abstract public function codigo(): string;

    /**
     * Base común de los canales.
     * Guarda el procesador que recibió y su método transferir() le pasa a ese procesador la operación.
     */
    public function transferir(TransferirFondosDTO $command): ResultadoOperacion
    {
        return $this->processor->ejecutar($command);
    }
}
