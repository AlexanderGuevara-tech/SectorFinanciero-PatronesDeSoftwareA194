<?php

namespace App\Domain\Customer;

enum EstadoKyc: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
}
