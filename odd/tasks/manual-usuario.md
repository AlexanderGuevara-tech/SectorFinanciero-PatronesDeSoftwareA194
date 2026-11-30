# Manual de usuario con capturas
User manual (Spanish, .docx) covering every module, organized by role, with real screenshots taken from a separate demo database.

## Specs
- S1 (user, verbatim): "si te pido un manual de usuario con capturas de pantalla lo puedes hacer?" then "puedes usar el formato que quieras, y si necesito todos los modulos"
- S2 Data: screenshots come from a SEPARATE MySQL database `bancocore_manual_demo` filled with fictitious demo data. The user's database `bancocore` must never be migrated, seeded, wiped or written.
- S3 Content by role: Cliente (login, panel, cuentas, detalle, transferir, préstamos, inversiones), Analista (préstamos: aprobar/desembolsar, alertas de fraude, KYC, casos AML), Administrador (usuarios, roles, clientes persona/empresa, solicitudes de cuenta, bloquear/desbloquear, depósito, tokens API, adapter demo). Each section: purpose, numbered steps, one screenshot per key step with the relevant element highlighted, expected result and common error messages.
- S4 Output: `DOCUMENTACIÓN - ENTREGABLES/Manual de Usuario.docx`, screenshots in `DOCUMENTACIÓN - ENTREGABLES/capturas-manual/`. Cover, index, intro (roles and access), sections, FAQ/troubleshooting.

## Tasks
- T1 S1-S4 demo DB, screenshots, docx — worker — commit: not requested

## Log
- L1 (user, verbatim): see S1.
- L2 parent decision: separate demo DB (recommended option); user DB is `bancocore` on mysql; app URL http://localhost:8000.
