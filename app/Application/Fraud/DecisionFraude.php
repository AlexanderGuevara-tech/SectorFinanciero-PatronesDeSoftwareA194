<?php

namespace App\Application\Fraud;

enum DecisionFraude: string
{
    case Permitir = 'allow';
    case Alertar = 'alert';
    case Bloquear = 'block';
}
