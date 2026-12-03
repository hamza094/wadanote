<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $agreement_id
 * @property int $agreement_version_id
 * @property int|null $agreement_party_id
 * @property string $role
 * @property string|null $recipient_name
 * @property string|null $recipient_contact
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $responded_at
 * @property Carbon|null $revoked_at
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Agreement|null $agreement
 * @property-read AgreementVersion|null $version
 * @property-read AgreementParty|null $party
 * @property-read User|null $creator
 */
final class AgreementInvitation extends Model
{
    protected $fillable = [
        'agreement_id',
        'agreement_version_id',
        'agreement_party_id',
        'role',
        'recipient_name',
        'recipient_contact',
        'token_hash',
        'expires_at',
        'responded_at',
        'revoked_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Agreement, $this> */
    public function agreement(): BelongsTo
    {
        return $this->belongsTo(Agreement::class);
    }

    /** @return BelongsTo<AgreementVersion, $this> */
    public function version(): BelongsTo
    {
        return $this->belongsTo(AgreementVersion::class, 'agreement_version_id');
    }

    /** @return BelongsTo<AgreementParty, $this> */
    public function party(): BelongsTo
    {
        return $this->belongsTo(AgreementParty::class, 'agreement_party_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
