<?php

namespace App\Domain\Loan;

interface RepositorioPrestamos
{
    public function porClave(string $requestKey): ?Prestamo;

    public function porIdBloqueado(int $id): ?Prestamo;

    public function borrowerIdPorId(int $id): ?int;

    public function porId(int $id): ?Prestamo;

    /** @return list<Prestamo> */
    public function listarPorCliente(int $customerId): array;

    /** @return list<Prestamo> */
    public function listarTodos(): array;

    /** @return list<Prestamo> */
    public function listarPorOperador(int $operatorId): array;

    public function solicitar(int $borrowerId, int $destinationAccountId, int $applicantId, DefinicionProductoPrestamo $product, string $principal, string $requestKey): Prestamo;

    public function actualizarEstado(int $id, string $status, ?int $approvedBy = null, ?int $transactionId = null): void;
}
