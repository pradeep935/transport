<?php

return [
    'ttl_seconds' => 300,
    'resend_seconds' => 30,
    'max_attempts' => 5,
    'max_per_hour' => 5,   // per mobile number or email

    /*
     * Until an SMS provider is connected: this code is accepted as the mobile OTP when registering
     * and starting a trip, and no SMS is sent. Never used for login or password reset, where a known
     * code would open anyone's account. Empty turns it off.
     */
    'mobile_test_code' => env('OTP_MOBILE_TEST_CODE'),

    /* Sender address for PHP mail(), used while no SMTP account is saved in the admin panel. */
    'php_mail_from' => env('OTP_PHP_MAIL_FROM'),
];
