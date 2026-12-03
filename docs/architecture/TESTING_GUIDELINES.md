# Testing and Quality Guidelines

**Project:** WadaNote  
**Architecture:** Modular Monolith  
**Testing Framework:** Pest  
**Status:** Development Guideline

## 1. Purpose

This document defines how WadaNote code is tested, reviewed and checked before integration.

The goal is to catch defects early, protect business rules and maintain code quality without unnecessary testing overhead.

**Core principles:**

- Test business behavior, not implementation details.
- Prioritize financial correctness and data integrity.
- Test important workflows from beginning to end.
- Enforce module boundaries through architecture tests.
- Automate repeatable quality checks.
- Keep tests understandable and maintainable.

## 2. Testing Framework

Use **Pest** as the primary testing framework for WadaNote.

- Write tests using Pest syntax.
- Use Pest's Laravel integration.
- Use Pest for unit, feature, integration and architecture tests.
- Use Laravel's database testing utilities and factories.
- Keep tests readable and focused on business behavior.
- Do not write new tests using traditional PHPUnit class-based syntax unless a specific compatibility requirement justifies it.

Pest is built on PHPUnit, so Laravel's testing capabilities and underlying PHPUnit assertions remain available.

### Running tests

Run the complete test suite:

```bash
./vendor/bin/pest
```

Run a specific test:

```bash
./vendor/bin/pest --filter="agreement can be accepted"
```

Run a specific test file:

```bash
./vendor/bin/pest app/Modules/Agreements/Tests/Feature/AcceptAgreementTest.php
```

## 3. Test Organization

Keep module-specific tests with their owning modules.

```text
app/
└── Modules/
    ├── Agreements/
    │   └── Tests/
    │       ├── Feature/
    │       └── Unit/
    │
    ├── Repayments/
    │   └── Tests/
    │       ├── Feature/
    │       └── Unit/
    │
    ├── AI/
    │   └── Tests/
    │
    └── Reminders/
        └── Tests/

tests/
├── Feature/
├── Unit/
└── Architecture/
```

### Test responsibilities

- Module tests cover behavior owned by that module.
- Application-level tests cover complete workflows involving multiple modules.
- Architecture tests enforce module boundaries and dependency rules.

Module tests are discovered automatically: PHPUnit scans `app/Modules` recursively for `*Test.php` files (see `phpunit.xml`). Adding a new module requires no test-runner configuration — place tests under `app/Modules/{Module}/Tests/` and they run.

Do not duplicate the same test in multiple locations without a specific reason.

## 4. Types of Tests

### Unit tests

Test isolated business rules or calculations without requiring the full application.

Examples:

- Money calculations.
- Outstanding balance calculations.
- Agreement version rules.
- Repayment amount validation.
- Date and due-date calculations.
- State transition rules.

Unit tests should be fast and focused.

Example:

```php
<?php

use App\Modules\Repayments\Actions\CalculateOutstandingBalance;

it('calculates the outstanding balance correctly', function () {
    $balance = CalculateOutstandingBalance::calculate(
        agreedAmount: 5_000_000,
        confirmedRepayments: 1_500_000,
    );

    expect($balance)->toBe(3_500_000);
});
```

The example illustrates the testing style; the actual method signature should follow the implemented class.

### Feature tests

Test application behavior through Laravel's framework facilities.

Examples:

- Creating an agreement.
- Borrower accepting an agreement.
- Borrower disputing an agreement.
- Proposing and accepting a revision.
- Recording a repayment.
- Confirming a repayment.
- Reversing a repayment.
- Generating reminder schedules.

Feature tests should verify database changes, authorization, responses and important side effects.

### Integration tests

Test interactions between components that must work together.

Examples:

- Agreement acceptance and acknowledgement persistence.
- Repayment confirmation and agreement settlement.
- Event dispatch and listener behavior.
- Module contract communication.
- Queue job execution.

Use real application components when their interaction is what needs verification.

## 5. Financial and Domain Testing

Financial operations receive higher testing priority because incorrect calculations or state transitions can damage user trust.

### Money calculations

Test:

- Correct minor-unit calculations.
- Correct currency handling.
- No floating-point arithmetic.
- Zero and negative amount handling.
- Amount boundary validation.

### Repayments

Test:

- Partial repayments.
- Multiple confirmed repayments.
- Pending repayments do not reduce the balance.
- Disputed repayments do not reduce the balance.
- Confirmed repayments reduce the balance correctly.
- Reversed repayments restore the outstanding balance correctly.
- Duplicate confirmation does not apply a repayment twice.
- Overpayment is rejected unless explicitly supported.

### Agreements

Test:

- Initial version creation.
- Accepted versions remain unchanged.
- New revisions create new versions.
- Rejected revisions do not replace accepted terms.
- Expired proposals cannot be accepted.
- Acknowledgements refer to the correct version.
- Witness confirmations refer to the correct version.

### Settlement

Test:

- Fully repaid agreements can become settled.
- Outstanding balances cannot become incorrectly negative.
- Reversing a repayment follows the defined settlement lifecycle rules.

Test both successful and unsuccessful scenarios.

## 6. Authorization and Security Testing

Test authorization at the application boundary.

Examples:

- Only authorized parties can access an agreement.
- Borrowers cannot act as lenders.
- Unrelated users cannot access private agreement records.
- Invitation tokens cannot be used outside their intended permissions.
- Expired or invalid tokens are rejected.
- Unauthorized users cannot confirm repayments.
- Witnesses can only perform their permitted actions.

Never assume that hiding a frontend button provides authorization.

## 7. Database and Transaction Testing

Test database behavior where correctness depends on persistence.

Examples:

- Unique constraints.
- Foreign key constraints.
- Required fields.
- Transaction rollback.
- Atomic state changes.
- Duplicate request prevention.
- Record ownership.

Use Laravel's `RefreshDatabase` trait where appropriate.

Example:

```php
<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);
```

For important financial operations, verify that failed operations do not leave partially updated records.

### MySQL-specific testing

SQLite is useful for fast tests, but it does not behave identically to MySQL.

Use a dedicated MySQL test database for tests involving:

- Pessimistic locking.
- Concurrent financial operations.
- Database-specific constraints.
- MySQL-specific queries.
- Production migration compatibility.

Never run automated tests against production data.

## 8. Concurrency and Idempotency Testing

Test important operations that may receive duplicate or concurrent requests.

Examples:

- Two requests attempting to confirm the same repayment.
- Two requests attempting to accept competing revisions.
- Duplicate invitation acceptance.
- Duplicate event processing.
- Repeated repayment reversal requests.

Verify that:

- Financial records are not duplicated.
- Invalid state transitions are rejected.
- Database constraints protect important invariants.
- Outstanding balances remain correct.
- Retried operations do not repeat completed financial effects.

Use MySQL-backed integration tests for database locking behavior. Do not assume a normal sequential test proves concurrency safety.

## 9. Module Boundary Testing

Use **Pest Architecture Testing** to protect the modular monolith structure.

Enforce these rules:

1. Modules cannot directly import another module's internal Eloquent models.
2. Modules cannot bypass another module's public contracts to perform business operations.
3. Module-owned tables are modified only by their owning module.
4. Cross-module dependencies must be explicit.
5. Shared code must not contain unrelated module-specific business logic.

Example architecture test:

```php
<?php

arch('application uses strict types')
    ->expect('App')
    ->toUseStrictTypes();
```

Architecture tests should enforce meaningful project rules rather than impose arbitrary restrictions.

Do not introduce a separate architecture-testing framework initially.

## 10. Events and Queued Jobs

Test important event and job behavior.

Examples:

- Events are dispatched after successful database commits.
- Events are not dispatched when their transaction rolls back.
- Listeners handle duplicate delivery safely.
- Jobs handle expected failures.
- Retryable jobs do not duplicate business operations.
- Notification jobs do not send reminders for settled agreements.

Use Laravel's `Event::fake()`, `Queue::fake()` and related testing utilities when verifying dispatch behavior.

Also test important listeners and job handlers independently where practical.

## 11. External Services and AI Testing

External services must not make ordinary automated tests dependent on network availability.

### AI

- Test prompt construction where it contains important application logic.
- Test structured output validation.
- Test malformed AI responses.
- Test missing or unexpected fields.
- Test that AI output cannot directly approve agreements or confirm repayments.
- Fake provider responses in automated tests.

### Notification providers

- Fake or mock external delivery.
- Test delivery success and failure handling.
- Test retry behavior.
- Test duplicate delivery protection.

Use dedicated integration tests when actual provider behavior must be verified.

Never use production credentials or send real financial notifications during ordinary automated tests.

## 12. Test Data and Factories

Use factories to create consistent test records.

Rules:

- Keep factories with their owning module.
- Use meaningful default states.
- Create explicit factory states for important scenarios.
- Avoid unnecessarily complicated factories.
- Avoid relying on random values for critical financial assertions.
- Keep test data understandable.

Example:

```php
Agreement::factory()->create([
    'status' => 'accepted',
    'amount' => 5_000_000,
    'currency' => 'PKR',
]);
```

Use explicit values when the expected result depends on the data.

## 13. Code Quality Tools

Use the following tools when installed and configured.

| Tool                      | Responsibility                     |
| ------------------------- | ---------------------------------- |
| Pest                      | Automated testing                  |
| Laravel Pint              | PHP formatting                     |
| PHPStan                   | Static analysis                    |
| Larastan                  | Laravel-aware static analysis      |
| ESLint-equivalent         | Vite+ linting (`npm run check`)    |
| Prettier-equivalent       | Vite+ formatting (`npm run check`) |
| Vue TypeScript checker    | `vue-tsc` (`npm run types:check`)  |
| Frontend production build | Vite (`npm run build`)             |

Do not install every tool immediately just to satisfy this document. Configure tools appropriate to the actual project stack.

### Formatting

Check PHP formatting:

```bash
./vendor/bin/pint --test
```

### Static analysis

Run the configured PHPStan or Larastan command.

Static analysis should progressively cover application code, including module boundaries and important business logic.

Do not suppress errors without understanding their cause.

## 14. Continuous Integration

Automate quality checks using the project's CI pipeline.

A pull request should run applicable checks before merging.

Recommended sequence:

1. Install dependencies.
2. Validate Composer configuration.
3. Check PHP formatting.
4. Run static analysis.
5. Run `npm run check` for frontend linting and formatting.
6. Run `npm run types:check` for frontend type checking.
7. Run automated Pest tests.
8. Run `npm run build` for the frontend production build.

A failed required check should block merging.

Use the same commands locally and in CI whenever practical.

Do not introduce separate scripts that perform conflicting versions of the same check.

## 15. Test Coverage

Code coverage is useful for identifying untested areas, but it is not proof of correctness.

Rules:

- Do not enforce an arbitrary project-wide coverage percentage initially.
- Prioritize tests for financial calculations and critical workflows.
- Add tests when fixing bugs.
- Focus on meaningful assertions rather than executing lines solely to increase coverage.
- Review uncovered critical business paths.

A smaller suite of meaningful tests is better than a large suite of tests that verifies implementation details without protecting behavior.

## 16. Pull Request Quality Checklist

Before merging a change:

- [ ] The implementation follows module boundaries.
- [ ] Existing behavior has not been unintentionally broken.
- [ ] Important business rules have tests.
- [ ] Financial operations have appropriate validation and consistency checks.
- [ ] Authorization is tested where applicable.
- [ ] Database changes include appropriate migrations and constraints.
- [ ] Duplicate requests and retries are considered where relevant.
- [ ] Formatting checks pass.
- [ ] Static analysis passes.
- [ ] Relevant Pest tests pass.
- [ ] Documentation is updated when necessary.

Not every change needs every test category. Apply the checks relevant to the changed functionality.

## 17. What We Will Not Introduce Initially

Avoid unnecessary testing infrastructure.

WadaNote will not introduce these by default:

- Mandatory 80% or 100% project-wide coverage.
- A separate testing database server for every developer.
- Excessive mocking of internal classes.
- Browser end-to-end tests for every small feature.
- Mutation testing as a mandatory CI check.
- Multiple overlapping static-analysis tools.
- Complex architecture-testing frameworks without a demonstrated need.

These can be reconsidered when project size or risk justifies them.

## 18. References

- [Pest Documentation](https://pestphp.com/docs/installation)
- [Pest Architecture Testing](https://pestphp.com/docs/arch-testing)
- [Pest Test Configuration](https://pestphp.com/docs/configuring-tests)
- [Laravel Testing Documentation](https://laravel.com/docs/13.x/testing)
- [Laravel Database Testing](https://laravel.com/docs/13.x/database-testing)
- [Laravel Mocking](https://laravel.com/docs/13.x/mocking)
- [PHPStan Documentation](https://phpstan.org/user-guide/getting-started)
- [Laravel Pint Documentation](https://laravel.com/docs/13.x/pint)

These references provide implementation guidance. WadaNote's project-specific testing requirements take precedence.

## Final Principles

1. Use Pest as the testing framework.
2. Test business behavior rather than implementation details.
3. Prioritize financial correctness and historical integrity.
4. Use feature tests for important application workflows.
5. Use unit tests for isolated business rules.
6. Test module boundaries explicitly.
7. Verify concurrency and idempotency for critical operations.
8. Automate formatting, static analysis and tests.
9. Keep testing infrastructure proportional to project complexity.

**The purpose of testing is to give us confidence that WadaNote behaves correctly, especially when financial operations fail, requests are repeated or users act concurrently.**
