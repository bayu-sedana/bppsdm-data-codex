<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuarterlyTemplate extends Model
{
    protected $fillable = ['satker_id', 'nama_data', 'version', 'file_path', 'is_active', 'uploaded_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function references(): HasMany
    {
        return $this->hasMany(QuarterlyTemplateReference::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(QuarterlySubmission::class);
    }
}
