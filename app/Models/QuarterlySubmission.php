<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuarterlySubmission extends Model
{
    protected $fillable = [
        'satker_id', 'quarterly_template_id', 'nama_data', 'tahun', 'triwulan', 'file_path',
        'import_status', 'enrichment_status', 'total_rows', 'processed_rows', 'error_message', 'uploaded_by',
    ];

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
}
