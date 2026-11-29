<?php

namespace App\Infrastructure\Persistence;

use App\Application\Compliance\Aml\ActividadAml;
use App\Application\Compliance\Aml\MovimientoAml;
use App\Application\Compliance\Aml\PerfilClienteAml;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/** Agrega líneas de ledger por cliente vía accounts.customer_id; las cuentas internas quedan fuera. */
final class ActividadAmlEloquent implements ActividadAml
{
    /** @param list<string> $tiposMonitoreados */
    public function __construct(private array $tiposMonitoreados) {}

    public function perfiles(): array
    {
        return DB::table('customers')
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('accounts')
                ->whereColumn('accounts.customer_id', 'customers.id')->where('accounts.es_interna', false))
            ->orderBy('id')
            ->get(['id', 'kyc_risk_level', 'monthly_income', 'income_currency'])
            ->map(fn (object $row): PerfilClienteAml => new PerfilClienteAml(
                (int) $row->id,
                (string) $row->kyc_risk_level,
                $row->monthly_income === null ? null : bcadd((string) $row->monthly_income, '0', 2),
                (string) ($row->income_currency ?? 'COP'),
            ))->all();
    }

    public function movimientos(int $customerId, DateTimeImmutable $desde, DateTimeImmutable $hasta): array
    {
        return DB::table('ledger_lines')
            ->join('accounts', 'accounts.id', '=', 'ledger_lines.account_id')
            ->join('transactions', 'transactions.id', '=', 'ledger_lines.transaction_id')
            ->where('accounts.customer_id', $customerId)
            ->where('accounts.es_interna', false)
            ->whereIn('transactions.kind', $this->tiposMonitoreados)
            ->whereBetween('ledger_lines.created_at', [$desde->format('Y-m-d H:i:s'), $hasta->format('Y-m-d H:i:s')])
            ->orderBy('ledger_lines.id')
            ->get(['transactions.kind', 'ledger_lines.amount', 'ledger_lines.currency', 'ledger_lines.created_at'])
            ->map(fn (object $row): MovimientoAml => new MovimientoAml(
                (string) $row->kind,
                bcadd((string) $row->amount, '0', 2),
                (string) $row->currency,
                new DateTimeImmutable((string) $row->created_at),
            ))->all();
    }
}
