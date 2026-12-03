<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Agreements\Actions\CreateAgreement;
use App\Modules\Agreements\Contracts\CreateAgreementData;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Agreements\Enums\AgreementVersionStatus;
use App\Modules\Agreements\Enums\PartyRole;
use App\Modules\Agreements\Models\Agreement;
use App\Modules\Agreements\Models\AgreementParty;
use App\Modules\Agreements\Models\AgreementVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/**
 * @param  array{amount?: int, currency?: string, due_date?: string|null, repayment_terms?: string|null, borrower_user_id?: int|null, borrower_name?: string|null, borrower_contact?: string|null}  $overrides
 * @return array{amount: int, currency: string, due_date: string|null, repayment_terms: string|null, borrower_user_id: int|null, borrower_name: string|null, borrower_contact: string|null}
 */
function agreementData(array $overrides = []): array
{
    return [
        'amount' => $overrides['amount'] ?? 5_000_000,
        'currency' => $overrides['currency'] ?? 'PKR',
        'due_date' => array_key_exists('due_date', $overrides) ? $overrides['due_date'] : '2026-12-31',
        'repayment_terms' => $overrides['repayment_terms'] ?? 'Monthly installments',
        'borrower_user_id' => $overrides['borrower_user_id'] ?? null,
        'borrower_name' => array_key_exists('borrower_name', $overrides) ? $overrides['borrower_name'] : 'Ali Guest',
        'borrower_contact' => array_key_exists('borrower_contact', $overrides) ? $overrides['borrower_contact'] : '+923001234567',
    ];
}

/**
 * @param  array{amount?: int, currency?: string, due_date?: string|null, repayment_terms?: string|null, borrower_user_id?: int|null, borrower_name?: string|null, borrower_contact?: string|null}  $overrides
 */
function createAgreement(User $lender, array $overrides = []): Agreement
{
    return app(CreateAgreement::class)->handle(
        $lender,
        CreateAgreementData::fromArray(agreementData($overrides)),
    );
}

it('creates an agreement with initial version and parties', function () {
    $lender = User::factory()->create();
    $borrower = User::factory()->create();

    $agreement = createAgreement($lender, [
        'borrower_user_id' => $borrower->id,
        'borrower_name' => null,
        'borrower_contact' => null,
    ]);

    expect($agreement->status)->toBe(AgreementStatus::Draft)
        ->and($agreement->created_by)->toBe($lender->id)
        ->and($agreement->current_version_id)->not->toBeNull();

    $version = $agreement->currentVersion;

    expect($version)->not->toBeNull()
        ->and($version->version_number)->toBe(1)
        ->and($version->amount)->toBe(5_000_000)
        ->and($version->currency)->toBe('PKR')
        ->and($version->status)->toBe(AgreementVersionStatus::Proposed)
        ->and($version->due_date->toDateString())->toBe('2026-12-31');

    expect($agreement->parties)->toHaveCount(2);

    $lenderParty = $agreement->parties->firstWhere('role', PartyRole::Lender);
    $borrowerParty = $agreement->parties->firstWhere('role', PartyRole::Borrower);

    expect($lenderParty->user_id)->toBe($lender->id)
        ->and($borrowerParty->user_id)->toBe($borrower->id);
});

it('creates an agreement with a guest borrower', function () {
    $lender = User::factory()->create();

    $agreement = createAgreement($lender);

    $borrowerParty = $agreement->parties->firstWhere('role', PartyRole::Borrower);

    expect($borrowerParty->user_id)->toBeNull()
        ->and($borrowerParty->name)->toBe('Ali Guest')
        ->and($borrowerParty->contact)->toBe('+923001234567');
});

it('rejects when the borrower is the lender', function () {
    $lender = User::factory()->create();

    createAgreement($lender, [
        'borrower_user_id' => $lender->id,
        'borrower_name' => null,
    ]);
})->throws(ValidationException::class);

it('rejects a guest borrower duplicating the lender identity', function () {
    $lender = User::factory()->create([
        'name' => 'Same Person',
        'email' => 'same@example.com',
    ]);

    createAgreement($lender, [
        'borrower_name' => 'Same Person',
        'borrower_contact' => 'same@example.com',
    ]);
})->throws(ValidationException::class);

it('rejects invalid input', function (array $overrides) {
    $lender = User::factory()->create();

    createAgreement($lender, $overrides);
})->with([
    'zero amount' => [['amount' => 0]],
    'negative amount' => [['amount' => -100]],
    'unsupported currency' => [['currency' => 'XXX']],
    'invalid due date' => [['due_date' => '2026-02-30']],
    'missing borrower' => [['borrower_name' => null, 'borrower_contact' => null]],
    'borrower user and guest name' => [['borrower_user_id' => 999, 'borrower_name' => 'Conflict']],
    'nonexistent borrower user' => [['borrower_user_id' => 999999, 'borrower_name' => null]],
])->throws(ValidationException::class);

it('stores lowercase currency as uppercase', function () {
    $lender = User::factory()->create();

    $agreement = createAgreement($lender, [
        'currency' => 'pkr',
    ]);

    expect($agreement->currentVersion->currency)->toBe('PKR');
});

it('rolls back all records when creation fails mid-transaction', function () {
    $lender = User::factory()->create();

    AgreementVersion::creating(function () {
        throw new RuntimeException('Simulated failure');
    });

    $failed = false;

    try {
        createAgreement($lender);
    } catch (RuntimeException) {
        $failed = true;
    } finally {
        AgreementVersion::flushEventListeners();
    }

    expect($failed)->toBeTrue()
        ->and(Agreement::query()->count())->toBe(0)
        ->and(AgreementVersion::query()->count())->toBe(0)
        ->and(AgreementParty::query()->count())->toBe(0);
});
