<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KusukaNikCache extends Model
{
    protected $table = 'kusuka_nik_caches';

    protected $primaryKey = 'nik';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'nik', 'kusuka_status_pencarian', 'kusuka_no_kusuka', 'kusuka_nama_pelaku_kp',
        'kusuka_jenis_pelaku_kp', 'kusuka_profesi_utama_text', 'kusuka_prov_text',
        'kusuka_kab_text', 'kusuka_bentuk_bu_text', 'kusuka_status_text',
        'kusuka_desil_nasional', 'retry_count', 'last_checked_at',
    ];

    protected function casts(): array
    {
        return ['last_checked_at' => 'datetime'];
    }
}
