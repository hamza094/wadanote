<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Enums;

enum PartyRole: string
{
    case Lender = 'lender';
    case Borrower = 'borrower';
    case Witness = 'witness';
}
