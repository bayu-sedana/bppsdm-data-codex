<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyImportRow extends Model
{
    public const GAGAL_COLUMN = 'gagal_import';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['payload' => 'array', 'row_number' => 'integer'];
    }
}
