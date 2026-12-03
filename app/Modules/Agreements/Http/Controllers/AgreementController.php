<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Agreements\Actions\CreateAgreement;
use App\Modules\Agreements\Contracts\CreateAgreementData;
use App\Modules\Agreements\Http\Requests\StoreAgreementRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class AgreementController extends Controller
{
    public function store(
        StoreAgreementRequest $request,
        CreateAgreement $createAgreement,
    ): RedirectResponse {
        $agreement = $createAgreement->handle(
            $request->user(),
            CreateAgreementData::fromArray($request->validated()),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Agreement created.'),
        ]);

        return to_route('dashboard', ['agreement' => $agreement->id]);
    }
}
