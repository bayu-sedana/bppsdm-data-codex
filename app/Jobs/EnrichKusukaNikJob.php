<?php

namespace App\Jobs;

use App\Models\QuarterlySubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class EnrichKusukaNikJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public QuarterlySubmission $submission)
    {
        $this->onQueue('kusuka-enrichment');
    }

    public function handle(): void
    {
        $source = match ($this->submission->nama_data) {
            'KELOMPOK_DISULUH' => ['quarterly_kelompok_disuluh', 'nik_ketua_kelompok'],
            'MASYARAKAT_DILATIH' => ['quarterly_masyarakat_dilatih', 'nik'],
            'PESERTA_DIDIK' => ['quarterly_peserta_didik', 'nik_kepala_keluarga'],
        };
        $now = now();
        $rows = DB::table($source[0])
            ->where('quarterly_submission_id', $this->submission->getKey())
            ->distinct()
            ->pluck($source[1])
            ->map(fn (string $nik): array => [
                'nik' => $nik,
                'kusuka_status_pencarian' => 'PENDING',
                'retry_count' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->all();

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('kusuka_nik_caches')->insertOrIgnore($chunk);
        }
    }
}
