<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Enums;

enum AgreementVersionStatus: string
{
    case Proposed = 'proposed';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Expired = 'expired';
}
