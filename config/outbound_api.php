<?php

return [
    'jwt_secret' => env('OUTBOUND_API_JWT_SECRET') ?: env('APP_KEY'),
    'jwt_ttl' => (int) env('OUTBOUND_API_JWT_TTL', 3600),
    'jwt_issuer' => env('OUTBOUND_API_JWT_ISSUER', env('APP_URL', 'http://localhost')),
    'jwt_audience' => 'pradata-mq-outbound-api',
];
