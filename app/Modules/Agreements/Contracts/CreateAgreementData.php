<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Contracts;

use Illuminate\Validation\ValidationException;

final readonly class CreateAgreementData
{
    public function __construct(
        public int $amount,
        public string $currency,
        public ?string $dueDate,
        public ?string $repaymentTerms,
        public ?int $borrowerUserId,
        public ?string $borrowerName,
        public ?string $borrowerContact,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            amount: self::integer($data['amount'] ?? null),
            currency: strtoupper(trim((string) ($data['currency'] ?? ''))),
            dueDate: self::date($data['due_date'] ?? null),
            repaymentTerms: self::nullableString($data['repayment_terms'] ?? null),
            borrowerUserId: self::nullableInteger($data['borrower_user_id'] ?? null),
            borrowerName: self::nullableString($data['borrower_name'] ?? null),
            borrowerContact: self::nullableString($data['borrower_contact'] ?? null),
        );
    }

    private static function integer(mixed $value): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? 0 : $int;
    }

    private static function nullableInteger(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? null : $int;
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        return $string === '' ? null : $string;
    }

    private static function date(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_string($value)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1
        ) {
            throw ValidationException::withMessages([
                'due_date' => 'The due date must be a valid date in Y-m-d format.',
            ]);
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        if (! checkdate($month, $day, $year)) {
            throw ValidationException::withMessages([
                'due_date' => 'The due date must be a valid date in Y-m-d format.',
            ]);
        }

        return $value;
    }
}
