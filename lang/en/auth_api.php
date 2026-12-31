<?php

return [
    'invalid_credentials' => 'The email, password or code is not correct.',
    'account_suspended' => 'This account is suspended. Please contact support.',
    'account_locked' => 'Too many failed tries. Try again in a few minutes.',
    'device_required' => 'Device details are required.',
    'device_code_required' => 'We emailed you a code. Enter it to use this phone.',
    'invalid_code' => 'The code is wrong or has expired.',
    'invalid_token' => 'This reset link is wrong or has expired.',
    'code_sent' => 'If your email is not yet verified, a code has been sent.',
    'reset_link_sent' => 'If an account exists for this email, a reset link has been sent.',
    'password_reset' => 'Your password has been changed.',
    'admin_reset_sent' => 'The reset link has been sent to the user.',
    'forbidden' => 'You cannot do this.',
    'unauthenticated' => 'Please sign in.',
    'not_found' => 'Not found.',
    'too_many_requests' => 'Too many requests. Please wait and try again.',
    'csrf_mismatch' => 'Your session has expired. Please reload and try again.',

    'mail' => [
        'verify_email' => ['subject' => 'Verify your LifeSync email', 'line' => 'Your verification code is:'],
        'new_device' => ['subject' => 'Your LifeSync sign-in code', 'line' => 'Enter this code to sign in on your new phone:'],
        'expires' => 'The code expires in :minutes minutes.',
    ],
];
