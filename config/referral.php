<?php

return [
    'bonus' => [
        'default_amount' => env('REFERRAL_BONUS_AMOUNT', 100),
        'experienced_amount' => env('REFERRAL_BONUS_EXPERIENCED', 150),
        'experienced_threshold' => env('REFERRAL_EXPERIENCED_THRESHOLD', 10),
    ],

    'eligibility' => [
        'min_account_age_days' => 7,
        'require_email_verification' => true,
        'exclude_banned_users' => true,
    ],

    'system' => [
        'allow_self_referral' => false,
        'max_referrals_per_user' => null,
        'referral_link_domain' => env('REFERRAL_LINK_DOMAIN', 'https://example.com'),
    ],

    'email' => [
        'send_welcome_email' => true,
        'send_referrer_notification' => true,
        'admin_notification_email' => env('ADMIN_EMAIL', 'admin@example.com'),
    ],

    'features' => [
        'enable_referral_stats' => true,
        'enable_bulk_operations' => false,
        'enable_detach' => false,
    ],
];
