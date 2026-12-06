<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonthlyTemplateReference extends Model
{
    protected $fillable = ['monthly_template_column_id', 'allowed_value'];

    public function column(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplateColumn::class, 'monthly_template_column_id');
    }
}
