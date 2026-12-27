<?php
/*
 * HOW TO USE THIS FILE
 * 1. Copy it and name the copy "integration.php" (same folder).
 * 2. Put your real details in the COPY, not in this file.
 *
 * integration.php is listed in .gitignore, so GitHub never receives your keys.
 */

return [
    // Salon time zone. Cal.com stores times in UTC, so we must state ours.
    'timezone' => 'Asia/Kuala_Lumpur',

    'calcom_base_url' => 'https://api.cal.com/v2',

    // One block per stylist. Each stylist has their own Cal.com account.
    'stylists' => [
        [
            'name' => 'Aina Sofea',
            'email' => 'stylist1@example.com',
            'calcom_username' => 'your-first-calcom-username',
            'event_slug' => 'salon-appointment',
            'api_key' => 'cal_live_PASTE_KEY_1',
        ],
        [
            'name' => 'Daniel Lim',
            'email' => 'stylist2@example.com',
            'calcom_username' => 'your-second-calcom-username',
            'event_slug' => 'salon-appointment',
            'api_key' => 'cal_live_PASTE_KEY_2',
        ],
        [
            'name' => 'Mei Ling',
            'email' => 'stylist3@example.com',
            'calcom_username' => 'your-third-calcom-username',
            'event_slug' => 'salon-appointment',
            'api_key' => 'cal_live_PASTE_KEY_3',
        ],
    ],

    // From the Brevo account that owns the sender email in BrevoAdapter.php.
    'brevo_api_key' => 'PASTE_BREVO_KEY',
];
