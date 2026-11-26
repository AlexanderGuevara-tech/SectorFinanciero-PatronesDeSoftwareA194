# Financial Modules — ODD Tasks

Close the integrity gaps, add loan repayments (French amortization, late interest) and fixed-term deposits (CDT).
Branch: feat/banking-workflows. One module per commit slice.

## Specs
- S1 Integrity: `transactions.receipt_number` unique (nullable for non-deposit rows).
- S2 Integrity: `accounts.customer_id` required for every non-internal account (CHECK `customer_id IS NOT NULL OR es_interna = 1`); internal funding accounts keep a null customer.
- S3 Integrity: cash deposit amount must be numeric and > 0; "0.00" rejected without side effects.
- S4 Loans: installment schedule with French method ("Francés, cuota fija"), generated at disbursement.
- S5 Loans: register payments against the ledger, applied to installments.
- S6 Loans: late interest ("Interés moratorio + estado en mora"), scheduled command marks loans overdue. Default late rate 1.5x the loan rate.
- S4a Loans detail (agent-owned defaults): monthly installments; term in months chosen at request (existing field if present, else new); monthly rate = annual_rate/12; installment = P*i/(1-(1+i)^-n), rounded to 2 decimals, last installment absorbs rounding; persisted in a `loan_installments` table (number, due_date, principal, interest, late_interest, paid amounts, status pending|paid|overdue).
- S5a Payments debit an active account owned by the borrower customer and credit the internal funding account, as one balanced ledger transaction with idempotency key; allocation order per oldest unpaid installment: late interest, interest, principal; overpayment beyond outstanding is rejected; loan becomes `paid` when all installments are paid.
- S6a Late interest = overdue installment unpaid (principal+interest) x (annual_rate x 1.5)/360 x days past due, accrued by a daily scheduled artisan command `loans:mark-overdue` that marks installments and the loan `overdue`; loan returns to `disbursed` when no installment is overdue.
- S7 Investments: fixed-term deposit ("Plazo fijo (CDT)"): open debiting an account, agreed rate, terms 90/180/360 days, settle at maturity, early cancellation forfeits 50% of earned interest.
- S7a CDT detail (agent-owned defaults): customer opens from own active non-internal account (debit) crediting an internal investment account, balanced idempotent ledger transaction; amount >= 100,000.00; terms 90|180|360 days; annual rate from config per term (e.g. 90: 9%, 180: 10%, 360: 11%); interest = principal x rate x days/360 (simple), rounded half-up 2 decimals; statuses active|matured|cancelled; daily scheduled command `investments:settle-matured` pays principal+interest back to the source account at maturity; early cancellation by the customer pays principal + 50% of interest accrued to date; new permission `manage-investments`(own) via existing request-style customer permission pattern; investments list/detail/open/cancel views; dashboard 'inversiones' entry becomes active.
- S8 Order: "Integridad → Pagos → Inversiones".

## Tasks
- T1 S1-S3 integrity constraints — worker + verify PASS — commit: 94a99e0
- T2 S4-S6 loan repayments — worker + verify PASS — commit: b43a490
- T3 S7 fixed-term deposits — worker + verify PASS — commit: 5ef553c

## Log
- L1 "si implementemoslo como modulos,, que necesitas?" Answers: CDT first product; French amortization; late interest + overdue state; order Integridad → Pagos → Inversiones.
- L3 Evidence: local DB account id 1 is internal (es_interna=1) with null customer_id by design; plain NOT NULL would break it, so S2 became a conditional CHECK. No duplicate receipt_number rows exist locally.
- L2 Defaults proposed and not objected: late rate 1.5x, CDT early-cancel penalty 50% of interest, terms 90/180/360.
