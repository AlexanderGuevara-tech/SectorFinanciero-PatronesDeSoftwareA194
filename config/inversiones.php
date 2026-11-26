<?php

return [
    // Existing internal CORE account (es_interna = 1) that holds fixed-term deposit funds.
    'account_id' => env('INVESTMENT_ACCOUNT_ID'),

    'currency' => 'COP',

    'min_amount' => '100000.00',

    // Educational example only: annual simple rate per term in days, never commercial terms.
    'rates' => [
        90 => '0.0900',
        180 => '0.1000',
        360 => '0.1100',
    ],
];
