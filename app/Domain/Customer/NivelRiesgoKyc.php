<?php

namespace App\Domain\Customer;

enum NivelRiesgoKyc: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
}
