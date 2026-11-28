# Customer KYC onboarding (Colombia)

Natural-person and company onboarding with Colombian KYC data; account applications only reference already-registered customers.
Branch: `feat/banking-workflows`.

## Specs

- S1: "necesito una vista en donde se pueda crear el cliente, y se le pidan los datos como si fuera un banco real" — wizard for natural persons (identity, address, economic profile, confirmation).
- S2: "en el telefono solicitado es formato colombiano, igual la nacionalidad por defecto es Colombiana".
- S3: "en el domicilio debe ser con ciudades y departamentos de colombia".
- S4: documents CC, CE, PA, PPT and income currency COP/USD (user answered "si" to the proposal).
- S5: "faltan los menus de todos los modulos" — every authenticated screen shows the full module menu.
- S6: "al Solicitar apertura de cuenta no se debe pedir los datos del cliente porque ya esta creado no?" — the account application selects an existing customer; no inline customer data; approval never creates customers.
- S7: user chose "Todo con cliente existente": companies too — a company (persona jurídica) KYC onboarding is required first (NIT, legal representative, CIIU activity), and empresarial accounts are opened only for registered company customers.

## Tasks

- T0 [S1-S5] inline — person KYC wizard + unified menu (done before tracking) — commits: see Log L8
- T1 [S7] inline — company customer KYC onboarding (migration, domain, request, wizard, tests) — commit: pending
- T2 [S6-S7] inline — account application selects existing customer; family must match customer type; approval uses the stored customer; remove dead `PeticionAbrirCuenta` — commit: pending

## Log

- L1: "necesito una vista en donde se pueda crear el cliente, y se le pidan los datos como si fuera un banco real"
- L2: user picked Venezuela, blocks Identidad/Domicilio/Perfil económico, step wizard; later corrected to Colombia (L3-L5).
- L3: "en el telefono solicitado es formato colombiano, igual la nacionalidad por defecto es Colombiana"
- L4: "en el domicilio debe ser con ciudades y departamentos de colombia"
- L5: "si" (documents CC/CE/PA/PPT and COP)
- L6: "faltan los menus de todos los modulos"
- L7: "al Solicitar apertura de cuenta no se debe pedir los datos del cliente porque ya esta creado no?" → "Todo con cliente existente".
- L8: Exploration: `POST /accounts` is `ControladorSolicitudesCuenta::store`; `PeticionAbrirCuenta` is unused; approval creates customers inline at `ControladorSolicitudesCuenta.php:81-89` (KYC bypass).
