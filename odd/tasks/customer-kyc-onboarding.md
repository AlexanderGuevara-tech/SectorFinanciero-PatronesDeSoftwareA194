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

- T0 [S1-S5] inline — person KYC wizard + unified menu — commits: d8bf2ae, 47d798d
- T1 [S7] inline + worker — company customer KYC onboarding. Done inline: tests `tests/Feature/AltaEmpresaKycTest.php` (RED), migration `2026_11_28_000002_add_company_profile_to_customers_table.php`, `Nit`, `PerfilEmpresa`, `Cliente::tipo()/esEmpresa()/perfilEmpresa()`, repository mapping. Remaining: request `PeticionEmpresaCrear` (NIT 9-10 digits, DV via `Nit::digitoVerificacion`, legal forms catalog incl. 'sas' => 'Sociedad por Acciones Simplificada (S.A.S.)', CIIU 4 digits, incorporation date not future, legal rep with person document types, address/phone/currency rules shared with `PeticionClienteCrear`), controller `createEmpresa/storeEmpresa`, routes `admin.clientes.empresa.create` (GET /admin/clientes/crear-empresa) and `admin.clientes.empresa.store` (POST /admin/clientes/empresas), wizard view (steps: Datos de la empresa, Domicilio, Representante legal, Perfil financiero, Confirmación) reusing the person wizard partials/JS, index link "Nueva empresa" — commit: see git log (feat(customers): add company KYC onboarding)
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
