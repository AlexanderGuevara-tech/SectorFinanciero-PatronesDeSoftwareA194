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
];
