<?php

namespace App\Application\Fraud;

final readonly class HallazgoFraude
{
    public function __construct(
        public string $codigo,
        public int $puntos,
        public string $descripcion,
    ) {}

    /** @return array{code: string, points: int, description: string} */
    public function aArreglo(): array
    {
        return ['code' => $this->codigo, 'points' => $this->puntos, 'description' => $this->descripcion];
    }
}
