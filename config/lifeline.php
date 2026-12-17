<?php

return [
    /*
    | Lifeline approvals and un-tagging write the lifeline flag to Billing, so they are only
    | allowed on these days of the month (inclusive), e.g. the 7th to the 10th.
    */
    'window_start_day' => (int) env('LIFELINE_WINDOW_START_DAY', 7),
    'window_end_day' => (int) env('LIFELINE_WINDOW_END_DAY', 10),
];
