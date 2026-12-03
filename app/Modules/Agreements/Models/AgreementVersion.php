<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Modules\Agreements\Enums\AgreementVersionStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $agreement_id
 * @property int $version_number
 * @property int $amount
 * @property string $currency
 * @property Carbon|null $due_date
 * @property string|null $repayment_terms
 * @property AgreementVersionStatus $status
 * @property Carbon|null $created_at
 * @property-read Agreement|null $agreement
 * @property-read Collection<int, AgreementInvitation> $invitations
 */
final class AgreementVersion extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'agreement_id',
        'version_number',
        'amount',
        'currency',
        'due_date',
        'repayment_terms',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'amount' => 'integer',
            'due_date' => 'date',
            'status' => AgreementVersionStatus::class,
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Agreement, $this> */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    /** @return HasMany<AgreementInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(AgreementInvitation::class, 'agreement_version_id');
    }
}
