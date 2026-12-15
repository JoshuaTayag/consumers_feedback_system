<?php

return [
    /*
    | Who approves an MRF liquidation, by user id (users table).
    | Step 1: the warehouse custodian confirms the returned materials.
    | Step 2: the auditor gives the final approval.
    | Set them in .env, then run `php artisan config:cache` if config is cached.
    */
    'liquidation_approvers' => [
        'confirmer_user_id' => env('MRF_LIQUIDATION_CONFIRMER_USER_ID'),
        'auditor_user_id' => env('MRF_LIQUIDATION_AUDITOR_USER_ID'),
    ],
];
