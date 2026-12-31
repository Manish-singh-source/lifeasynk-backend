<?php

return [
    // Address of the user web panel, used in the password reset link.
    'web_url' => env('LIFESYNC_WEB_URL', 'http://localhost:5173'),

    'privacy_notice_version' => '1.0',

    'code_minutes' => 10,

    'admin_max_tries' => 5,
    'admin_lock_minutes' => 15,
    'admin_token_hours' => 8,

    // Swagger page. On for local use only unless switched on.
    'api_docs' => env('API_DOCS_ENABLED', env('APP_ENV') === 'local'),
];
