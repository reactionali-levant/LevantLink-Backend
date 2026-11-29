<?php

declare(strict_types=1);

return [
    /** Mirror of config/excel_lab.php enabled flag for billing docs. */
    'excel_lab_enabled' => (bool) env('EXCEL_LAB_ENABLED', false),
    'mailbox_email_domain' => env('ACCOUNTS_BILLING_EMAIL_DOMAIN', 'shamstar.site'),

    'provider_billing' => [
        /*
         * Calendar used to file supplier payments into days and months.
         * Distinct from APP_TIMEZONE on purpose — see ProviderBillingBusinessTime.
         */
        'business_timezone' => env('PROVIDER_BILLING_BUSINESS_TIMEZONE', 'Europe/Istanbul'),

        /** Hard ceiling for UsdAmount capture (whole dollars). */
        'amount_max_dollars' => (int) env('PROVIDER_BILLING_AMOUNT_MAX_DOLLARS', 999999),

        'page_size' => 50,

        'export_row_limit' => (int) env('PROVIDER_BILLING_EXPORT_ROW_LIMIT', 20000),

        'breakdown' => [
            'rare_min_sample' => 10,
            'rare_max_count' => 2,
        ],

        'evidence' => [
            'max_bytes' => 10 * 1024 * 1024,
            'max_files_per_upload' => 20,
            'max_files_per_day' => 60,
        ],
    ],
];
