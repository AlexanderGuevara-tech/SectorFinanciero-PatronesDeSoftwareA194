# Bearer-token transfer API

## Goal
Provide a separate JSON API for account transfers authenticated with revocable Laravel Sanctum Bearer tokens, without requiring browser session cookies or CSRF tokens. Keep the existing web transfer route and its protections unchanged.

## Decisions and constraints
- User approved adding Laravel Sanctum; `composer.json` and `composer.lock` now require/lock `laravel/sanctum` `^4.3` (4.3.3).
- The bearer identity must come from the authenticated token, never from request payload.
- Preserve `manage-accounts` authorization and existing account-scope/policy checks.
- Keep the web route's session authentication and CSRF behavior unchanged.
- Do not expose tokens in logs or responses except once at issuance.
- Initial tokens are issued through a route protected by the existing session and CSRF; subsequent transfer API requests use Bearer tokens without cookies or CSRF. Do not create an unprotected transfer or token-minting route.

## Tasks
1. Inspect project auth/user authorization conventions and define a safe token issuance path; add Sanctum and API transfer/token routes with JSON contracts.
2. Add focused feature tests for successful bearer transfer, missing/invalid token, insufficient authorization, validation, and preserved web route behavior.
3. Update OpenAPI documentation for the API contract and run focused tests plus required formatting.

## Progress
- Task 1 complete: Sanctum 4.3.3 dependency, token migration, session+CSRF-protected issuance, token self-revocation, and Bearer-only transfer routes implemented.
- Task 2 complete in source: focused API feature tests cover issuance, missing/invalid tokens, permission denial, validation, successful/idempotent transfer, and revocation; existing web transfer behavior remains covered by `OfficerLedgerRoutesTest`.
- Task 3 complete in source: OpenAPI documents the web route separately from the Bearer API and token lifecycle.
- Standard TDD mode applies; strict TDD was not activated.
- User authorized the exact Composer dependency update and subsequent install. Sanctum was installed from the lockfile with scripts disabled.
- Focused verification passed: `TransferTest.php` (9 tests, 28 assertions) and `OfficerLedgerRoutesTest.php` (4 tests, 23 assertions); `git diff --check` passed and `app/Docs/api-docs.json` parses as valid JSON.
- Pint and PHP syntax checks passed on the PHP changes. The Sanctum database migration was added but not executed.
- Engram mirror unavailable in this session; this file is the durable task record available in the workspace.
