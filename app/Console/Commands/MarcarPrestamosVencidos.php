<?php

namespace App\Console\Commands;

use App\Application\Loan\ServicioPagosPrestamo;
use Illuminate\Console\Command;

class MarcarPrestamosVencidos extends Command
{
    protected $signature = 'loans:mark-overdue';

    protected $description = 'Marca cuotas y préstamos en mora y causa el interés moratorio';

    public function handle(ServicioPagosPrestamo $servicio): int
    {
        $evaluados = $servicio->marcarVencidos();
        $this->info("Préstamos evaluados: {$evaluados}");

        return self::SUCCESS;
    }
}
