<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Actions;

use App\Models\User;
use App\Modules\Agreements\Contracts\CreateAgreementData;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Agreements\Enums\AgreementVersionStatus;
use App\Modules\Agreements\Enums\PartyRole;
use App\Modules\Agreements\Models\Agreement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateAgreement
{
    /**
     * @throws ValidationException
     */
    public function handle(User $lender, CreateAgreementData $data): Agreement
    {
        return DB::transaction(function () use ($lender, $data): Agreement {
            $currency = $this->supportedCurrency($data->currency);
            $this->ensurePositiveAmount($data->amount);
            [$lenderParty, $borrowerParty] = [
                $this->partyAttributes($lender->id, PartyRole::Lender, $lender->name, $lender->email),
                $this->borrowerParty($lender, $data),
            ];

            $this->ensureDistinctParties($lenderParty, $borrowerParty);

            $agreement = Agreement::create([
                'created_by' => $lender->id,
                'status' => AgreementStatus::Draft,
            ]);

            $version = $agreement->versions()->create([
                'version_number' => 1,
                'amount' => $data->amount,
                'currency' => $currency,
                'due_date' => $data->dueDate,
                'repayment_terms' => $data->repaymentTerms,
                'status' => AgreementVersionStatus::Proposed,
            ]);

            $agreement->currentVersion()->associate($version)->save();

            $agreement->parties()->createMany([$lenderParty, $borrowerParty]);

            return $agreement->load(['currentVersion', 'parties']);
        });
    }

    /**
     * @return array{user_id: int|null, role: PartyRole, name: string|null, contact: string|null}
     */
    private function partyAttributes(?int $userId, PartyRole $role, ?string $name, ?string $contact): array
    {
        return [
            'user_id' => $userId,
            'role' => $role,
            'name' => $name,
            'contact' => $contact,
        ];
    }

    /**
     * @return array{user_id: int|null, role: PartyRole, name: string|null, contact: string|null}
     */
    private function borrowerParty(User $lender, CreateAgreementData $data): array
    {
        if ($data->borrowerUserId !== null && $data->borrowerName !== null) {
            throw ValidationException::withMessages([
                'borrower' => 'Provide either a registered borrower or a guest name, not both.',
            ]);
        }

        if ($data->borrowerUserId !== null) {
            $borrower = User::find($data->borrowerUserId);

            if ($borrower === null) {
                throw ValidationException::withMessages([
                    'borrower_user_id' => 'The selected borrower does not exist.',
                ]);
            }

            if ($borrower->is($lender)) {
                throw ValidationException::withMessages([
                    'borrower_user_id' => 'The lender cannot be the borrower.',
                ]);
            }

            return $this->partyAttributes($borrower->id, PartyRole::Borrower, $borrower->name, $borrower->email);
        }

        if ($data->borrowerName === null) {
            throw ValidationException::withMessages([
                'borrower' => 'A borrower is required: provide a user ID or a guest name.',
            ]);
        }

        return $this->partyAttributes(null, PartyRole::Borrower, $data->borrowerName, $data->borrowerContact);
    }

    /**
     * @param  array{user_id: int|null, role: PartyRole, name: string|null, contact: string|null}  $lenderParty
     * @param  array{user_id: int|null, role: PartyRole, name: string|null, contact: string|null}  $borrowerParty
     */
    private function ensureDistinctParties(array $lenderParty, array $borrowerParty): void
    {
        $isSamePerson = $borrowerParty['user_id'] !== null
            ? $borrowerParty['user_id'] === $lenderParty['user_id']
            : $this->partyProfileKey($borrowerParty) === $this->partyProfileKey($lenderParty);

        if ($isSamePerson) {
            throw ValidationException::withMessages([
                'borrower' => 'The borrower must be a different person than the lender.',
            ]);
        }
    }

    /**
     * @param  array{user_id: int|null, role: PartyRole, name: string|null, contact: string|null}  $party
     */
    private function partyProfileKey(array $party): string
    {
        return mb_strtolower((string) $party['name'])
            .'|'.mb_strtolower((string) $party['contact']);
    }

    private function supportedCurrency(string $currency): string
    {
        $supported = config('wadannotes.supported_currencies', []);

        if (! is_array($supported) || ! in_array($currency, $supported, true)) {
            throw ValidationException::withMessages([
                'currency' => 'The selected currency is not supported.',
            ]);
        }

        return $currency;
    }

    private function ensurePositiveAmount(int $amount): void
    {
        if ($amount < 1) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be a positive integer in minor units.',
            ]);
        }
    }
}
