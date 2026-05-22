<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chrome extension client identification
    |--------------------------------------------------------------------------
    | Set EXTENSION_CHROME_ID after publishing to Chrome Web Store.
    | Leave empty in development to skip ID validation.
    */
    'chrome_extension_id' => env('EXTENSION_CHROME_ID', ''),

    'min_extension_version' => env('EXTENSION_MIN_VERSION', '1.0.0'),

    /*
    |--------------------------------------------------------------------------
    | Proxy session lifetime (seconds)
    |--------------------------------------------------------------------------
    */
    'session_ttl_seconds' => (int) env('EXTENSION_PROXY_SESSION_TTL', 900),
    'heartbeat_interval_seconds' => (int) env('EXTENSION_PROXY_HEARTBEAT_INTERVAL', 60),
    'heartbeat_grace_seconds' => (int) env('EXTENSION_PROXY_HEARTBEAT_GRACE', 120),

    /*
    |--------------------------------------------------------------------------
    | Access control
    |--------------------------------------------------------------------------
    */
    'max_active_sessions_per_user' => (int) env('EXTENSION_PROXY_MAX_SESSIONS_PER_USER', 1),
    'require_subscription' => (bool) env('EXTENSION_PROXY_REQUIRE_SUBSCRIPTION', false),

    /*
    |--------------------------------------------------------------------------
    | Proxy node authentication (VPS → panel validate endpoint)
    |--------------------------------------------------------------------------
    */
    'proxy_node_token' => env('EXTENSION_PROXY_NODE_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Redis key prefix
    |--------------------------------------------------------------------------
    */
    'redis_prefix' => env('EXTENSION_REDIS_PREFIX', 'ext:proxy:'),

];
