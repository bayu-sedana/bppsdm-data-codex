<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyTemplateSheet extends Model
{
    protected $fillable = ['monthly_template_id', 'sheet_index', 'sheet_name', 'title_row_1'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplate::class, 'monthly_template_id');
    }

    public function columns(): HasMany
    {
        return $this->hasMany(MonthlyTemplateColumn::class)->orderBy('column_index');
    }
}
