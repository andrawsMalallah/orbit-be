<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Visitor address header
    |--------------------------------------------------------------------------
    |
    | Rate limits need the visitor's real IP address. Behind a proxy, only a
    | header that the proxy always overwrites can be trusted, because visitors
    | can send their own X-Forwarded-For. Leave this empty when there is no such
    | proxy, for example on a local computer.
    |
    */

    'client_ip_header' => env('CLIENT_IP_HEADER'),

    /*
    |--------------------------------------------------------------------------
    | Site name in emails
    |--------------------------------------------------------------------------
    |
    | Emails use the Site name setting. This is only used until it is saved.
    |
    */

    'default_site_name' => 'Orbit',

];
