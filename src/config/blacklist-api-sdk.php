<?php

return [
    'blacklist-server' => [
        'host' => env('RESOURCES_BLACKLIST_EXTERNAL_HOST', 'https://blacklist.dots.live/'),
        'token' => env('INTERNAL_GATEWAY_TOKEN'),
        /*
         * Seconds to wait for the blacklist service. The banned check runs inside phone verification and SMS sending,
         * so a hung connection must not hold the request until the Lambda limit. Empty or 0 falls back to the SDK
         * defaults (2 s / 5 s). Same keys as verification's config.
         */
        'connect_timeout_seconds' => env('RESOURCES_BLACKLIST_CONNECT_TIMEOUT_SECONDS', 2),
        'timeout_seconds' => env('RESOURCES_BLACKLIST_TIMEOUT_SECONDS', 5),
    ],
];
