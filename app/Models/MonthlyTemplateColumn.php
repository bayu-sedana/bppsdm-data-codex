<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyTemplateColumn extends Model
{
    protected $fillable = [
        'monthly_template_sheet_id', 'column_index', 'column_name', 'wilayah_level', 'has_source_reference',
    ];

    protected function casts(): array
    {
        return ['has_source_reference' => 'boolean'];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplateSheet::class, 'monthly_template_sheet_id');
    }

    public function references(): HasMany
    {
        return $this->hasMany(MonthlyTemplateReference::class);
    }
}
