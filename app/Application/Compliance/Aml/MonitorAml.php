<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

final class MonitorAml
{
    /** @param list<ReglaAml> $reglas */
    public function __construct(
        private array $reglas,
        private ActividadAml $actividad,
        private RepositorioCasosAml $casos,
    ) {}

    /** Evalúa todas las reglas para todos los clientes y devuelve cuántos casos nuevos se crearon. */
    public function ejecutar(DateTimeImmutable $fin): int
    {
        $creados = 0;
        foreach ($this->actividad->perfiles() as $perfil) {
            foreach ($this->reglas as $regla) {
                foreach ($regla->evaluar($perfil, $this->actividad, $fin) as $hallazgo) {
                    if ($this->casos->registrarSiNoExiste($perfil->customerId, $hallazgo)) {
                        $creados++;
                    }
                }
            }
        }

        return $creados;
    }
}
