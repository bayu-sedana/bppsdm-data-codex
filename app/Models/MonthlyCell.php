<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyCell extends Model
{
    public $timestamps = false;

    protected $fillable = ['monthly_row_id', 'monthly_template_column_id', 'cell_value'];

    public function row(): BelongsTo
    {
        return $this->belongsTo(MonthlyRow::class, 'monthly_row_id');
    }

    public function column(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplateColumn::class, 'monthly_template_column_id');
    }
}
