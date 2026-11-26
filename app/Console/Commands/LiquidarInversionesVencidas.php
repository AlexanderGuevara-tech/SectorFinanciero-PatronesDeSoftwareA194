<?php

namespace App\Console\Commands;

use App\Application\Investment\ServicioInversiones;
use Illuminate\Console\Command;

class LiquidarInversionesVencidas extends Command
{
    protected $signature = 'investments:settle-matured';

    protected $description = 'Liquida los plazos fijos (CDT) vencidos pagando capital más intereses';

    public function handle(ServicioInversiones $servicio): int
    {
        $liquidadas = $servicio->liquidarVencidas();
        $this->info("Inversiones liquidadas: {$liquidadas}");

        return self::SUCCESS;
    }
}
