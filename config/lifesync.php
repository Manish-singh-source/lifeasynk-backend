<?php

return [
    // Address of the user web panel, used in emailed links.
    'web_url' => env('LIFESYNC_WEB_URL', 'http://localhost:5173'),

    // Address of the admin panel. It is the same build for now.
    'admin_url' => env('LIFESYNC_ADMIN_URL', env('LIFESYNC_WEB_URL', 'http://localhost:5173')),

    // The clock used for monthly business reports and the audit log filter. Customers have their own.
    'timezone' => env('LIFESYNC_TIMEZONE', 'Asia/Kolkata'),

    // "simulate" makes every payment succeed with no money moving. Anything else sells nothing.
    'payments' => env('LIFESYNC_PAYMENTS', in_array(env('APP_ENV'), ['local', 'testing'], true) ? 'simulate' : 'none'),

    'privacy_notice_version' => '1.0',

    'code_minutes' => 10,

    'admin_max_tries' => 5,
    'admin_lock_minutes' => 15,
    'admin_token_hours' => 8,

    // Swagger page. On for local use only unless switched on.
    'api_docs' => env('API_DOCS_ENABLED', env('APP_ENV') === 'local'),
];
