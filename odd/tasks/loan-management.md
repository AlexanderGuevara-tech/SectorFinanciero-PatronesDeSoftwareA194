# Loan Management — ODD Tasks

## Intent
Implement a complete loan workflow in the existing Laravel application: loan requests by customers, an operational queue, individual loan details, approval/rejection, and disbursement. Enable the module in dashboard navigation. Add separate permissions for requesting loans and operating/reviewing them, assignable through the existing role-management mechanism. Preserve existing service-level business rules and account/customer scope checks.

## Decisions
- Scope: complete workflow (request, listing, detail, approve/reject, disburse).
- Access: introduce separate permissions; customers request, a dedicated `analyst` role operates. User approved creating this role.
- Seed `request-loans` for the customer role and `view-loans` + `manage-loans` for the analyst role; do not grant `view-loans` to customers, whose own-loan access is scoped through customer identity.
- Preserve current service constraints, including separation of requester/approver and approval/disbursement rules.
- Existing working-tree edits in `app/Application/Account/`, `app/Domain/Account/` are unrelated and must remain untouched.

## Resolved execution
- Route: delegated direct implementation (multi-file write and preparation trigger).
- TDD mode/source/runner: no explicit mode supplied by session/project context; proceed with standard functional verification and the PHPUnit runner already used by this Laravel project. Do not claim RED/GREEN TDD evidence.
- Feature/document language: English, following repository-facing artifact convention.
- Delivery: no commit authorized yet; preserve the user's existing feature branch and changes.
- Estimated authored changed lines: unknown pending implementation scope.

## Tasks
1. [x] Map exact authorization/role integration and current loan service validation contracts; confirm the proposed customer/analyst permission mapping can be represented without assigning permissions to roles implicitly.
2. [x] Implement loan request and operator workflow UI/routes/controllers with dedicated permissions, preserving service invariants and account/customer scoping.
3. [x] Enable the Loans dashboard/navigation entry and provide a customer listing/request form and analyst queue/detail actions.
4. [x] Add focused route and service coverage for request permissions, customer account ownership, analyst queue scope, approval/rejection, approver-only disbursement, and existing ledger/idempotency invariants. Initial expanded verification exposed an incorrect customer role grant of `view-loans`; the seeder was corrected and focused verification rerun.
5. [ ] Review final diff and report verification evidence. Independent focused verification passed, but native review remains unstarted because the worktree candidate also contains unrelated pre-existing account changes and there is no isolated work-unit commit.

## Environment note
- `php` is not on the shell PATH, but `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe -v` succeeds (PHP 8.3.16). Use this explicit executable for subsequent test/format commands.
- Fresh read-only audit confirmed the worktree root and branch; parent rechecked `git status` and confirmed pre-existing account edits remain untouched.
- Implementation resumed in this worker without child delegation, per the user's instruction. The initial focused test run exposed a test-fixture collection API mistake; it was corrected before the passing run.

## Evidence
- Existing domain/application code: `app/Application/Loan/ServicioPrestamos.php`, `app/Domain/Loan/`, `app/Infrastructure/Persistence/RepositorioPrestamosEloquent.php`.
- Formatting: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe vendor/bin/pint --format agent app/Application/Loan/ServicioPrestamos.php app/Application/Loan/PoliticaAutorizacionPrestamos.php app/Domain/Loan/RepositorioPrestamos.php app/Http/Controllers/ControladorPanel.php app/Http/Controllers/ControladorPrestamos.php app/Http/Requests/PeticionPrestamoCrear.php app/Infrastructure/Persistence/PoliticaAutorizacionUsuario.php app/Infrastructure/Persistence/RepositorioPrestamosEloquent.php app/Providers/AppServiceProvider.php database/seeders/DatabaseSeeder.php routes/web.php tests/Feature/PrestamosTest.php tests/Feature/LoanWorkflowRoutesTest.php` — completed; Pint fixed formatting in `app/Application/Loan/ServicioPrestamos.php`, `app/Http/Controllers/ControladorPrestamos.php`, `app/Http/Requests/PeticionPrestamoCrear.php`, and `app/Providers/AppServiceProvider.php`.
- Regression observed: the former `tests/Feature/LoanQueryProxyTest.php::test_seed_registers_permission_without_granting_it_to_existing_roles` assertion incorrectly prohibited the explicitly authorized analyst grant. Replaced it with assertions that `view-loans` exists, is not granted to the seeded administrator or customer role, is granted to analyst only, and that the customer/analyst `request-loans` and `manage-loans` mappings remain intact.
- Verification: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe artisan test --compact tests/Feature/LoanWorkflowRoutesTest.php tests/Feature/PrestamosTest.php tests/Feature/LoanQueryRoutesTest.php tests/Feature/LoanQueryProxyTest.php` — passed, 29 tests and 120 assertions.
- Formatting: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe vendor/bin/pint --format agent tests/Feature/LoanQueryProxyTest.php` — passed.
- Native `assess` classified the ambient candidate as unassessable because it contains untracked files. `inspect` identified the current workspace target, which includes unrelated pre-existing Account changes; native START was not run to avoid reviewing a mixed candidate as though it were loan-only.
- Independent review agents could not be dispatched by the runtime. A fresh `gentle-ai-verify` run passed the loan test suite and inspected authorization/scope behavior.
- No commit was made.
- Existing web read path: `routes/web.php`, `app/Http/Controllers/ControladorPrestamos.php`, `resources/views/prestamos/show.blade.php`.
- Dashboard/navigation: `app/Http/Controllers/ControladorPanel.php`.
- Existing query tests: `tests/Feature/LoanQueryRoutesTest.php`, `tests/Feature/LoanQueryProxyTest.php`.
- No `.ai/rules` directory was found during exploration.
