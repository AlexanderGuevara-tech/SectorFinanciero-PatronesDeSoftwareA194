<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Raised when the fraud engine records an alert, so listeners can notify analysts.
 */
final class AlertaFraudeGenerada implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public int $alertaId,
        public string $decision,
        public int $puntaje,
    ) {}
}
