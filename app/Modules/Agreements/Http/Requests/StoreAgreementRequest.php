<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('currency')) {
            $this->merge(['currency' => strtoupper((string) $this->input('currency'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => [
                'required',
                'string',
                'size:3',
                Rule::in(config('wadannotes.supported_currencies', [])),
            ],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'repayment_terms' => ['nullable', 'string', 'max:5000'],
            'borrower_user_id' => [
                'nullable',
                'integer',
                'exists:users,id',
                'prohibits:borrower_name',
            ],
            'borrower_name' => [
                'nullable',
                'string',
                'max:255',
                'required_without:borrower_user_id',
            ],
            'borrower_contact' => ['nullable', 'string', 'max:255'],
        ];
    }
}
