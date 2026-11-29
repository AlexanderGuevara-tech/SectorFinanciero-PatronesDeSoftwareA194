<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised when the fraud engine records an alert, so listeners can notify analysts.
 */
final class AlertaFraudeGenerada
{
    use Dispatchable;

    public function __construct(
        public int $alertaId,
        public string $decision,
        public int $puntaje,
    ) {}
}
