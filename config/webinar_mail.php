<?php

return [
    'from_address' => env('WEBINAR_MAIL_FROM_ADDRESS'),
    'from_name' => env('WEBINAR_MAIL_FROM_NAME', 'Admin Webinar Scriptiva'),
    'smtp' => [
        'transport' => 'smtp',
        'scheme' => env('WEBINAR_MAIL_SCHEME', 'smtp'),
        'host' => env('WEBINAR_MAIL_HOST'),
        'port' => (int) env('WEBINAR_MAIL_PORT', 587),
        'username' => env('WEBINAR_MAIL_USERNAME'),
        'password' => env('WEBINAR_MAIL_PASSWORD'),
        'timeout' => 10,
        'require_tls' => true,
    ],
];
