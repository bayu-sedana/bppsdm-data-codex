<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuarterlySubmission extends Model
{
    protected $fillable = [
        'satker_id', 'quarterly_template_id', 'nama_data', 'tahun', 'triwulan', 'file_path',
        'import_status', 'enrichment_status', 'total_rows', 'processed_rows', 'failed_rows',
        'error_message', 'uploaded_by',
        'link_check_status', 'link_check_cursor', 'link_check_total', 'link_check_failed', 'link_check_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'link_check_checked_at' => 'datetime',
        ];
    }

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(QuarterlyTemplate::class, 'quarterly_template_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function importRows(): HasMany
    {
        return $this->hasMany(QuarterlyImportRow::class, 'quarterly_submission_id')->orderBy('row_number');
    }
}
