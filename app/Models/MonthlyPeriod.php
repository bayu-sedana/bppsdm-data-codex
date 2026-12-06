<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyPeriod extends Model
{
    protected $fillable = ['tahun', 'bulan', 'is_extended', 'extended_by'];

    protected function casts(): array
    {
        return ['is_extended' => 'boolean'];
    }

    public function extender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'extended_by');
    }
}
