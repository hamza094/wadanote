<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Agreements\Models\Agreement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('stores an agreement for an authenticated user', function () {
    $lender = User::factory()->create();
    $borrower = User::factory()->create();

    $response = $this->actingAs($lender)->post(route('agreements.store'), [
        'amount' => 2_500_000,
        'currency' => 'PKR',
        'due_date' => '2027-01-31',
        'repayment_terms' => 'Pay in two installments',
        'borrower_user_id' => $borrower->id,
    ]);

    $response->assertRedirect(route('dashboard', ['agreement' => Agreement::query()->sole()->id]));

    $agreement = Agreement::query()->sole();

    expect($agreement->created_by)->toBe($lender->id)
        ->and($agreement->parties)->toHaveCount(2)
        ->and($agreement->currentVersion->amount)->toBe(2_500_000);
});

it('stores an agreement with a guest borrower', function () {
    $lender = User::factory()->create();

    $this->actingAs($lender)->post(route('agreements.store'), [
        'amount' => 100_000,
        'currency' => 'usd',
        'borrower_name' => 'Fatima Bibi',
        'borrower_contact' => '03001234567',
    ])->assertRedirect();

    $agreement = Agreement::query()->sole();

    expect($agreement->currentVersion->currency)->toBe('USD')
        ->and($agreement->parties()->whereNull('user_id')->sole()->name)->toBe('Fatima Bibi');
});

it('rejects guests without authentication', function () {
    $this->post(route('agreements.store'), [
        'amount' => 100_000,
        'currency' => 'PKR',
        'borrower_name' => 'Someone',
    ])->assertRedirect(route('login'));
});

it('validates the request payload', function () {
    $lender = User::factory()->create();

    $this->actingAs($lender)->post(route('agreements.store'), [
        'amount' => 0,
        'currency' => 'INVALID',
        'borrower_name' => null,
    ])->assertSessionHasErrors(['amount', 'currency', 'borrower_name']);
});
