<?php

return [
    'damage_approval_threshold' => (float) env('INVENTORY_DAMAGE_APPROVAL_THRESHOLD', 500),
    'reservation_ttl_minutes' => (int) env('INVENTORY_RESERVATION_TTL_MINUTES', 120),
    'expiry_alert_days' => (int) env('INVENTORY_EXPIRY_ALERT_DAYS', 90),
    'trace_provider' => env('INVENTORY_TRACE_PROVIDER', 'fake_mashangfangxin'),
];
