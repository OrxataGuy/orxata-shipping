<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Fictional Carriers
    |--------------------------------------------------------------------------
    |
    | Garbí Express and Llevant Cargo do not exist: they are for the demo and
    | the tests. On a developer's machine they are always offered.
    |
    */

    'fictional' => env('CARRIERS_FICTIONAL', env('APP_ENV') === 'local'),

];
