<?php

// Landlord subscription plans. Prices are monthly, in AED. unit_limit counts units, rooms,
// partitions and beds together; null = unlimited. Change prices here; no Stripe setup needed
// (prices are sent to Stripe at checkout).
return [
    'trial_days' => 30,

    // Paying yearly costs this many months' price for 12 months (10 = two months free).
    'annual_months' => 10,

    'plans' => [
        'starter' => ['name' => 'Starter', 'price' => 49, 'unit_limit' => 10],
        'growth' => ['name' => 'Growth', 'price' => 149, 'unit_limit' => 50],
        'portfolio' => ['name' => 'Portfolio', 'price' => 349, 'unit_limit' => null],
    ],
];
