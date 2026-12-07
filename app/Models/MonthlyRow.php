<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['monthly_submission_id', 'monthly_template_sheet_id', 'row_number'];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(MonthlySubmission::class);
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplateSheet::class, 'monthly_template_sheet_id');
    }

    public function cells(): HasMany
    {
        return $this->hasMany(MonthlyCell::class);
    }
}
