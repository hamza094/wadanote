# Security and Deployment Guidelines

**Project:** WadaNote  
**Architecture:** Modular Monolith  
**Framework:** Laravel  
**Status:** Development Guideline

## 1. Purpose

This document defines security, production deployment and operational practices for WadaNote.

WadaNote stores personal information, financial agreements, repayment history and private invitations. Protecting this information and preventing unauthorized financial operations are essential.

**Core principles:**

- Security must be enforced on the backend.
- Users can access only resources they are authorized to access.
- Sensitive information must never be exposed unnecessarily.
- Production credentials must remain secure.
- Deployments must be repeatable and recoverable.
- Backups and monitoring must be part of production operations.
- Infrastructure should remain simple until actual requirements justify expansion.

## 2. Authentication and Authorization

Use Laravel's authentication facilities.

Rules:

- Require authentication for private application functionality.
- Use Laravel Policies or Gates to authorize sensitive operations.
- Check authorization on every protected request.
- Never rely on frontend visibility or button disabling for access control.
- Prevent users from accessing another user's private agreements.
- Validate ownership and permitted roles before changing agreement or repayment records.
- Regenerate sessions after authentication.
- Configure secure session cookies in production.
- Implement logout and session invalidation correctly.

### Authorization examples

- A lender can manage agreements they own.
- A borrower can acknowledge agreements specifically addressed to them.
- A witness can confirm only agreements for which they were invited.
- An unrelated user cannot view or modify private agreement information.

Authorization must be checked at the operation level, not merely when displaying a page.

## 3. Secure Invitations and Guest Access

Borrowers and witnesses must be able to participate through secure invitation links without installing an application.

Invitation links are security-sensitive credentials.

### Token requirements

- Generate tokens using cryptographically secure randomness.
- Store token hashes rather than plaintext tokens.
- Never expose sequential database IDs as authorization credentials.
- Associate each token with its intended agreement, recipient, role and specific agreement version.
- Set expiration times. Invitations expire after 7 days by default; the lifetime must be configurable.
- Support revocation.
- Rate-limit token validation and sensitive guest actions.
- Invalidate or rotate tokens when necessary.
- An invitation becomes inactive once the recipient submits a response.

Example:

```php
$token = bin2hex(random_bytes(32));

$tokenHash = hash('sha256', $token);
```

Store `$tokenHash` in the database and send `$token` to the intended recipient.

### Guest access rules

- A valid invitation grants only explicitly permitted actions.
- Reading an agreement through an invitation does not consume it.
- Every response — acceptance, dispute, revision proposal or witness confirmation — consumes the invitation and makes it inactive for further actions.
- A new invitation is required whenever another response is needed, including a response to a new agreement version.
- An invitation can only be used to respond to the specific agreement version it was issued for. It cannot be used to respond to newer versions.
- Opening a link does not constitute agreement acceptance.
- Sending a WhatsApp message does not constitute acceptance.
- Agreement invitations are delivered through manually initiated WhatsApp sharing using a prefilled `wa.me` link. No WhatsApp Business API or messaging provider integration is used for invitations or guest access.
- Borrowers must explicitly acknowledge, dispute or propose changes.
- Borrowers can respond without creating an account.
- An account is required for long-term access to agreements, repayment history and reminders. Guest invitations are for responding to the invited agreement only.
- A witness must explicitly confirm the intended agreement version.
- Expired, revoked, consumed or otherwise inactive invitations must be rejected.

Consider phone OTP verification when the invitation's security requirements justify it.

Do not make OTP mandatory for every guest action without evaluating the additional usability and delivery costs.

### Messaging channels

Automated repayment reminders are excluded from the MVP. The messaging provider for reminders is deferred until the Reminders module is implemented.

Before adopting WhatsApp Business API or any automated messaging provider, WadaNote must verify that its agreement and repayment reminder use case complies with the provider's current policies. These policies may restrict debt collection and peer-to-peer lending messages.

Email and SMS remain candidates for later evaluation as alternative reminder channels.

Do not introduce a messaging provider abstraction or install a messaging package before a provider is selected.

## 4. Sensitive Data Protection

Protect personal and financial information throughout the application.

Rules:

- Use HTTPS for all production traffic.
- Never expose passwords, invitation tokens or secret credentials.
- Never commit `.env` files or production credentials.
- Avoid storing unnecessary personal information.
- Use Laravel's encryption facilities when sensitive values need reversible encryption.
- Hash credentials and tokens that only require verification.
- Restrict database access to authorized application and operational accounts.
- Restrict filesystem permissions.
- Keep production storage private.
- Do not expose private agreement documents through public storage URLs.

### Logging

Never log:

- Passwords.
- Plaintext invitation tokens.
- OTP codes.
- API secrets.
- Full sensitive personal information.
- Unnecessary financial details.

Log useful operational information without exposing confidential data.

## 5. Input Validation and Application Security

Validate all untrusted input on the backend.

Rules:

- Use Form Requests for HTTP validation.
- Use explicit mass-assignment protection.
- Escape user-generated content when rendering it.
- Use parameterized queries and Eloquent query bindings.
- Do not construct SQL using untrusted string concatenation.
- Validate file uploads and restrict permitted file types and sizes.
- Apply rate limits to authentication, invitation and sensitive endpoints.
- Use CSRF protection for browser-based state-changing requests.
- Avoid exposing internal exception details.

Do not disable Laravel's default security middleware without a documented reason.

## 6. API and Webhook Security

If WadaNote introduces external APIs or webhook integrations:

- Authenticate incoming requests appropriately.
- Validate signatures where supported.
- Verify timestamps or replay protection where the provider supports them.
- Use idempotency for operations that may be repeated.
- Reject invalid payloads.
- Apply request rate limits.
- Store only the information required for processing and recovery.
- Keep provider credentials in environment configuration or a secret manager.
- Never trust an external event as proof of a financial transaction without appropriate verification.

Webhook processing must not directly bypass the owning module's business rules.

## 7. AI Security

AI output must always be treated as untrusted input.

Rules:

- Validate AI-generated structured output before using it.
- Never execute AI-generated code or SQL.
- Never allow AI to authorize agreement acceptance.
- Never allow AI to confirm witnesses or repayments.
- Never allow AI to modify accepted agreement terms without explicit user action.
- Do not send unnecessary personal or financial information to AI providers.
- Avoid logging sensitive prompts and responses.
- Protect provider API keys.
- Apply usage limits and appropriate error handling.

AI may assist with drafting, extraction and explanation, but authoritative financial and agreement operations remain under application control.

## 8. Environment Configuration and Secrets

Keep environment-specific configuration outside committed application code.

Production requirements:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_LEVEL=warning
```

These are illustrative settings; configure all database, cache, queue, mail and provider credentials separately.

Rules:

- Never commit plaintext production `.env` files.
- Use strong, unique production credentials.
- Protect `APP_KEY`.
- Never regenerate `APP_KEY` casually in production because existing encrypted data and sessions may become unreadable.
- Restrict access to production secrets.
- Use separate credentials for local, staging and production.
- Rotate compromised credentials immediately.
- Keep debug mode disabled in production.
- Never hardcode secrets in source code or CI configuration.
- Frontend environment variables must use the `VITE_` prefix and contain only public configuration. Never expose secrets, tokens or private keys to the frontend bundle.

## 9. Production Infrastructure

Start with a simple, maintainable production environment.

Recommended initial components:

| Component            | Responsibility                        |
| -------------------- | ------------------------------------- |
| VPS                  | Application hosting                   |
| Nginx                | Web server and reverse proxy          |
| PHP-FPM              | PHP application execution             |
| MySQL                | Primary database                      |
| Redis                | Cache and queue backend when required |
| Laravel Queue Worker | Background job processing             |
| Scheduler            | Scheduled tasks                       |
| HTTPS                | Encrypted communication               |
| Backup storage       | Database and file recovery            |

Use Laravel Forge or another suitable deployment platform if it reduces server-management overhead.

Do not introduce Kubernetes, RabbitMQ or multiple application servers without an actual scaling or operational requirement.

## 10. Production Server Security

Configure the server securely.

Rules:

- Serve the application only through Laravel's `public/` directory.
- Enable HTTPS.
- Redirect HTTP to HTTPS.
- Keep the operating system and packages updated.
- Restrict SSH access.
- Disable password-based SSH authentication where practical.
- Use firewall rules to expose only necessary ports.
- Restrict MySQL access to trusted hosts.
- Do not expose Redis publicly.
- Use least-privilege database and system accounts.
- Ensure application storage and cache directories have appropriate permissions.
- Keep private backups outside the public web root.

Never serve the Laravel project root directly through Nginx.

## 11. Deployment Process

Deployments must be repeatable and predictable.

Recommended deployment sequence:

1. Obtain the intended release from version control.
2. Install production Composer dependencies.
3. Install or build frontend assets.
4. Configure the release with production secrets.
5. Run required pre-deployment checks.
6. Apply backward-compatible database migrations.
7. Activate the release.
8. Clear or rebuild Laravel caches as appropriate.
9. Reload queue workers and other long-running processes.
10. Verify application health.
11. Monitor errors after deployment.

Example commands:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader

npm ci
npm run build

php artisan migrate --force

php artisan optimize

php artisan reload
```

Adapt this sequence to the actual deployment platform.

Do not run development dependency installation or expose development tooling in production.

Laravel provides optimization and reload commands for production deployment. <https://laravel.com/docs/13.x/deployment>

## 12. Database Migrations and Deployment Safety

Database migrations must be treated as production changes.

Rules:

- Review migrations before deployment.
- Back up important data before risky schema changes.
- Use backward-compatible migrations when application releases may overlap.
- Avoid destructive schema changes in the same deployment that introduces replacement code.
- Test migrations against a production-like database.
- Do not edit migrations that have already been deployed.
- Do not automatically roll back financial data migrations without understanding their impact.

Use an expand-and-contract migration strategy for significant schema changes.

A code rollback does not automatically reverse database changes safely.

## 13. Queue Workers and Scheduled Tasks

Background processing must be monitored.

Rules:

- Run queue workers under a process manager.
- Configure sensible retry and timeout behavior.
- Ensure retryable jobs are idempotent.
- Configure failed job storage.
- Monitor queue backlog and failed jobs.
- Restart workers after deployment.
- Ensure only the intended scheduler instance runs scheduled tasks when using multiple application servers.

Use Redis and Laravel Horizon only when Redis-backed queue monitoring and management justify the additional infrastructure.

For a smaller initial deployment, Laravel's standard queue worker and process supervisor may be sufficient.

## 14. Backups and Recovery

Production data must be recoverable.

Back up:

- MySQL database.
- Private uploaded files.
- Required application configuration and deployment metadata.

Rules:

- Schedule automated backups.
- Store backups separately from the production server.
- Encrypt sensitive backups.
- Restrict backup access.
- Define a retention policy.
- Monitor backup job failures.
- Test restoration regularly.
- Document the recovery procedure.

A backup that has never been restored successfully should not be considered a proven recovery mechanism.

Define recovery objectives as the application grows:

- **RPO:** How much recent data loss is acceptable?
- **RTO:** How quickly must the application be restored?

## 15. Monitoring and Error Handling

Monitor production health and failures.

Initial monitoring should cover:

- Application exceptions.
- HTTP 5xx responses.
- Database availability.
- Queue failures and backlog.
- Scheduled task failures.
- Disk space.
- CPU and memory usage.
- Backup completion.
- Deployment health.

Use Laravel's health endpoint where appropriate.

Laravel provides a default `/up` health route that can be used by uptime monitoring services. <https://laravel.com/docs/13.x/deployment#the-health-route>

Consider an error-tracking service such as Sentry when it provides useful visibility into production failures.

Do not expose stack traces or sensitive application details to users.

## 16. Rollback and Incident Recovery

Every production deployment should have a recovery plan.

Rules:

- Keep previous application releases available when the deployment platform supports release-based deployments.
- Know how to restore the previous working application version.
- Do not assume database rollback is always safe.
- Preserve financial records during recovery.
- Investigate the cause of failed deployments.
- Record significant production incidents and corrective actions.

For financial data corrections, use the appropriate business reversal or adjustment operation rather than manually editing production database records.

## 17. Staging and Production Environments

Maintain separate environments.

### Local

Used for development and automated tests.

- Local database.
- Test credentials.
- Fake external service responses where appropriate.

### Staging

Used to verify releases before production.

- Production-like configuration.
- Separate database.
- Separate credentials.
- Safe test data.
- Deployment and migration verification.

### Production

Used by actual users.

- Real credentials.
- HTTPS.
- Automated backups.
- Monitoring.
- Restricted access.
- Debug mode disabled.

Never copy sensitive production data into staging or local environments without an approved sanitization process.

## 18. CI/CD and Release Quality

Use automated CI checks before deployment.

Required checks should include:

1. Composer dependency validation.
2. PHP formatting with Pint.
3. Static analysis with the configured PHPStan/Larastan setup.
4. Pest automated tests.
5. Frontend linting and type checking.
6. Frontend production build.

Production deployment should happen only from an approved branch or release.

Do not deploy unreviewed changes directly from a developer's local machine.

Keep deployment credentials restricted to the CI or deployment system that requires them.

## 19. What We Will Not Introduce Initially

Avoid unnecessary operational infrastructure.

WadaNote will not introduce these by default:

- Kubernetes.
- Multiple application servers.
- RabbitMQ.
- Service mesh.
- Distributed tracing infrastructure.
- Complex secrets-management platforms.
- Multi-region database replication.
- Automated database failover.
- Blue-green deployment infrastructure.
- Full observability stacks requiring significant maintenance.

Introduce them only when reliability, traffic, compliance or operational requirements justify the cost.

## 20. Production Readiness Checklist

Before public release:

### Application security

- [ ] Authentication and authorization are enforced.
- [ ] Private agreement access is restricted.
- [ ] Invitation tokens are securely generated and stored as hashes.
- [ ] Invitation expiration and revocation work.
- [ ] Sensitive information is not exposed in logs.
- [ ] Input validation is enforced.
- [ ] Rate limits protect sensitive endpoints.
- [ ] HTTPS is enabled.
- [ ] Production debug mode is disabled.
- [ ] Production secrets are protected.

### Database and infrastructure

- [ ] Database access is restricted.
- [ ] Redis is not publicly exposed.
- [ ] Database migrations have been reviewed.
- [ ] Automated backups are configured.
- [ ] Backup restoration has been tested.
- [ ] Queue workers are supervised.
- [ ] Scheduler is configured.
- [ ] Application health monitoring is active.

### Deployment and recovery

- [ ] CI checks pass.
- [ ] Frontend assets build successfully.
- [ ] Deployment procedure is documented.
- [ ] Previous application release can be restored.
- [ ] Database recovery procedure is documented.
- [ ] Production error monitoring is configured.

## 21. References

### Laravel

- [Deployment](https://laravel.com/docs/13.x/deployment)
- [Authentication](https://laravel.com/docs/13.x/authentication)
- [Authorization](https://laravel.com/docs/13.x/authorization)
- [CSRF Protection](https://laravel.com/docs/13.x/csrf)
- [Encryption](https://laravel.com/docs/13.x/encryption)
- [Rate Limiting](https://laravel.com/docs/13.x/rate-limiting)
- [Queues](https://laravel.com/docs/13.x/queues)
- [Scheduling](https://laravel.com/docs/13.x/scheduling)

These references provide implementation guidance. WadaNote's security requirements take precedence.

## Final Principles

1. Protect user data and financial information.
2. Enforce authorization on the backend.
3. Treat invitation links as sensitive credentials.
4. Keep production secrets outside source control.
5. Deploy through a repeatable process.
6. Protect database integrity during deployments.
7. Maintain tested backups and recovery procedures.
8. Monitor application health and failures.
9. Keep infrastructure proportional to actual requirements.

**Security, recoverability and financial data integrity are production requirements, not optional improvements. Build them into WadaNote from the beginning.**
