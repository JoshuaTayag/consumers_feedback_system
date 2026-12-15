<?php

return [
    /*
     * Limits for users with the TSD role. Read through config() so they keep working
     * when the config is cached in production (env() returns null there).
     */
    'tsd_limits' => [
        // How many unliquidated requests one requester may have open at a time.
        'max_open_requests' => (int) env('TSD_KWH_METER_MAX_REQUESTS', 4),

        // How many meters one request may ask for.
        'max_meters_per_request' => (int) env('TSD_MAX_METER_REQUEST', 10),
    ],
];
