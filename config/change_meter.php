<?php

return [
    /*
    | Employees printed as signatories on the change meter request PDF report,
    | found by first name in the employees table.
    */
    'report_signatories' => [
        'checked_by' => env('CHANGE_METER_REPORT_CHECKED_BY', 'Elma'),
        'noted_by' => env('CHANGE_METER_REPORT_NOTED_BY', 'Ghanda'),
        'approved_by' => env('CHANGE_METER_REPORT_APPROVED_BY', 'Ana Maria Lourdes'),
    ],
];
