<?php

return [
    'clinic_code' => env('PATIENT_PORTAL_CLINIC_CODE', 'DEFAULT-001'),
    // Demo credentials must never become a production login method.
    'demo_enabled' => env('PATIENT_PORTAL_DEMO_ENABLED', false),
    'wechat_mini_app_id' => env('WECHAT_MINI_APP_ID', ''),
    'wechat_mini_app_secret' => env('WECHAT_MINI_APP_SECRET', ''),
];
