<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Kebijakan Keamanan Akun
    |--------------------------------------------------------------------------
    */

    // Percobaan login gagal per kombinasi email + IP sebelum dikunci sementara.
    'login_max_attempts' => (int) env('RAPMA_LOGIN_MAX_ATTEMPTS', 5),
    'login_lock_seconds' => (int) env('RAPMA_LOGIN_LOCK_SECONDS', 900),

    // Paksa HTTPS dan HSTS saat aplikasi berada di produksi.
    'force_https' => (bool) env('RAPMA_FORCE_HTTPS', env('APP_ENV') === 'production'),
];
