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

    /*
    | Who processes an approved MRF from the Pending page, by user id. Both also
    | need the material-requisition-form-process permission.
    | Step 1 (CETD SPRC): sets the request type.
    | Step 2 (CETD Dexter): assigns the WO no., MRV and SERIV numbers.
    */
    'processors' => [
        'request_type_assigner_user_id' => env('MRF_REQUEST_TYPE_ASSIGNER_USER_ID'),
        'processor_user_id' => env('MRF_PROCESSOR_USER_ID'),
    ],

    /*
    | A requester cannot submit a new MRF while they have this many MRFs not yet
    | fully liquidated, or while one has been "For Liquidation" this many days.
    */
    'request_limits' => [
        'max_unliquidated_requests' => (int) env('MRF_MAX_UNLIQUIDATED_REQUESTS', 10),
        'liquidation_days' => (int) env('MRF_LIQUIDATION_DAYS', 30),
    ],
];
