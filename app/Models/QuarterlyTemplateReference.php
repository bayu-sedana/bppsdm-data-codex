<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuarterlyTemplateReference extends Model
{
    protected $fillable = ['quarterly_template_id', 'column_name', 'allowed_value'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(QuarterlyTemplate::class, 'quarterly_template_id');
    }
}
