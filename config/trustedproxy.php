<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Who may tell the app the client's real IP and whether it uses HTTPS. The
    | rate limits depend on it. On Vercel the container only receives traffic
    | through its proxy, so "*" is right there. Leave it empty anywhere else:
    | otherwise anybody could fake their IP with a header.
    |
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
