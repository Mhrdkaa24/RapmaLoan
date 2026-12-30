<?php

return [
    'admin_wa' => env('RAPMA_ADMIN_WA', '6281234567890'),
    'denda_per_hari' => (int) env('RAPMA_DENDA_PER_HARI', 5000),
    'pending_expired_days' => (int) env('RAPMA_PENDING_EXPIRED_DAYS', 3),
];
