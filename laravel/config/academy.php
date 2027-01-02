<?php
return [
    'hosted' => env('COURSIQ_HOSTED', false),
    'secret' => env('STRIPE_SECRET'),
    'webhook' => env('STRIPE_WEBHOOK_SECRET'),
];
