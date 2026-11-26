<?php

namespace App\Domain\Investment;

interface RepositorioInversiones
{
    /**
     * @param  array{customer_id: int, source_account_id: int, opened_by: int, currency: string, principal: string, annual_rate: string, term_days: int, opened_on: string, maturity_date: string, expected_interest: string, request_key: string, open_transaction_id: int}  $datos
     */
    public function crear(array $datos): int;

    public function porId(int $id): ?Inversion;

    public function porIdBloqueada(int $id): ?Inversion;

    public function porClaveSolicitud(string $requestKey): ?Inversion;

    /** @return list<Inversion> */
    public function listarPorCliente(int $customerId): array;

    /** @return list<int> */
    public function activasVencidas(string $today): array;

    public function cerrar(int $id, string $status, string $paidInterest, int $transactionId): void;
}
