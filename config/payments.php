<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Manual advance-payment receiving numbers
    |--------------------------------------------------------------------------
    |
    | Advance payments are manual records only (no live gateway). Set the
    | real bKash / Nagad numbers Moin confirms in .env; until then they
    | stay empty and the booking page says the number is not published
    | yet instead of showing an invented one.
    |
    */
    'bkash_number' => env('BKASH_NUMBER'),
    'nagad_number' => env('NAGAD_NUMBER'),
];
