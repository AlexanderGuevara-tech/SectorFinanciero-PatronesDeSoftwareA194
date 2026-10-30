<?php

namespace App\Application\Account;

use Psr\Log\LoggerInterface;
use Throwable;

final class ProcesadorConMetricas extends ProcesadorTransferenciaDecorator
{
    public function __construct(ProcesadorTransferencia $processor, private LoggerInterface $logger)
    {
        parent::__construct($processor);
    }

    public function ejecutar(TransferirFondosDTO $command): ResultadoOperacion
    {
        $startedAt = hrtime(true);

        try {
            return parent::ejecutar($command);
        } finally {
            try {
                $this->logger->info('transfer.processing.duration', [
                    'duration_nanoseconds' => hrtime(true) - $startedAt,
                ]);
            } catch (Throwable) {
                // Telemetry must not alter the processor's result or exception.
            }
        }
    }
}
