# WadaNote — Project Guidelines

**Version:** 1.1  
**Status:** Initial project standard  
**Architecture:** Modular Monolith

## 1. Project Overview

WadaNote is an application for documenting informal financial agreements between people and tracking their repayments.

Users can:

- Create financial agreements.
- Invite borrowers to review and acknowledge agreements.
- Propose agreement revisions.
- Invite optional witnesses (gawah).
- Record partial repayments.
- Track outstanding balances.
- Receive repayment reminders.
- Use AI to prepare and understand agreement drafts.

### Project Goals

- Build a secure and reliable financial agreement application.
- Demonstrate production-quality Laravel backend engineering.
- Apply modular monolith architecture with clear business boundaries.
- Keep the application maintainable and extensible.

### Non-Goals

WadaNote is not:

- A bank or digital wallet.
- A payment processor.
- A lending or credit provider.
- A legal certification service.

WadaNote records financial commitments; it does not hold or transfer money.

## 2. Technology Stack

| Area                 | Technology                     |
| -------------------- | ------------------------------ |
| Backend              | Laravel                        |
| Frontend             | Vue 3, TypeScript              |
| Frontend integration | Inertia.js                     |
| Frontend styling     | Tailwind CSS 4, shadcn-vue     |
| Frontend tooling     | Vite+, Wayfinder               |
| Database             | MySQL                          |
| Cache                | Redis, when required           |
| Background jobs      | Laravel Queues                 |
| Queue monitoring     | Laravel Horizon, when required |
| AI integration       | Laravel AI SDK                 |
| API documentation    | Scramble / OpenAPI             |
| Testing              | Pest                           |
| Static analysis      | PHPStan / Larastan             |
| Code formatting      | Laravel Pint                   |
| Deployment           | Laravel Forge initially        |

Prefer Laravel's built-in capabilities before introducing additional dependencies.

## 3. Architecture Overview

WadaNote follows the **Modular Monolith** architecture.

The application has:

- One Laravel application.
- One codebase.
- One deployment unit.
- One MySQL database.
- Multiple business modules with explicit boundaries.

Modules are organized around business capabilities rather than technical layers.

Each module owns its business logic, data and internal implementation.

Cross-module communication must use explicitly defined public interfaces, contracts, DTOs or events.

Avoid circular dependencies and unnecessary abstractions.

## 4. Business Modules

WadaNote initially contains four modules.

### Agreements

Owns financial agreements, parties, terms, versions, invitations, acknowledgements, revision proposals, witness confirmations and agreement history.

### AI

Owns text and voice extraction, multilingual agreement drafting, agreement explanations and AI processing records.

### Repayments

Owns repayment records, partial payments, confirmations, disputes, reversals, outstanding balance calculations and settlement.

### Reminders

Owns reminder schedules, notification preferences, delivery attempts, upcoming payment reminders and overdue notifications.

The reminder delivery channel and provider are deferred. Automated WhatsApp repayment reminders are not part of the MVP. See `SECURITY_GUIDELINES.md` for messaging channel decisions.

Detailed responsibilities and communication rules are defined in `MODULE_BOUNDARIES.md`.

## 5. General Development Principles

- Understand business requirements before implementation.
- Identify the module responsible for each feature.
- Define business rules before writing application logic.
- Follow Laravel conventions.
- Use dependency injection.
- Keep classes focused on clear responsibilities.
- Prefer simple and maintainable solutions.
- Write automated tests for important business operations.
- Avoid unnecessary packages, abstractions and infrastructure.

Detailed implementation conventions are defined in `CODING_STANDARDS.md`.

## 6. API and Frontend Principles

- Use Laravel as the backend.
- Use Vue 3 with Inertia.js for the frontend.
- Keep controllers focused on HTTP responsibilities.
- Use Form Requests for request validation.
- Use Actions for application use cases.
- Use DTOs for structured data transfer.
- Document applicable public APIs with Scramble/OpenAPI.
- Keep frontend presentation separate from backend business rules.

## 7. AI Usage Principles

AI assists users but does not control authoritative financial records.

AI may:

- Extract agreement details from text or voice.
- Prepare agreement drafts.
- Explain agreement terms.
- Support Urdu, Roman Urdu and English.

AI must not independently:

- Approve agreements.
- Confirm witnesses.
- Record authoritative repayments.
- Change accepted agreement terms.
- Make financial decisions on behalf of users.

AI-generated information must be validated and reviewed by the user before becoming authoritative application data.

## 8. Dependency Management

- Prefer Laravel's built-in functionality.
- Reuse relevant DayWright engineering practices where appropriate.
- Install packages only when they solve an actual requirement.
- Keep third-party integrations behind appropriate interfaces.
- Avoid introducing infrastructure for hypothetical future needs.

Every dependency must have a clear purpose.

## 9. Documentation Structure

Maintain project architecture documentation under:

```text
docs/
└── architecture/
    ├── PROJECT_GUIDELINES.md
    ├── MODULE_BOUNDARIES.md
    ├── DIRECTORY_STRUCTURE.md
    ├── CODING_STANDARDS.md
    ├── DATABASE_AND_DOMAIN_GUIDELINES.md
    ├── TESTING_GUIDELINES.md
    └── SECURITY_GUIDELINES.md
```

Feature-specific requirements, workflows and database designs should be documented separately within the relevant module.

## 10. Architecture Decision Rules

Before introducing a new package, abstraction, module or infrastructure component, consider:

1. What actual problem does it solve?
2. Does Laravel already provide this capability?
3. Does it respect module boundaries?
4. Is the added complexity justified?
5. Is there a simpler solution?

Significant architectural changes must be documented and justified.

Prefer understandable, maintainable and testable solutions over unnecessary architectural complexity.

---

**Core Principle:** Build WadaNote as a modular, reliable Laravel application with clear business ownership, secure financial workflows and maintainable engineering practices.
