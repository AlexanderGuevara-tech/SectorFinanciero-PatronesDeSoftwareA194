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
- S7 Investments: fixed-term deposit ("Plazo fijo (CDT)"): open debiting an account, agreed rate, terms 90/180/360 days, settle at maturity, early cancellation forfeits 50% of earned interest.
- S8 Order: "Integridad → Pagos → Inversiones".

## Tasks
- T1 S1-S3 integrity constraints — inline — commit: pending
- T2 S4-S6 loan repayments — pending — commit: pending
- T3 S7 fixed-term deposits — pending — commit: pending

## Log
- L1 "si implementemoslo como modulos,, que necesitas?" Answers: CDT first product; French amortization; late interest + overdue state; order Integridad → Pagos → Inversiones.
- L3 Evidence: local DB account id 1 is internal (es_interna=1) with null customer_id by design; plain NOT NULL would break it, so S2 became a conditional CHECK. No duplicate receipt_number rows exist locally.
- L2 Defaults proposed and not objected: late rate 1.5x, CDT early-cancel penalty 50% of interest, terms 90/180/360.
