<?php

namespace App\Application\Fraud;

final readonly class EvaluacionFraude
{
    /** @param list<HallazgoFraude> $hallazgos */
    public function __construct(
        public int $puntaje,
        public DecisionFraude $decision,
        public array $hallazgos,
    ) {}

    /** @return list<string> */
    public function codigos(): array
    {
        return array_map(fn (HallazgoFraude $hallazgo): string => $hallazgo->codigo, $this->hallazgos);
    }
}
