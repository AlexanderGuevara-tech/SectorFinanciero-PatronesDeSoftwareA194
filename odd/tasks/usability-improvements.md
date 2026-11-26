# Usability Improvements — ODD Tasks

## Intent
Apply the usability improvements authorized after the whole-software heuristic audit: clarify account application forms and validation, correct the account-list test fixture, protect the internal loan request key and confirm consequential loan actions, and make the role table usable on narrow screens.

## Decisions
- Scope is limited to the findings from the recent heuristic audit; no broad redesign or unrelated refactoring.
- The account-list empty-state failure is diagnosed as an incoherent test fixture: the test user lacks the customer association for the account it creates. Fix the fixture and preserve intended authorization; do not weaken production access controls.
- Hide the internal loan request/idempotency key from all user-facing loan detail screens.
- Use action-specific browser-native confirmations for approve, reject, and disburse; do not add a rejection-reason workflow absent a product requirement.
- Add visible, programmatically associated labels; make personal/business form sections follow the selected application type; render validation errors for all server-validated fields.
- Keep the roles table data/actions intact while allowing horizontal scrolling on narrow viewports.
- Preserve all pre-existing unrelated account changes and do not commit.

## Resolved execution
- Route: delegated direct implementation (multiple non-trivial UI/test files and preparation trigger).
- TDD: not explicitly enabled; use standard functional verification, no RED/GREEN claim.
- PHP executable: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe` (PHP 8.3.16; not on PATH).
- Test database: `phpunit.xml` configures APP_ENV=testing and in-memory SQLite.
- `.ai/rules`: absent. Relevant skills loaded during exploration: core-banking-laravel, laravel-best-practices, testing-best-practices, tailwindcss-development.
- Engram mirror unavailable in current MCP/tool session; this file is the local task record.

## Tasks
1. [x] Improve account application form labels, applicant-type sections, and validation feedback; correct the account-list test fixture to use a customer-linked actor. Form has visible associated labels, applicant groups toggled by native-select keyboard input with server-rendered no-JS state, and inline errors for validated fields; focused validation test follows the redirect and asserts rendered messages.
2. [x] Improve loan detail privacy and confirmation feedback for approve/reject/disburse; add focused view assertions. Loan request key is omitted, confirmations retained, and route/view assertions added.
3. [x] Make the admin roles table usable on narrow screens without losing columns/actions; add focused view coverage if practical. Scrollable keyboard-focusable region and markup assertion added.
4. [x] Run focused affected Feature Tests and Pint only on authorized PHP files; review diff and report exact results. Pint passed for all affected test files; the complete test suite passed after the UI and fixture updates.

## Evidence
- Audit findings: `resources/views/accounts/index.blade.php`, `resources/views/prestamos/show.blade.php`, `resources/views/admin/roles/index.blade.php`.
- Reproduced test failure: `tests/Feature/EmptyStateCopyTest.php::test_con_cuentas_persistidas_se_muestra_lista` failed because the test's user had no `customer_id` association; controller scope then returned an empty collection.
- Full suite before fixes: 294 passed, 1 failed; single failure in `EmptyStateCopyTest`.
- Changed `tests/Feature/EmptyStateCopyTest.php` so the account-list actor owns the customer tied to the created account; production authorization was not changed.
- Changed `resources/views/prestamos/show.blade.php` to omit the internal request key and add distinct native confirmations for approve, reject, and disburse. No rejection-reason workflow was added.
- Changed `resources/views/admin/roles/index.blade.php` to preserve table content/actions in a horizontally scrollable, keyboard-focusable labelled region.
- Follow-up verification: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe artisan test --compact tests/Feature/AccountApplicationsTest.php` passed (17 tests, 117 assertions).
- Follow-up formatting: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe vendor/bin/pint --format agent tests/Feature/AccountApplicationsTest.php` passed.
- The validation messages render as `validation.email` and `validation.max.string` in this locale; tests follow the redirect and assert the rendered feedback.
- Final full-suite verification: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe artisan test --compact` — passed, 297 tests and 1,167 assertions. Repeated as a final spot-check with the same passing result.
- Pint: `C:/laragon/bin/php/php-8.3.16-Win32-vs16-x64/php.exe vendor/bin/pint --format agent tests/Feature/EmptyStateCopyTest.php tests/Feature/AccountApplicationsTest.php tests/Feature/LoanWorkflowRoutesTest.php tests/Feature/LoanQueryRoutesTest.php tests/Feature/ControladorRolesTest.php` — passed.
- `app/Docs/api-docs.json` currently has an out-of-scope diff that reformats the OpenAPI JSON and adds API documentation. Its cause/owner is unknown; it was preserved and not modified during this usability task.
