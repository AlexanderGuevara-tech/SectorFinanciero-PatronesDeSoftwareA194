# Fraud detection (real-time)
Replace the always-allow `RiesgoSimulado` binding with a rule-based fraud engine that scores each transfer synchronously,
blocks or alerts on suspicious operations, persists alerts, and lets an authorized analyst review them.

## Specs
- S1 (user objective, verbatim): "Implementar mecanismos de detección de fraude en tiempo real, capaces de analizar las transacciones e identificar operaciones potencialmente sospechosas para generar alertas o acciones preventivas."
- S2 Rules engine: every transfer is evaluated before it is committed by configurable rules (high amount, velocity, unusual amount vs history, new beneficiary with significant amount, recently opened source account). Each rule contributes points; the engine returns a score, a decision (allow / alert / block) and the findings.
- S3 Preventive action: decision block rejects the transfer with `TipoFalloOperacion::FraudSuspected` without mutating balances or ledger.
- S4 Alerts: alert and block decisions persist a fraud alert (actor, accounts, currency, amount, score, decision, findings, status `open`) and dispatch an `AlertaFraudeGenerada` event. Allow decisions persist nothing.
- S5 Review: users with permission `manage-fraud` list alerts and resolve an open alert as `confirmed` or `dismissed` with a note; the reviewer and timestamp are recorded. Users without the permission get 403.
- S6 Thresholds and points live in `config/fraud.php`; the dashboard Fraude module becomes active.

## Tasks
- T1 S1-S4,S6 engine, rules, alert persistence, event, container binding, tests — inline — commit: 5627974
- T2 S5-S6 permission, routes, controller, view, dashboard module, tests — inline — commit: 09ecc9d

## Log
- L1 (user, verbatim): "implementarlo" — referring to: "Implementar mecanismos de detección de fraude en tiempo real, capaces de analizar las transacciones e identificar operaciones potencialmente sospechosas para generar alertas o acciones preventivas."
- L2 decision: keep `PuertoRiesgoTransferencia::seguro()` contract unchanged (consumed by `PoliticaValidacionExterna` and tests); the new adapter `RiesgoPorReglas` implements it. `RiesgoSimulado` stays for tests.
- L3 verify (gentle-ai-verify): S1-S6 met; fixed advisories 1-3 (alert left on limit rejection, event before commit, duplicate alerts on retry); open: velocity read without lock, default thresholds block new accounts sending >=5M COP to new beneficiaries.
