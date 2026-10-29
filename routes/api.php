<?php

use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\TransferController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth:web', 'can:manage-accounts'])->post('/tokens', [TokenController::class, 'store'])
    ->name('api.tokens.store');

Route::middleware(['auth:sanctum', 'abilities:transfer:execute', 'can:manage-accounts'])->group(function (): void {
    Route::post('/accounts/transfer', [TransferController::class, 'store'])->name('api.accounts.transfer');
    Route::delete('/tokens/current', [TokenController::class, 'destroy'])->name('api.tokens.destroy');
});
