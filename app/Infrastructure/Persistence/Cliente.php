<?php

namespace App\Infrastructure\Persistence;

use App\Models\User;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'doc_type', 'doc_number', 'email', 'phone', 'kyc_status', 'kyc_risk_level', 'kyc_verified_by', 'kyc_verified_at', 'kyc_notes', 'created_by'])]
class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'customers';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['kyc_verified_at' => 'datetime'];
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'customer_id');
    }

    protected static function newFactory(): ClienteFactory
    {
        return ClienteFactory::new();
    }
}
