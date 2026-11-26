<?php

namespace App\Models;

use App\Infrastructure\Persistence\Cliente;
use App\Infrastructure\Persistence\Cuenta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountApplication extends Model
{
    protected $fillable = [
        'applicant_type',
        'applicant_data',
        'customer_id',
        'account_type',
        'family',
        'status',
        'submitted_by',
        'account_id',
        'decision_reason',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'applicant_data' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'customer_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Cuenta::class, 'account_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
