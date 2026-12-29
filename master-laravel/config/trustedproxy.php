<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted proxies
    |--------------------------------------------------------------------------
    |
    | Only for a server behind a load balancer or a service such as Cloudflare:
    | their IP addresses or ranges, separated by commas. Without it, every
    | visitor seems to have the address of the proxy, and shares its sign-in
    | limit. Leave it empty when visitors reach the server directly, because
    | a trusted address can claim to be any visitor.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];
