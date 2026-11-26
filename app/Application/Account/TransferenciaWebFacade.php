<?php

namespace App\Application\Account;

final class TransferenciaWebFacade
{
    public function __construct(private CanalWeb $canalWeb) {}

    /**
     * Prepara una solicitud de transferencia web y la deriva al canal web.
     *
     * @author Fredual Alexander Guevara <fredualgg@gmail.com>
     *
     * @since 20/10/2026 22:15:50
     * Undocumented function
     */
    public function transferir(
        int $actorId,
        int $sourceAccountId,
        int $destinationAccountId,
        string $currency,
        string $amount,
        string $requestKey,
    ): ResultadoOperacion {
        return $this->canalWeb->transferir(new TransferirFondosDTO(
            actorId: $actorId,
            sourceAccountId: $sourceAccountId,
            destinationAccountId: $destinationAccountId,
            currency: $currency,
            amount: $amount,
            requestKey: $requestKey,
        ));
    }
}
