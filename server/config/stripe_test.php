<?php

return [
    'enabled' => env('STRIPE_TEST_ENABLED', false),
    'key' => env('STRIPE_TEST_SECRET'),
    'webhook' => env('STRIPE_TEST_WEBHOOK_SECRET'),
];
