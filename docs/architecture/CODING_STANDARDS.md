# Coding Standards

**Project:** WadaNote  
**Architecture:** Modular Monolith  
**Status:** Development Guideline

## 1. Purpose

This document defines the coding conventions and implementation practices used throughout WadaNote.

The goal is to produce readable, maintainable and consistent code without unnecessary abstractions.

**Core principles:**

- Follow Laravel conventions.
- Write explicit and type-safe PHP.
- Keep classes focused on clear responsibilities.
- Prefer simple implementations over unnecessary abstractions.
- Make business operations easy to understand and test.
- Maintain consistency across modules.

## 2. PHP Standards

### General rules

- Use the PHP version supported by the project's Composer configuration.
- Use `declare(strict_types=1);` in new PHP files.
- Follow PSR-4 autoloading and namespace conventions.
- Use PHP type declarations wherever practical.
- Declare return types for methods and functions.
- Declare property types where possible.
- Use constructor property promotion when it improves readability.
- Prefer `readonly` properties when mutation is not required.
- Avoid unnecessary PHPDoc when native types already express the information.

Example:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Actions;

use App\Modules\Agreements\Models\Agreement;

final class CreateAgreement
{
    public function handle(array $data): Agreement
    {
        return Agreement::query()->create($data);
    }
}
```

### Naming conventions

| Element          | Convention         | Example            |
| ---------------- | ------------------ | ------------------ |
| Classes          | PascalCase         | `CreateAgreement`  |
| Methods          | camelCase          | `acceptAgreement`  |
| Variables        | camelCase          | `$agreementAmount` |
| Constants        | UPPER_SNAKE_CASE   | `MAX_ATTEMPTS`     |
| Database tables  | snake_case, plural | `agreements`       |
| Database columns | snake_case         | `due_date`         |
| Enum cases       | PascalCase         | `Accepted`         |

Use descriptive names that communicate intent. Avoid unclear abbreviations.

## 3. Code Style and Formatting

Use Laravel Pint with its default Laravel preset.

```bash
./vendor/bin/pint
```

Check formatting without modifying files:

```bash
./vendor/bin/pint --test
```

Rules:

- Use consistent indentation and formatting.
- Use braces for control structures.
- Avoid excessively long methods.
- Avoid deeply nested conditionals.
- Prefer early returns when they improve readability.
- Remove unused imports and variables.
- Avoid unnecessary comments that repeat what the code already says.

Pint is the project's formatting authority. Do not introduce a second formatter with conflicting rules.

## 4. Classes and Responsibilities

Every class should have a clear responsibility.

Prefer small, focused classes over large classes that handle unrelated operations.

Examples:

- Actions coordinate application operations.
- Models represent persisted business data.
- Form Requests validate incoming HTTP input.
- Policies handle authorization decisions.
- Events communicate completed business facts.
- Jobs handle work that should run asynchronously.
- DTOs carry structured data across defined boundaries.

Do not introduce interfaces, base classes, traits or services without a clear reason.

## 5. Actions

Actions represent meaningful application operations.

Examples:

```text
Agreements/
└── Actions/
    ├── CreateAgreement.php
    ├── AcceptAgreement.php
    └── ProposeRevision.php
```

Use a consistent `handle()` method for Actions.

Example:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Actions;

use App\Modules\Agreements\Models\Agreement;

final class AcceptAgreement
{
    public function handle(Agreement $agreement): Agreement
    {
        // Perform the acceptance workflow.

        return $agreement;
    }
}
```

Rules:

- One Action should represent one meaningful operation.
- Use descriptive names.
- Keep workflows focused.
- Use dependency injection for required collaborators.
- Accept typed inputs — models, scalars or DTOs — never untyped request arrays.
- Keep business invariants in the Action even when a Form Request already validates input shape; the Action must be safe for non-HTTP callers.
- Use database transactions when the operation requires atomic changes.
- Keep HTTP-specific responsibilities outside Actions.
- Do not create an Action for every trivial model operation.

## 6. Eloquent Models

Use Eloquent directly for persistence.

Rules:

- Keep models inside their owning module.
- Define explicit mass-assignment protection.
- Define appropriate casts.
- Use relationships for data owned by the same module.
- Keep model methods focused on model-related behavior.
- Avoid putting large application workflows inside models.
- Avoid unnecessary custom query builders and repositories.

Example:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use Illuminate\Database\Eloquent\Model;

final class Agreement extends Model
{
    protected $fillable = [
        'lender_id',
        'borrower_id',
        'amount',
        'currency',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }
}
```

Only allow fields that the application intentionally permits to be mass assigned. Never pass untrusted request input directly into unrestricted model creation.

## 7. Controllers and Form Requests

Controllers handle HTTP responsibilities and delegate business operations to Actions.

Controllers should not contain complex business logic.

Controllers map validated request data into the module's DTO before calling an Action:

```php
public function store(
    StoreAgreementRequest $request,
    CreateAgreement $action
): RedirectResponse {
    $agreement = $action->handle(
        $request->user(),
        CreateAgreementData::fromArray($request->validated()),
    );

    return redirect()->route(
        'agreements.show',
        $agreement
    );
}
```

### Form Requests

Use Form Requests for endpoint-specific validation.

Example:

```php
final class StoreAgreementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'borrower_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
        ];
    }
}
```

Rules:

- Validate all incoming input.
- Use validated data rather than the complete request payload.
- Keep authorization decisions explicit.
- Do not rely on frontend validation for backend security.
- Keep business invariants in the owning module, not only in Form Requests.
- Form Requests validate input shape only. When calling an Action, map validated data through the module's DTO (`DTO::fromArray($request->validated())`).

## 8. Dependency Injection

Use Laravel's service container and constructor or method injection.

Example:

```php
public function __construct(
    private readonly CreateAgreement $createAgreement,
) {}
```

Rules:

- Prefer automatic dependency resolution.
- Register explicit bindings when an interface or custom implementation requires them.
- Avoid resolving dependencies manually throughout application code.
- Do not create interfaces for every class.
- Avoid static service access when normal dependency injection is clearer.

## 9. DTOs and Data Transfer

### When to use a DTO

Create a DTO when **any** of these apply:

- An Action or public contract accepts structured input with more than a couple of fields (e.g., `CreateAgreementData`).
- Data crosses a module boundary — another module must not receive internal Eloquent models.
- Input needs normalization before use (case folding, trimming, null-if-empty, type coercion).
- The same data shape is produced or consumed in more than one place (HTTP request, job payload, event).

### When NOT to use a DTO

Do not create a DTO when:

- The input is one or two scalars or an existing model — pass them directly (`AcceptAgreement(Agreement $agreement, User $actor)`).
- The "DTO" would only rename an array without adding types, normalization or a boundary.
- It exists solely to mirror a model's attributes one-to-one.

Rule of thumb: a DTO earns its place when it makes an input **typed, normalized or boundary-safe**. If removing it loses nothing, don't create it.

### DTO conventions

- DTOs are `final readonly` classes with typed promoted properties.
- Provide a static `fromArray(array $data): self` constructor for transforming untrusted input. Normalization (case, trimming, null-if-empty, type coercion) belongs here, not in Actions or controllers.
- A DTO carries and transforms data only. It must not contain business rules or workflow logic.
- Place DTOs in the owning module's `Contracts/` directory when they define a module's public data shape.
- Actions must accept typed inputs — models, scalars or DTOs — never untyped request arrays. Form Requests map validated input through `DTO::fromArray($request->validated())` before calling an Action.
- Non-HTTP callers (jobs, console commands, other modules) construct the DTO directly, giving every entry point the same typed contract.

Rules:

- DTOs should have explicit types.
- Keep them focused on carrying data.
- Avoid exposing internal Eloquent models through public module contracts.
- Do not use DTOs merely to rename an existing array without providing meaningful value.

## 10. Enums and Constants

Use PHP enums for finite sets of business states.

Example:

```php
enum AgreementStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Disputed = 'disputed';
    case Settled = 'settled';
}
```

Rules:

- Prefer backed enums when values are persisted.
- Keep enums inside the module that owns the concept.
- Avoid scattering status strings throughout the application.
- Do not create enums for values that are not genuinely finite or meaningful.

## 11. Exceptions and Error Handling

Handle expected business failures explicitly.

Examples:

- Agreement cannot be accepted.
- Revision has expired.
- Repayment has already been confirmed.
- Agreement is already settled.

Rules:

- Use meaningful exception names when a business operation needs to communicate a specific failure.
- Do not silently ignore unexpected exceptions.
- Do not expose internal exception details to users.
- Avoid broad exception handling that hides programming errors.
- Let Laravel's exception handling manage unexpected failures.

## 12. Events and Jobs

Use Laravel Events for completed facts and Jobs for asynchronous work.

Rules:

- Event names should describe something that happened.
- Jobs should represent meaningful background operations.
- Keep jobs focused.
- Make retryable jobs safe against duplicate execution.
- Avoid putting large business workflows directly inside event listeners.
- Follow the module ownership and communication rules in `MODULE_BOUNDARIES.md`.

## 13. Frontend Coding Standards

WadaNote uses Vue 3, Inertia.js, TypeScript, Tailwind CSS 4 and shadcn-vue, following the installed Laravel Vue starter kit conventions.

### Components

- Use Vue 3 Composition API with `<script setup lang="ts">`.
- Keep components focused on a single responsibility.
- Type props and emits explicitly.
- Keep feature-specific components close to their feature; place genuinely reusable components in `components/`.
- Use `components/ui/` shadcn-vue primitives for common UI elements. New primitives may be added with the shadcn-vue CLI, and existing ones may be customized when necessary.
- Merge conditional classes with `cn()` from `lib/utils`.

### TypeScript

- Write all new frontend code in TypeScript.
- `npm run types:check` (vue-tsc) must pass.
- Place shared TypeScript types in `types/`.
- Wayfinder generates type-safe route and form helpers under `routes/`, `actions/` and `wayfinder/`. These directories are generated and must never be edited manually.

### Pages, layouts and navigation

- Inertia pages live in `pages/`, organized by feature (`agreements/`, `repayments/`, etc.).
- Page layouts are assigned by page-name prefix in `resources/js/app.ts` (`auth/` uses AuthLayout, `settings/` uses AppLayout with SettingsLayout, everything else uses AppLayout). Do not assign layouts manually unless a page genuinely needs an exception.
- Use Wayfinder functions for navigation and URLs instead of hardcoded paths.
- Use Inertia `Link` for internal navigation.

### Forms and validation

- Use Inertia's `useForm()` for form submissions.
- Display server-side validation errors through the shared `InputError` component or equivalent error display.
- Laravel Form Requests are the source of truth for validation. Frontend validation may improve user experience but must never replace or contradict backend rules.

### State and data flow

- Do not introduce Pinia or another global state library unless a concrete requirement justifies it.
- Use Inertia page props as the primary data source.
- Use composables for reusable frontend logic.
- Backend controllers return Inertia page props; keep business rules and authorization in Laravel.

### Styling

- Use Tailwind CSS 4 utility classes.
- Follow the existing design tokens and theme, including light/dark appearance via `useAppearance`.
- Build mobile-first responsive layouts.
- Use `cva` for component variants where the starter kit already does.

### Money and formatting

- Store and transmit money in integer minor units with an explicit currency.
- Never perform financial calculations with JavaScript floating-point numbers.
- Format amounts for display through a single shared helper using `Intl.NumberFormat`. Backend calculations remain authoritative.

### Internationalization

- The MVP UI is English-only. Defer i18n and Urdu/RTL implementation until a real requirement exists. Do not install an i18n package speculatively.

### Accessibility

- Use semantic HTML elements.
- Associate labels with inputs.
- Preserve visible focus states and keyboard navigation.
- Prefer shadcn-vue/reka-ui primitives, which provide accessible behavior, and add ARIA attributes where custom interactions require them.

### Quality checks

- `npm run check` — frontend linting and formatting (Vite+).
- `npm run types:check` — TypeScript type checking.
- `npm run build` — production build.
- Do not install Vitest, ESLint, Prettier, Pinia or other packages unless a concrete requirement justifies them.

## 14. Comments and Documentation

Write comments to explain why something is done when the reason is not obvious.

Rules:

- Avoid comments that simply repeat the code.
- Document complex business decisions.
- Document non-obvious workarounds.
- Use PHPDoc when it provides information native types cannot express.
- Keep public contracts and important operations understandable.

Update documentation when implementation changes affect established architectural rules.

## 15. General Development Rules

- Inspect existing code before implementing new functionality.
- Reuse existing project conventions.
- Avoid duplicate implementations.
- Do not introduce packages without a genuine requirement.
- Prefer Laravel's built-in functionality when sufficient.
- Keep changes focused on the requested task.
- Avoid unrelated refactoring.
- Do not suppress static analysis errors without understanding them.
- Never weaken validation or authorization merely to make tests pass.

## 16. References

- [PHP-FIG — PSR-12 Coding Style](https://www.php-fig.org/psr/psr-12/)
- [Laravel Pint Documentation](https://laravel.com/docs/pint)
- [Laravel Validation Documentation](https://laravel.com/docs/validation)
- [Laravel Service Container Documentation](https://laravel.com/docs/container)

Laravel Pint's Laravel preset is the project's formatting authority. PHP-FIG standards provide general PHP coding guidance.

These references support the conventions; WadaNote's documented rules take precedence where project-specific decisions are more explicit.

## Final Principle

**Write code that is easy to understand, maintain and test. Follow Laravel conventions, keep responsibilities clear, and introduce abstractions only when they solve a real problem.**
