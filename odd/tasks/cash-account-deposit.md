# Cash deposit from account detail

## Goal
Allow authorized bank staff to record a cash deposit from an account detail page. Credit the customer's account only through a real ledger transaction funded from the configured internal bank funding account. Require a cash receipt number and retain actor/audit information.

## Tasks
- [x] Implement an atomic, idempotent cash-deposit use case that validates the configured internal funding account and posts balanced ledger entries.
- [x] Add a protected POST route and request/controller handling for deposits, with the receipt number required.
- [x] Add a deposit form to the account detail view, visible only to users authorized to manage accounts.
- [x] Add focused tests for successful deposit, invalid/missing receipt, invalid funding/account conditions, authorization, idempotency, and ledger integrity; run Pint and focused tests.
- [x] Address independent verification finding: reject malformed `LOAN_FUNDING_ACCOUNT_ID` values before integer conversion and cover it with a regression test.

## Resolved requirements
- Deposit is new cash received at a branch, not free balance editing.
- Entry point is the account detail (`accounts.show`) view.
- Use the existing internal account configured by `LOAN_FUNDING_ACCOUNT_ID` as the bank funding account; debit it for the amount deposited.
- Require a cash receipt number; record the acting staff member through existing transaction audit fields.
- Preserve existing account transfer behavior and all unrelated dirty worktree changes.
- No commit without explicit user authorization.

## Evidence
- Cash deposits lock configured source and destination account rows inside the unit-of-work transaction, require an active internal source with matching currency and sufficient balance, and require an active customer-owned non-internal destination with matching currency.
- Receipt number is persisted on `transactions.receipt_number`; idempotency remains independently keyed by `request_key`.
- Route permission, actor audit fields, balanced ledger entries, funding/account failures, receipt validation, and replay idempotency are covered by focused feature tests.
- Standard TDD is active; Strict TDD is not. RED: new feature tests failed because `accounts.deposit` was not defined; GREEN: focused tests pass after implementation.
- Validation: Initial regression test failed against the unsafe cast because the malformed `12xyz` configuration was accepted as account ID 12; after validation was added, it passed. The complete focused `CashDepositTest` passed (6 tests, 43 assertions), and Pint passed for both changed PHP files using Laragon PHP 8.3.16.
