<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris yang diperiksa saat impor triwulanan. gagal_import bernilai null
 * berarti baris tersebut lolos validasi.
 */
class QuarterlyImportRow extends Model
{
    protected $fillable = [
        'quarterly_submission_id', 'row_number', 'payload', 'gagal_import',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'row_number' => 'integer',
        ];
    }
}
