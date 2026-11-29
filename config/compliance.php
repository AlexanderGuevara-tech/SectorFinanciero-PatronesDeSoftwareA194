<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Listas restrictivas simuladas
    |--------------------------------------------------------------------------
    | Números de documento (solo dígitos para NIT) usados por el adapter simulado
    | de listas restrictivas. No es una integración real con listas oficiales.
    */
    'lists' => [
        'pep' => array_filter(explode(',', (string) env('COMPLIANCE_PEP_LIST', '70000001'))),
        'sanctions' => array_filter(explode(',', (string) env('COMPLIANCE_SANCTIONS_LIST', '90000009'))),
    ],

    /*
    |--------------------------------------------------------------------------
    | Monitoreo AML simulado
    |--------------------------------------------------------------------------
    | Reglas evaluadas por `aml:monitor` sobre líneas de ledger de cuentas de
    | clientes (las cuentas internas se excluyen). Umbrales ilustrativos, no
    | regulatorios. Montos como string decimal.
    */
    'aml' => [
        'monitored_kinds' => ['cash_deposit', 'transfer', 'loan_disbursement', 'loan_payment'],
        'structuring' => [
            'thresholds' => ['COP' => '10000000.00', 'USD' => '10000.00'],
            'margin_percent' => '10',
            'min_count' => 3,
            'window_days' => 7,
        ],
        'income_mismatch' => [
            'multiplier' => '3',
            'window_days' => 30,
        ],
        'high_risk_large_movement' => [
            'thresholds' => ['COP' => '20000000.00', 'USD' => '20000.00'],
            'window_days' => 30,
        ],
    ],
];
