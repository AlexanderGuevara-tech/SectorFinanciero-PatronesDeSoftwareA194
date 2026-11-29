<?php

namespace App\Console\Commands;

use App\Application\Compliance\Aml\MonitorAml;
use DateTimeImmutable;
use Illuminate\Console\Command;

class MonitorearAml extends Command
{
    protected $signature = 'aml:monitor {--date= : Fecha de cierre del período (Y-m-d); por defecto hoy}';

    protected $description = 'Evalúa las reglas AML (simulación) sobre la actividad acumulada y abre casos';

    public function handle(MonitorAml $monitor): int
    {
        $fecha = $this->option('date');
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($fecha ?? now()->format('Y-m-d')));
        if ($fin === false) {
            $this->error('La fecha debe tener formato Y-m-d.');

            return self::INVALID;
        }

        $creados = $monitor->ejecutar($fin);
        $this->info("Casos AML creados: {$creados}");

        return self::SUCCESS;
    }
}
