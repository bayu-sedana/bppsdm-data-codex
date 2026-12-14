<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlySubmission extends Model
{
    protected $fillable = [
        'satker_id', 'monthly_template_id', 'tahun', 'bulan', 'file_path', 'status',
        'error_message', 'total_rows', 'processed_rows', 'failed_rows', 'uploaded_by',
    ];

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MonthlyTemplate::class, 'monthly_template_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(MonthlyRow::class);
    }

    public function importRows(): HasMany
    {
        return $this->hasMany(MonthlyImportRow::class);
    }

    public function hasWorkingFile(): bool
    {
        return $this->status === 'failed' && $this->failed_rows > 0;
    }
}
