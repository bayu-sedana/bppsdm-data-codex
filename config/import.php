<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Pembacaan Berkas Excel
    |--------------------------------------------------------------------------
    |
    | PhpSpreadsheet menolak membaca berkas bila satu anggota zip di dalamnya
    | (misalnya xl/worksheets/sheet1.xml) membengkak melebihi batas ini.
    | Nilai bawaan pustaka hanya seperempat memory_limit, sehingga file besar
    | gagal walau batas unggah sudah dinaikkan.
    |
    */

    'max_member_bytes' => (int) env('IMPORT_MAX_MEMBER_BYTES', 512 * 1024 * 1024),

    /*
    |--------------------------------------------------------------------------
    | Batas Waktu Job Impor
    |--------------------------------------------------------------------------
    |
    | Nilai ini harus lebih kecil daripada DB_QUEUE_RETRY_AFTER. Bila tidak,
    | job yang masih berjalan dianggap kedaluwarsa dan dapat diambil worker
    | lain sehingga berkas yang sama diproses dua kali.
    |
    */

    'timeout' => (int) env('IMPORT_TIMEOUT', 1800),

    /*
    |--------------------------------------------------------------------------
    | Ukuran Potongan Baris
    |--------------------------------------------------------------------------
    |
    | Jumlah baris yang diproses per putaran pada job pemeriksaan tautan.
    |
    */

    'chunk_size' => (int) env('IMPORT_CHUNK_SIZE', 500),

    /*
    |--------------------------------------------------------------------------
    | Interval Penulisan Progres
    |--------------------------------------------------------------------------
    |
    | Jumlah baris yang diperiksa sebelum progres ditulis ke database. Nilai
    | kecil membuat progres lebih halus, tetapi menambah jumlah update.
    |
    */

    'progress_interval' => (int) env('IMPORT_PROGRESS_INTERVAL', 250),

];
