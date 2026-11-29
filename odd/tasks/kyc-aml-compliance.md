# KYC and AML compliance
Add customer identity verification (KYC status, simulated document/list checks, KYC gate on operations) and AML monitoring
(scheduled rules over accumulated activity, cases reviewed by compliance), reusing the fraud-alert patterns. Simulated adapters only.

## Specs
- S1 (user objective, verbatim): "Incorporar procesos de cumplimiento regulatorio KYC y AML, orientados a la validación de la identidad de los clientes y al monitoreo de operaciones que puedan representar riesgos financieros o actividades ilícitas."
- S2 KYC status: customers get `kyc_status` (pending, verified, rejected), `kyc_risk_level` (low, medium, high), verified_by/verified_at/kyc_notes. New customers start `pending`; existing customers are backfilled `verified` by the migration so current data keeps working.
- S3 Restrictive lists: at customer onboarding (person and company) a port `PuertoListasRestrictivas` (simulated adapter with a configurable list of document numbers in `config/compliance.php`, separate PEP and sanctions lists) screens the document. Sanctions match → customer `rejected` automatically with note; PEP match → risk `high` and stays `pending`. Result recorded.
- S4 Verification: a user with new permission `manage-compliance` (granted to administrator and analyst in seeder) sees pending customers at `/compliance/kyc` and marks them verified or rejected with a note; the reviewer cannot be the user who created the customer if that is tracked, otherwise any compliance user. Recorded who and when.
- S5 KYC gate: the real `PuertoKycTransferencia` adapter checks the OWNER customer of the source account (and destination owner) is `verified`; otherwise transfer rejected with `KycRejected` and readable message. Cash deposits into accounts of non-verified customers are rejected too. Internal accounts (no customer) are exempt.
- S6 AML monitoring: command `aml:monitor` (scheduled daily in routes/console.php) evaluates configurable rules over a window (`config/compliance.php`): structuring (N or more cash deposits/transfers just below a reporting threshold within X days), activity vs declared monthly_income (total inflow in 30 days > multiplier × monthly_income), high-risk customer with large movements. Each hit creates an `aml_cases` row (customer, rule code, description, amount involved, period, status open) without duplicating an open case for the same customer+rule+period.
- S7 AML review: `/compliance/aml` for `manage-compliance` lists cases; resolve as `reported` (sent to the financial intelligence unit, simulated) or `dismissed` with a note; reviewer and time recorded; locked row, no double resolution.
- S8 Dashboard module "Cumplimiento / KYC-AML" becomes active; tests for every rule, gate and permission (403 without permission). No claim of real regulatory compliance in UI copy ("simulación").

## Tasks
- T1 S2-S5 KYC status, list screening, verification UI, KYC gate on transfers and deposits — worker — commit: a158aa7
- T2 S6-S8 AML rules, command + schedule, cases, review UI, dashboard — worker — commit: see feat(compliance): AML

## Log
- L1 (user, verbatim): "si implementalo" — referring to the objective in S1 and the proposed plan: KYC status with simulated verification, restrictive lists, AML periodic rules with cases, deposits inside the control.
- L2 decision (parent): existing customers backfilled `verified` to avoid breaking current data; new permission `manage-compliance` for administrator and analyst.
- L3 T2 note: AML rule unit tests written after the rules (no observed RED for them); feature tests had RED.
