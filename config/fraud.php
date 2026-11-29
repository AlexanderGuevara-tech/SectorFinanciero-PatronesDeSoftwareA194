<?php

/*
|--------------------------------------------------------------------------
| Real-time fraud detection
|--------------------------------------------------------------------------
|
| Every transfer is scored synchronously before it is committed. Each rule
| that triggers adds its points; the total decides the outcome:
| score >= block  -> transfer rejected (fraud_suspected) and alert recorded
| score >= alert  -> transfer allowed and alert recorded for review
| otherwise       -> transfer allowed, nothing recorded
|
*/

return [
    'thresholds' => [
        'alert' => (int) env('FRAUD_ALERT_THRESHOLD', 30),
        'block' => (int) env('FRAUD_BLOCK_THRESHOLD', 70),
    ],

    'rules' => [
        'high_amount' => [
            'points' => 40,
            'thresholds' => ['COP' => '5000000.00', 'USD' => '1000.00'],
        ],
        'velocity' => [
            'points' => 40,
            'max_previous' => 5,
            'window_minutes' => 10,
        ],
        'unusual_amount' => [
            'points' => 30,
            'multiplier' => '5',
            'min_history' => 3,
        ],
        'new_beneficiary' => [
            'points' => 20,
            'thresholds' => ['COP' => '1000000.00', 'USD' => '250.00'],
        ],
        'recent_account' => [
            'points' => 10,
            'min_days' => 7,
        ],
    ],
];
