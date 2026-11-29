<?php

namespace App\Domain\Customer;

enum ResultadoListasRestrictivas: string
{
    case Clean = 'clean';
    case Pep = 'pep';
    case Sanctioned = 'sanctioned';
}
