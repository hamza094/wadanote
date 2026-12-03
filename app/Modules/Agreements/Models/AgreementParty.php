<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Models\User;
use App\Modules\Agreements\Enums\PartyRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $agreement_id
 * @property int|null $user_id
 * @property PartyRole $role
 * @property string|null $name
 * @property string|null $contact
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Agreement|null $agreement
 * @property-read User|null $user
 * @property-read Collection<int, AgreementInvitation> $invitations
 */
final class AgreementParty extends Model
{
    protected $fillable = [
        'agreement_id',
        'user_id',
        'role',
        'name',
        'contact',
    ];

    protected function casts(): array
    {
        return [
            'role' => PartyRole::class,
        ];
    }

    /** @return BelongsTo<Agreement, $this> */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<AgreementInvitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(AgreementInvitation::class);
    }
}
