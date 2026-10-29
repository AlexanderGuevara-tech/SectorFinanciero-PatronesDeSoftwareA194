<?php

namespace App\Http\Controllers\Api;

use App\Application\Account\TipoFalloOperacion;
use App\Application\Account\TransferenciaWebFacade;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PeticionTransferirFondos;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    public function store(PeticionTransferirFondos $request, TransferenciaWebFacade $transferencia): JsonResponse
    {
        $result = $transferencia->transferir(
            actorId: (int) $request->user()->getAuthIdentifier(),
            sourceAccountId: (int) $request->validated('source_account_id'),
            destinationAccountId: (int) $request->validated('destination_account_id'),
            currency: $request->validated('currency'),
            amount: $request->validated('amount'),
            requestKey: $request->validated('request_key'),
        );

        if (! $result->isCommitted()) {
            $status = match ($result->failure) {
                TipoFalloOperacion::Unauthorized => 403,
                TipoFalloOperacion::AccountNotFound, TipoFalloOperacion::OutOfScope => 404,
                TipoFalloOperacion::IdempotencyConflict => 409,
                default => 422,
            };

            return response()->json([
                'message' => $result->failure?->value ?? 'The transfer was rejected.',
                'error' => $result->failure?->value ?? 'invalid_operation',
            ], $status);
        }

        return response()->json([
            'message' => 'Transfer completed.',
            'transaction_id' => $result->transactionId,
        ], 201);
    }
}
