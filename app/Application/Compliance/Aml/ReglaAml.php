<?php

namespace App\Application\Compliance\Aml;

use DateTimeImmutable;

interface ReglaAml
{
    /** @return list<HallazgoAml> */
    public function evaluar(PerfilClienteAml $perfil, ActividadAml $actividad, DateTimeImmutable $fin): array;
}
