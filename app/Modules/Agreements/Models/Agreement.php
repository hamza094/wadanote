<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Models\User;
use App\Modules\Agreements\Enums\AgreementStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $created_by
 * @property AgreementStatus $status
 * @property int|null $current_version_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read AgreementVersion|null $currentVersion
 * @property-read Collection<int, AgreementVersion> $versions
 * @property-read Collection<int, AgreementParty> $parties
 * @property-read Collection<int, AgreementInvitation> $invitations
 */
final class Agreement extends Model
{
    protected $fillable = [
        'created_by',
        'status',
        'current_version_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => AgreementStatus::class,
            'current_version_id' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<AgreementVersion, $this> */
    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(AgreementVersion::class, 'current_version_id');
    }

    /** @return HasMany<AgreementVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(AgreementVersion::class);
    }

    /** @return HasMany<AgreementParty, $this> */
    public function parties(): HasMany
    {
        return $this->hasMany(AgreementParty::class);
    }

    /** @return HasMany<AgreementInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(AgreementInvitation::class);
    }
}
