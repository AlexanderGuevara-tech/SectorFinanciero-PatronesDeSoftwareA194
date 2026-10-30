# Bank Account Onboarding (Educational Demo)

## Goal

Turn the current immediate account-creation form into a credible educational onboarding workflow for natural persons and companies. This is a simulation only: use fictitious data and do not claim Colombian regulatory compliance or perform real identity checks.

## Constraints

- Preserve all pre-existing uncommitted work in the shared workspace; in particular, several account files are already modified.
- Do not discard, reset, or overwrite user changes.
- No external regulatory requirements are assumed.
- Commits require explicit user authorization; the user authorized functional work-unit commits on `feat/banking-workflows`.
- Engram mirror unavailable in this session (no connected memory tools).

## Acceptance criteria

- Opening a natural-person or company account creates an application in a pending-review state, not an active account.
- Company application data is distinct from natural-person data and includes a demonstrative representative/contact structure appropriate to the existing app.
- An authorized reviewer can approve or reject a pending application; rejection records a reason, and the decision records the actor/time.
- An account is created/activated only after approval; invalid state transitions are rejected.
- Application state and decision history are visible to authorized users.
- Form validation and focused tests cover both applicant types, pending state, approval, rejection, authorization, and account activation timing.
- Existing behavior unrelated to onboarding remains intact.

## Tasks

1. [x] Inspect project rules (confirm `.ai/rules` absent), current account/customer schema and the existing dirty diff; choose a non-destructive implementation boundary.
2. [x] Implement application persistence, natural-person/company applicant data, state transitions, review decision and audit fields, while preserving existing changes.
3. [x] Update the UI/routes and focused tests for submission, review, approval/rejection, and activation boundary.
4. [x] Secure existing-customer matching: never trust a submitted customer ID; on approval reuse only an existing customer matching applicant document type+number, otherwise create one. Test all repeated decisions and matching/mismatching identities.
5. [x] Run final formatting/focused tests; review the resulting diff for accidental edits and report unresolved assumptions.
6. [ ] Record the work-unit commit identity after the authorized commit.

## Product decision

- User selected `match existing customer by document` at approval; an arbitrary submitted customer ID must never be trusted. The document identity (type + number) is the matching key.

## Evidence

- Working tree was already dirty on `main` when implementation was authorized. User confirmed the existing changes are theirs and authorized working in place.
- Existing changes add cash deposit/API-token functionality and modify `ControladorCuentas.php`, `routes/web.php`, `resources/views/accounts/show.blade.php`, and `tests/Feature/VistaCuentasTest.php`. Preserve those edits; avoid `git checkout`, reset, or broad rewrites. The planned onboarding files must be inspected and edits kept narrow.
- Feature task document created before source edits. Engram mirror could not be created because no memory MCP tools are connected.
- Final focused tests passed: AccountApplicationsTest (15/103), VistaCuentasTest (19/91), ManageAccountsGateTest (7/12), PeticionAbrirCuentaTest (4/30), CashDepositTest (7/47), Api/TransferTest (9/28). `git diff --check` and targeted Pint passed. Full suite was not run.
- Independent verification found no material onboarding defect after the customer-match fix. The initial native review inspect found mixed pre-existing tracked edits and intended untracked selection required; no native review was started to avoid reviewing unrelated user work as part of this feature. No commit was made because the user did not authorize one.
