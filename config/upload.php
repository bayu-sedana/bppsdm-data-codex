<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran Berkas Unggahan (MB)
    |--------------------------------------------------------------------------
    |
    | Nilai di bawah dipakai oleh aturan validasi controller dan label pada
    | formulir unggah. Pastikan upload_max_filesize dan post_max_size pada
    | php.ini selalu lebih besar dari nilai terbesar di sini, karena PHP
    | menolak permintaan sebelum validasi aplikasi sempat berjalan.
    |
    */

    'quarterly_submission' => (int) env('UPLOAD_QUARTERLY_MAX_MB', 50),

    'monthly_submission' => (int) env('UPLOAD_MONTHLY_MAX_MB', 50),

    'quarterly_template' => (int) env('UPLOAD_QUARTERLY_TEMPLATE_MAX_MB', 50),

    'monthly_template' => (int) env('UPLOAD_MONTHLY_TEMPLATE_MAX_MB', 30),

    'master_wilayah_csv' => (int) env('UPLOAD_WILAYAH_MAX_MB', 20),

];
