<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satker extends Model
{
    protected $fillable = ['kode', 'nama'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function monthlyTemplates(): HasMany
    {
        return $this->hasMany(MonthlyTemplate::class);
    }

    public function quarterlyTemplates(): HasMany
    {
        return $this->hasMany(QuarterlyTemplate::class);
    }

    public function monthlySubmissions(): HasMany
    {
        return $this->hasMany(MonthlySubmission::class);
    }
}
