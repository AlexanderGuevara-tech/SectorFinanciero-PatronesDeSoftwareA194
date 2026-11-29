# Customer transfers from the account detail page
Let a customer user with balance transfer from their own account to any active bank account through a web form,
reusing the existing transfer pipeline (validation chain, KYC/limit/fraud policy, ledger, idempotency).

## Specs
- S1 (user, verbatim): "si, que un cliente con saldo pueda hacer transferencias" — answering: "puedo agregar un formulario de transferencia en el detalle de la cuenta que use la ruta web que ya existe."
- S2 (user decision): destination "Cualquier cuenta activa del banco" — "Ingresa el número de cuenta destino; incluye cuentas de otros clientes (más realista, el antifraude cuida)."
- S3 (user decision): form location "En el detalle de la cuenta" — "Formulario en /accounts/{id} cuando el usuario es dueño de la cuenta."
- S4 Security: a customer may only use as source an account whose customer_id equals their user's customer_id; any other source is rejected (403 or out_of_scope) and stores nothing. Destination must exist, be active and have the same currency. Officers with manage-accounts keep their current behavior unchanged.
- S5 The form shows source account (fixed), destination account number, amount with two decimals, currency of the account, and a hidden unique request_key; success and every failure (insufficient balance, fraud_suspected, limit, blocked account, etc.) show a readable Spanish message on the account page.
- S6 Transfers by customers go through the same fraud engine (RiesgoPorReglas), so alerts/blocks apply.

## Tasks
- T1 S1-S6 authorization + scope for customer source, form in accounts/show, controller/route wiring, tests — worker — commit: see git log (feat(accounts): customer transfers)

## Log
- L1 (user, verbatim): "si, que un cliente con saldo pueda hacer transferencias"
- L2 decisions: destination any active account; form in account detail page.
