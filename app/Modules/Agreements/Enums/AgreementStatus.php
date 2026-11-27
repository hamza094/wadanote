<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Enums;

enum AgreementStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Disputed = 'disputed';
    case Settled = 'settled';
}
