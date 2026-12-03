# Module Boundaries and Modular Architecture

**Project:** WadaNote  
**Architecture:** Modular Monolith  
**Status:** Development Guideline

## 1. Purpose

This document defines how WadaNote modules are organized, how they communicate, and which responsibilities belong to each module.

The goal is to maintain clear business boundaries without introducing unnecessary architectural complexity.

We follow a practical, Laravel-oriented modular architecture inspired by Mateus Guimarães's modularization approach.

**Core principle:** Keep the internal structure simple, but enforce clear boundaries between modules.

## 2. Architecture Overview

WadaNote uses a modular monolith.

- One Laravel application.
- One codebase and deployment unit.
- One MySQL database.
- Redis and queues when required.
- Modules organized around business capabilities.

We do not use microservices or separate databases initially.

A module is responsible for its own business rules, data, operations, and internal implementation.

## 3. Business Modules

WadaNote has four business modules.

| Module     | Responsibility                                                                        |
| ---------- | ------------------------------------------------------------------------------------- |
| Agreements | Agreements, parties, versions, invitations, acknowledgements, revisions and witnesses |
| AI         | AI-assisted drafts, text/voice processing, explanations and AI usage records          |
| Repayments | Repayment records, confirmations, reversals and outstanding balances                  |
| Reminders  | Reminder schedules, notification preferences and delivery history                     |

Each module owns its business decisions and database tables.

Authentication remains with Laravel's existing authentication facilities initially. We do not create a separate Identity module without a genuine need.

## 4. Module Directory Structure

Modules live under:

```text
app/
└── Modules/
    ├── Agreements/
    ├── AI/
    ├── Repayments/
    └── Reminders/
```

The canonical folder layout, directory responsibilities and naming conventions are defined in `DIRECTORY_STRUCTURE.md`. That document is the single source of truth for where module files belong.

A module can use folders such as `Actions/`, `Models/`, `Enums/`, `Events/`, `Jobs/`, `Listeners/`, `Contracts/`, `Http/`, `Policies/`, `Rules/`, `Database/` and `Tests/` when it needs them.

These folders are not mandatory. Create them when the module needs them.

Do not create empty folders for hypothetical future requirements.

## 5. Models and Persistence

- Eloquent models belong to the module that owns their data.
- Models should not be placed in a global `app/Models` directory, except for application-wide models such as the existing Laravel User model.
- A module owns the creation and modification of its tables.
- Database migrations should remain with their owning module.
- Use Eloquent directly for ordinary persistence operations.

### Avoid unnecessary abstractions

Do not automatically create:

- Separate domain entities duplicating Eloquent models.
- Repository interfaces around ordinary Eloquent queries.
- Generic base repositories.
- Generic base services.
- Persistence mapping layers.

Introduce these only when an actual requirement justifies them.

## 6. Module Boundaries

Every module must own its data and business rules.

For example:

- Agreements owns agreement tables.
- Repayments owns repayment tables.
- Reminders owns reminder tables.
- AI owns AI processing records.

### Rules

1. A module may freely use its own internal classes.
2. Other modules must not directly use its internal Eloquent models.
3. Other modules must not directly insert, update or delete its tables.
4. Other modules must use explicitly exposed contracts or published events.
5. Controllers must not bypass module ownership by directly modifying another module's models.
6. Cross-module dependencies must remain explicit and intentional.

Database foreign keys between module-owned tables may be used where referential integrity requires them. However, they do not grant permission to access or modify another module's data directly.

## 7. Communication Between Modules

Use the simplest communication mechanism that satisfies the business requirement.

### Synchronous module contracts

Use a public contract when another module needs an immediate result or must request an operation.

Examples:

- Agreements asks Repayments for a confirmed outstanding balance.
- Reminders asks Agreements whether an agreement is still active.
- Another module requests a supported operation from Agreements.

Contracts should expose business operations and stable data structures, not internal Eloquent models or query builders.

### Events

Use events when a module publishes a completed fact that other modules can react to independently.

Examples:

- AgreementAccepted
- AgreementRevisionAccepted
- RepaymentConfirmed
- AgreementSettled

Events should describe something that has already happened, not hide a request for another module to perform part of the current operation.

### Communication rules

- Do not use events for every method call.
- Do not introduce asynchronous communication when an immediate answer is required.
- Dispatch important events after the owning database transaction commits.
- Event listeners must be safe against duplicate delivery.
- Use unique database constraints to protect against duplicate processing.
- Introduce an outbox when reliable event delivery and recovery justify its additional complexity.

## 8. Transactions and Data Consistency

Transactions belong to the module protecting the business invariant.

For example:

- Agreements manages the transaction for accepting an agreement revision.
- Repayments manages the transaction for confirming or reversing a repayment.
- Reminders manages the transaction for recording a notification delivery attempt.

Avoid having multiple modules directly coordinate writes to each other's tables.

For financial operations:

- Store money as integer minor units with an explicit currency.
- Never use floating-point values for monetary calculations.
- Protect important operations with database transactions and appropriate locking.
- Use unique constraints for important idempotency requirements.
- Preserve financial history instead of deleting confirmed records.
- Use reversals or adjustments to correct financial records.

The authoritative module must calculate and protect its own financial values.

## 9. Cross-Module Reads

Do not access another module's internal Eloquent model to retrieve data.

Choose one of these approaches:

1. **Public query contract:** When fresh information is required for a business decision.
2. **Published event and read projection:** When another module needs its own copy of information and eventual consistency is acceptable.
3. **Reporting query:** When a screen or report needs data from several modules without changing their ownership.

Do not introduce projections or duplicated data unless repeated reads or performance requirements justify them.

## 10. Actions and Business Logic

Actions represent meaningful application operations.

Examples:

```text
Agreements/
└── Actions/
    ├── CreateAgreement.php
    ├── AcceptAgreement.php
    └── ProposeRevision.php
```

Use clear names based on what the operation does.

An Action may coordinate:

- Validation of business conditions.
- Authorization where appropriate.
- Database transactions.
- Model changes.
- Events and other required operations.

Actions accept typed inputs — models, scalars or DTOs — never untyped request arrays. Controllers map validated request data through a DTO (`DTO::fromArray($request->validated())`) so every caller, HTTP or not, uses the same typed contract. Input normalization (case, trimming, coercion) belongs to the DTO; business rules stay in the Action.

Do not create an Action for every trivial Eloquent operation.

Keep controllers focused on HTTP responsibilities. They should delegate business workflows to the owning module.

Extract additional domain classes when business rules become sufficiently complex to benefit from independent representation and testing.

## 11. Shared Code

Avoid turning `Shared`, `Common` or `Core` into a place for unrelated classes.

Only share concepts that are genuinely common and have the same meaning across modules.

Examples might include a stable Money value object or a common identifier type, if multiple modules genuinely need the same implementation.

Do not move module-specific business rules into shared code.

A little duplication is preferable to unnecessary coupling.

## 12. Testing and Architecture Enforcement

Each module should have tests for its important business operations.

Test:

- Successful workflows.
- Invalid business conditions.
- Authorization.
- Database transactions and rollback.
- Concurrent operations where relevant.
- Duplicate requests and idempotency.
- Event dispatch after commit.
- Cross-module contract behavior.

Add architecture tests to prevent:

- Direct imports of another module's internal models.
- Unauthorized dependencies between modules.
- Cross-module table ownership violations where these can be detected automatically.

Test important public contracts, not just internal implementation details.

## 13. Laravel Integration

Keep the architecture compatible with normal Laravel development.

- Use Laravel's dependency injection container.
- Use Eloquent for persistence.
- Use Form Requests for HTTP validation.
- Use Policies for authorization.
- Use Laravel Events and Jobs where appropriate.
- Use Laravel transactions and database constraints.
- Register module routes, migrations and bindings through Laravel's normal mechanisms.

Module service providers may be introduced when a module needs its own bindings, routes, migrations or event registration. Do not create unnecessary providers just for folder symmetry.

## 14. What We Will Not Introduce Initially

To avoid overengineering, WadaNote will not introduce these by default:

- Microservices.
- Separate databases per module.
- RabbitMQ.
- Kubernetes.
- CQRS infrastructure.
- Event sourcing.
- Generic repository layers.
- A command bus or mediator framework.
- Separate domain entities for every Eloquent model.
- An outbox for every event.
- A shared module containing unrelated utilities.

These technologies and patterns may be reconsidered when measurable requirements justify them.

## 15. Architecture Decision Rule

Before introducing a new abstraction, folder, package or architectural pattern, ask:

1. What actual problem does this solve?
2. Can Laravel already solve it simply?
3. Does it protect a business rule or module boundary?
4. Does its benefit justify its maintenance cost?
5. Can we introduce it later without significant rework?

If a simpler solution achieves the same result safely, prefer the simpler solution.

## Final Principles

WadaNote follows these principles:

1. Organize code by business capability.
2. Keep each module responsible for its own data and rules.
3. Use Eloquent directly unless additional abstraction is justified.
4. Communicate through explicit contracts and meaningful events.
5. Keep transactions inside the module that owns the invariant.
6. Protect financial operations with database-level guarantees.
7. Enforce boundaries with tests.
8. Introduce complexity only when a real requirement demands it.

**Our architectural goal is not to implement every known design pattern. It is to build a maintainable, reliable production application with the least complexity necessary.**
