# Database and Domain Guidelines

**Project:** WadaNote  
**Architecture:** Modular Monolith  
**Database:** MySQL  
**Status:** Development Guideline

## 1. Purpose

This document defines database design principles and domain rules for WadaNote.

WadaNote handles financial agreements and repayment records. Database design must preserve accurate financial information, agreement history and consistency when multiple operations happen concurrently.

**Core principles:**

- Preserve financial history.
- Never use floating-point numbers for money.
- Protect important business operations with database transactions.
- Enforce data integrity at the database level.
- Keep ownership of data within its business module.
- Prefer simple relational database designs over unnecessary abstractions.

## 2. Database Ownership

Each module owns its tables, models, migrations and database operations.

| Module     | Owned data                                                                                        |
| ---------- | ------------------------------------------------------------------------------------------------- |
| Agreements | Agreements, versions, parties, invitations, acknowledgements, revisions and witness confirmations |
| Repayments | Repayment records, confirmations and reversals                                                    |
| AI         | AI requests and usage records                                                                     |
| Reminders  | Reminder schedules, preferences and delivery records                                              |

Rules:

1. A module creates and modifies its own tables.
2. Other modules must not directly modify another module's data.
3. Cross-module operations use public contracts or events.
4. Database foreign keys may reference tables owned by other modules when referential integrity requires them.
5. Foreign keys do not grant permission to bypass module ownership.
6. Avoid cross-module Eloquent relationships that expose another module's internal models.

## 3. Database Naming Conventions

Follow Laravel and conventional relational database naming.

| Element      | Convention         | Example                   |
| ------------ | ------------------ | ------------------------- |
| Tables       | snake_case, plural | `agreements`              |
| Columns      | snake_case         | `due_date`                |
| Primary keys | `id`               | `id`                      |
| Foreign keys | `{model}_id`       | `agreement_id`            |
| Pivot tables | snake_case         | `agreement_parties`       |
| Indexes      | descriptive        | `agreements_status_index` |

Use appropriate database types:

- `BIGINT` for integer identifiers and monetary minor units where suitable.
- `VARCHAR` for bounded strings.
- `TEXT` for longer content.
- `DATE` for calendar dates.
- `DATETIME` or timestamps for recorded moments.
- `JSON` only for genuinely flexible structured data.

Use appropriate indexes for foreign keys, frequently queried columns and unique business constraints.

## 4. Primary Keys and Relationships

Follow Laravel's default primary key conventions unless a real requirement justifies another strategy.

Rules:

- Use primary keys on every persisted entity.
- Define foreign keys for important relationships.
- Add unique constraints for business identifiers that must be unique.
- Use indexes for common filtering and lookup operations.
- Avoid unnecessary polymorphic relationships.
- Avoid storing relationships as unvalidated JSON arrays.

For invitation and acknowledgement links, use secure tokens rather than exposing sequential database identifiers as authorization credentials.

## 5. Money and Currency

Financial amounts must never use PHP `float` or database `FLOAT` / `DOUBLE` columns.

### Storage convention

Store money as an integer in the currency's minor units, alongside an explicit currency code.

Example:

| Display amount | Stored amount | Currency |
| -------------- | ------------: | -------- |
| Rs 50,000.00   |     5,000,000 | PKR      |
| Rs 10,000.00   |     1,000,000 | PKR      |
| Rs 5,000.00    |       500,000 | PKR      |

The example assumes two decimal places for PKR.

### Rules

1. Store the currency explicitly with every authoritative financial amount.
2. Use integer minor units for calculations and persistence.
3. Never use floating-point arithmetic for financial calculations.
4. Do not assume every currency has two decimal places.
5. Use a consistent currency precision definition when converting between display amounts and stored units.
6. Validate amounts before persistence.
7. Reject unsupported currencies rather than silently interpreting them.

If a future requirement needs arbitrary decimal precision, evaluate an exact decimal representation and a suitable decimal arithmetic library instead of introducing floating-point calculations.

## 6. Agreements and Version History

An agreement represents a financial commitment between parties.

Its original amount and accepted terms must not be silently overwritten when the parties agree to a revision.

### Agreement

The `agreements` table represents the agreement's identity and current lifecycle state.

Possible fields include:

```text
agreements
----------
id
created_by
status
current_version_id
created_at
updated_at
```

### AgreementVersion

The `agreement_versions` table preserves each proposed or accepted set of terms.

Possible fields include:

```text
agreement_versions
------------------
id
agreement_id
version_number
amount
currency
due_date
repayment_terms
status
created_at
```

These are illustrative fields. The final schema should reflect the actual product requirements.

### Version rules

- Every new agreement begins with an initial version.
- Accepted versions must be immutable.
- A revision creates a new version instead of overwriting accepted terms.
- Rejected or expired proposals remain in history.
- The previous accepted version remains authoritative until the new version is accepted.
- A new accepted version becomes the current version.
- A witness confirmation must identify the exact version it confirms.
- Acknowledgements must identify the version being acknowledged.
- Currency cannot change once an agreement has been shared. Revisions may change the amount, due date and other terms, but must retain the agreement's currency.
- Changing currency requires creating a separate new agreement. The old agreement's remaining balance must be explicitly resolved by both parties.
- Keep the `currency` column on agreement versions for historical records, but its value must remain consistent across all versions of an agreement.

Use a version number unique within its agreement:

```text
UNIQUE (agreement_id, version_number)
```

Do not rely only on the current agreement status to reconstruct historical terms.

### Invitations

Borrowers and witnesses respond to agreements through invitations without creating an account. Invitations are owned by the Agreements module.

An invitation record should capture:

- The agreement and the specific agreement version it permits a response to.
- The intended recipient and their role (borrower or witness).
- A hash of the invitation token, never the plaintext token.
- An expiration time and a consumed or responded timestamp.
- Revocation state where required.

Invitation rules:

1. Reading an agreement through an invitation does not consume it.
2. Every response — acknowledgement, dispute, revision proposal or witness confirmation — consumes the invitation.
3. A new invitation is required whenever another response is needed, including a response to a new agreement version.
4. An invitation cannot be used to respond to an agreement version other than the one it was issued for.
5. Borrowers can respond without an account. Authenticated accounts are required for long-term access to agreements, repayment history and reminders.
6. Invitation lifetime defaults to 7 days and must be configurable.
7. Enforce uniqueness on invitation token hashes.

## 7. Repayments and Financial History

Repayments must be stored separately from agreements.

An agreement records the commitment. Repayment records describe money paid against that commitment.

Example:

```text
Agreement
---------
id: 15
agreed_amount: 50000
currency: PKR

Repayments
----------
id: 101
agreement_id: 15
amount: 10000
status: confirmed

id: 102
agreement_id: 15
amount: 5000
status: confirmed
```

Outstanding balance:

```text
Agreed amount:       Rs 50,000
Confirmed repayments: Rs 15,000
Outstanding balance: Rs 35,000
```

### Repayment rules

1. Never reduce the original agreement amount when a repayment occurs.
2. Store every repayment as a separate record.
3. Only confirmed repayments reduce the outstanding balance.
4. Reported, pending or disputed repayments do not reduce the confirmed balance.
5. Confirmed repayments must not be silently deleted or edited.
6. Corrections must preserve history through reversals or adjustments.
7. Each repayment must belong to the appropriate agreement.
8. A repayment must use the currency of the applicable agreement unless a separately designed conversion process is introduced.
9. All repayments and reversals must use the agreement's currency. Previous confirmed repayments continue to count toward the outstanding balance of a revised agreement.

### Reversals

A reversal is a separate repayment record that references the original repayment. It stores a positive amount and a distinct record type so it is never confused with a repayment.

Reversal rules:

1. Reversals are full-amount only. To correct a repayment, reverse the entire original repayment and record a new, correct repayment.
2. A reversal must reference a confirmed repayment.
3. A repayment can be reversed only once.
4. A reversal cannot itself be reversed.
5. The original repayment remains in the confirmed repayment total; the reversal offsets its effect. Do not exclude or modify the original record.
6. Every reversal must record a reason, the actor or source, and a timestamp.
7. Reversals must be protected against duplicate and concurrent requests, including a unique constraint on the reversed repayment reference.

Do not delete the original confirmed repayment.

A reversal must not be applied twice.

## 8. Outstanding Balance Calculation

The outstanding balance is derived from the active accepted agreement terms and valid confirmed repayment history.

Conceptually:

```text
Outstanding Balance =
    Active Accepted Agreement Amount
    - Confirmed Repayments
    + Confirmed Reversals
```

Confirmed repayments include repayments that were later reversed; each confirmed reversal adds its amount back. The original repayment is never removed from the confirmed total — the reversal offsets it. Excluding the original as well would count the correction twice.

For a simple full reversal:

```text
Agreed amount:             Rs 50,000
Confirmed repayments:     Rs 15,000
Confirmed reversal:       Rs  5,000
Outstanding balance:      Rs 40,000
```

A reversal can also reopen a settled agreement:

```text
Agreed amount:             Rs 50,000
Confirmed repayments:     Rs 50,000
Status before reversal:   settled
Confirmed reversal:       Rs 10,000
Outstanding balance:      Rs 10,000
```

Only valid financial records should contribute to the calculation.

### Important rules

- Never calculate the balance using pending repayments.
- Never use a stale cached balance for authoritative financial decisions.
- Do not update the agreement's original amount to reflect repayments.
- Prevent the confirmed repayment total from exceeding the applicable agreed amount unless a specifically supported business rule permits it.
- A fully repaid agreement can transition to settled according to its lifecycle rules.
- If a reversal creates a positive outstanding balance on a settled agreement, the remaining amount is shown as outstanding. The agreement's previous settled state must remain part of its recorded history.

Initially, calculate outstanding balances from repayment records rather than maintaining a separate mutable balance column.

If performance later requires a stored balance or projection, it must be treated as a derived value and kept consistent with the authoritative records.

## 9. Database Transactions

Use database transactions whenever a business operation requires multiple database changes to succeed or fail together.

Examples:

- Creating an agreement and its initial version.
- Accepting an agreement version and recording its acknowledgement.
- Confirming a repayment and updating related lifecycle state.
- Reversing a repayment and recording the reversal.

Example:

```php
use Illuminate\Support\Facades\DB;

DB::transaction(function (): void {
    // Perform related database changes.
});
```

Rules:

- Transactions belong to the module protecting the business invariant.
- Keep transactions as short as practical.
- Do not perform external API calls inside database transactions.
- Do not send notifications before the transaction commits.
- Dispatch dependent events after commit.
- Handle transaction failures explicitly.
- Use retry attempts for deadlocks where appropriate.

Laravel provides transaction handling and configurable deadlock retries. See the Laravel database documentation.

## 10. Concurrency and Locking

Important financial operations must remain correct when two requests attempt to modify the same agreement or repayment concurrently.

Use appropriate locking and database constraints.

Examples:

- Two requests attempting to confirm the same repayment.
- Two requests attempting to accept different revisions.
- Two repayment confirmations attempting to settle the same agreement.

Use pessimistic locking where the operation requires serialized access.

Example:

```php
DB::transaction(function () use ($agreementId): void {
    $agreement = Agreement::query()
        ->lockForUpdate()
        ->findOrFail($agreementId);

    // Check current state and perform the operation.
});
```

Rules:

1. Read and lock the relevant record inside the transaction.
2. Recheck business conditions after acquiring the lock.
3. Perform the state transition within the transaction.
4. Use unique constraints as additional protection.
5. Never assume frontend button disabling prevents concurrent requests.
6. Avoid holding locks while performing network operations.

Lock the records that protect the actual invariant, not every related record unnecessarily.

## 11. Idempotency and Duplicate Prevention

Important operations must be safe against accidental duplicate requests.

Examples:

- Confirming a repayment.
- Accepting an agreement invitation.
- Accepting a revision.
- Processing a notification delivery callback.

Use database unique constraints where appropriate.

For operations requiring request-level idempotency, use an idempotency key with a defined scope and uniqueness constraint.

The system must return or recognize the existing result rather than applying the same financial operation twice.

Idempotency must be enforced server-side, not only in frontend logic.

## 12. Data Integrity and Constraints

Use database constraints to protect important data rules.

Examples:

- Unique agreement version numbers within an agreement.
- Unique invitation tokens or token hashes.
- Unique provider event identifiers where applicable.
- Non-null required financial fields.
- Foreign keys for important relationships.
- Unique idempotency keys within their defined scope.

Validate business rules in application code and enforce critical invariants with database constraints whenever possible.

Do not rely exclusively on frontend or request validation.

## 13. Dates and Timezones

Store moments in a consistent timezone, preferably UTC.

Rules:

- Use `DATE` for calendar dates such as a due date when no time of day is involved.
- Use timestamps or `DATETIME` for actual moments.
- Convert timestamps to the user's preferred timezone for display.
- Avoid comparing formatted date strings.
- Use explicit timezone handling for scheduled reminders.

A due date and a reminder delivery timestamp represent different concepts and should not be stored interchangeably.

## 14. Deletion and Historical Records

Financial and agreement history must be preserved.

Rules:

- Do not physically delete accepted agreements.
- Do not physically delete confirmed repayments.
- Do not overwrite accepted agreement versions.
- Use lifecycle states, cancellation or reversal records to represent changes.
- Use soft deletes only where they genuinely fit the entity's lifecycle.
- Preserve records needed for auditability and dispute resolution.

Deletion policies must also respect applicable privacy and legal requirements.

## 15. Eloquent and Database Access

Use Eloquent directly for normal persistence operations.

Rules:

- Keep models inside their owning module.
- Use relationships within module ownership boundaries.
- Use query scopes for reusable model-level query conditions when appropriate.
- Use explicit query constraints.
- Avoid loading unnecessary relationships.
- Use eager loading when it prevents N+1 queries.
- Use database-level aggregates for appropriate reporting queries.
- Avoid repositories that merely wrap ordinary Eloquent calls.

Introduce custom query classes or abstractions only when query complexity or reuse justifies them.

## 16. Schema Changes and Migrations

Every schema change must be represented by a migration.

Rules:

- Keep migrations with their owning module.
- Give migrations descriptive names.
- Add appropriate indexes and constraints.
- Avoid destructive changes without a migration and data-migration plan.
- Consider existing production data before changing a column type or constraint.
- Prefer backward-compatible migrations for deployments where old and new application code may overlap.
- Never edit an already deployed migration to change production schema history.

For important production changes, use an expand-and-contract approach:

1. Add the new schema safely.
2. Deploy code compatible with old and new schema.
3. Migrate existing data.
4. Switch application usage.
5. Remove obsolete schema in a later deployment.

## 17. What We Will Not Introduce Initially

Avoid unnecessary database architecture.

WadaNote will not introduce these by default:

- Event sourcing.
- A separate financial ledger system.
- CQRS infrastructure.
- Database-per-module.
- Separate read databases.
- Stored balance tables without a demonstrated need.
- Generic repository layers.
- Complex distributed transactions.
- Multiple database connections for individual modules.

These may be reconsidered if actual requirements justify them.

## 18. Architecture Decision Rule

Before introducing a database abstraction or persistence pattern, ask:

1. What business or technical problem does it solve?
2. Can MySQL or Laravel already handle it?
3. Does it protect financial correctness or data integrity?
4. Does it introduce duplicated state?
5. Is the added complexity justified?

Prefer the simplest design that preserves correctness and history.

## 19. References

- [Laravel Database Transactions](https://laravel.com/docs/database#database-transactions)
- [Laravel Migrations](https://laravel.com/docs/migrations)
- [Laravel Query Locking](https://laravel.com/docs/queries#pessimistic-locking)
- [MySQL DECIMAL Data Type](https://dev.mysql.com/doc/refman/8.4/en/precision-math-decimal-characteristics.html)

These references provide implementation guidance. WadaNote's domain rules in this document take precedence for product behavior.

## Final Principles

1. Preserve agreement and repayment history.
2. Store money accurately using integer minor units and explicit currency.
3. Keep agreement amounts separate from repayment records.
4. Calculate outstanding balances from authoritative financial records.
5. Protect important operations with transactions, locks and constraints.
6. Make duplicate financial operations safe.
7. Keep database ownership inside each module.
8. Avoid unnecessary persistence abstractions.

**Financial correctness and historical integrity take priority over convenience. Keep the database design simple, but never compromise the accuracy of financial records.**
