<?php

namespace App\Jobs;

use App\Exceptions\KusukaApiException;
use App\Exceptions\KusukaTransientException;
use App\Models\KusukaNikCache;
use App\Models\QuarterlySubmission;
use App\Services\KusukaApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class EnrichKusukaNikJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const RATE_LIMIT_KEY = 'kusuka-api-lookups';

    public int $tries = 0;

    public int $timeout = 75;

    public ?string $afterNik = null;

    public ?string $currentNik = null;

    public int $currentAttempt = 0;

    /** @var array<string, array{table: string, nik: string}> */
    private const SOURCES = [
        'KELOMPOK_DISULUH' => ['table' => 'quarterly_kelompok_disuluh', 'nik' => 'nik_ketua_kelompok'],
        'MASYARAKAT_DILATIH' => ['table' => 'quarterly_masyarakat_dilatih', 'nik' => 'nik'],
        'PESERTA_DIDIK' => ['table' => 'quarterly_peserta_didik', 'nik' => 'nik_kepala_keluarga'],
    ];

    /** @var array<string, array<int, string>> */
    private const RESULT_FIELDS = [
        'kusuka_no_kusuka' => ['no_kusuka', 'kusuka_no_kusuka'],
        'kusuka_nama_pelaku_kp' => ['nama_pelaku_kp', 'kusuka_nama_pelaku_kp'],
        'kusuka_jenis_pelaku_kp' => ['jenis_pelaku_kp', 'kusuka_jenis_pelaku_kp'],
        'kusuka_profesi_utama_text' => ['profesi_utama_text', 'kusuka_profesi_utama_text'],
        'kusuka_prov_text' => ['prov_text', 'kusuka_prov_text'],
        'kusuka_kab_text' => ['kab_text', 'kusuka_kab_text'],
        'kusuka_bentuk_bu_text' => ['bentuk_bu_text', 'kusuka_bentuk_bu_text'],
        'kusuka_status_text' => ['status_text', 'kusuka_status_text'],
        'kusuka_desil_nasional' => ['desil_nasional', 'kusuka_desil_nasional'],
    ];

    public function __construct(public QuarterlySubmission $submission, public bool $retryOnly = false)
    {
        $this->onQueue('kusuka-enrichment');
    }

    /** @return array<int, WithoutOverlapping> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('kusuka-submission-'.$this->submission->getKey()))
            ->releaseAfter(5)
            ->expireAfter(120)];
    }

    public function handle(KusukaApiService $api): void
    {
        $submission = $this->submission->fresh();
        if (! $submission || $submission->import_status !== 'success') {
            return;
        }

        $submission->update(['enrichment_status' => 'processing']);

        if (! config('services.kusuka.check_enabled', true)) {
            $submission->update(['enrichment_status' => 'completed']);

            return;
        }

        if ($this->currentNik === null) {
            $this->currentNik = $this->findNextEligibleNik($submission);
        }
        if ($this->currentNik === null) {
            $this->complete($submission);

            return;
        }

        $cache = KusukaNikCache::query()->firstOrCreate(
            ['nik' => $this->currentNik],
            ['kusuka_status_pencarian' => 'PENDING', 'retry_count' => 0],
        );
        if (! $this->isEligible($cache->kusuka_status_pencarian)) {
            $this->finishNik($submission);

            return;
        }

        while ($this->currentAttempt < 3) {
            if (RateLimiter::tooManyAttempts(self::RATE_LIMIT_KEY, 60)) {
                $this->release(max(1, RateLimiter::availableIn(self::RATE_LIMIT_KEY)));

                return;
            }

            RateLimiter::hit(self::RATE_LIMIT_KEY, 60);
            $this->currentAttempt++;

            try {
                $record = $api->lookup($this->currentNik);
                $record === null
                    ? $this->markNotFound($cache)
                    : $this->markFound($cache, $record);
                $this->finishNik($submission);

                return;
            } catch (KusukaTransientException) {
                if ($this->currentAttempt >= 3) {
                    $this->markError($cache);
                    $this->finishNik($submission);

                    return;
                }
            } catch (KusukaApiException) {
                $this->markError($cache);
                $this->finishNik($submission);

                return;
            }
        }
    }

    /** @return array{table: string, nik: string} */
    public static function sourceFor(string $namaData): array
    {
        return self::SOURCES[$namaData];
    }

    private function findNextEligibleNik(QuarterlySubmission $submission): ?string
    {
        $source = self::sourceFor($submission->nama_data);

        while (true) {
            $niks = DB::table($source['table'])
                ->where('quarterly_submission_id', $submission->getKey())
                ->when($this->afterNik, fn ($query, string $nik) => $query->where($source['nik'], '>', $nik))
                ->select($source['nik'])
                ->distinct()
                ->orderBy($source['nik'])
                ->limit(500)
                ->pluck($source['nik']);

            if ($niks->isEmpty()) {
                return null;
            }

            $caches = KusukaNikCache::query()->whereIn('nik', $niks)->get()->keyBy('nik');
            foreach ($niks as $nik) {
                $cache = $caches->get($nik);
                if (! $cache && ! $this->retryOnly) {
                    $cache = KusukaNikCache::query()->firstOrCreate(
                        ['nik' => $nik],
                        ['kusuka_status_pencarian' => 'PENDING', 'retry_count' => 0],
                    );
                }

                if ($cache && $this->isEligible($cache->kusuka_status_pencarian)) {
                    return $nik;
                }

                $this->afterNik = $nik;
            }

            if ($niks->count() < 500) {
                return null;
            }
        }
    }

    private function isEligible(string $status): bool
    {
        return $this->retryOnly
            ? in_array($status, ['NOT_FOUND', 'ERROR'], true)
            : in_array($status, ['PENDING', 'NOT_FOUND', 'ERROR'], true);
    }

    /** @param array<string, mixed> $record */
    private function markFound(KusukaNikCache $cache, array $record): void
    {
        $values = [];
        foreach (self::RESULT_FIELDS as $column => $aliases) {
            $value = null;
            foreach ($aliases as $alias) {
                if (array_key_exists($alias, $record)) {
                    $value = $record[$alias];
                    break;
                }
            }
            $values[$column] = $this->stringValue($value);
        }

        $cache->update([
            ...$values,
            'kusuka_status_pencarian' => 'FOUND',
            'retry_count' => max(0, $this->currentAttempt - 1),
            'last_checked_at' => now(),
        ]);
    }

    private function markNotFound(KusukaNikCache $cache): void
    {
        $cache->update([
            ...array_fill_keys(array_keys(self::RESULT_FIELDS), null),
            'kusuka_status_pencarian' => 'NOT_FOUND',
            'retry_count' => max(0, $this->currentAttempt - 1),
            'last_checked_at' => now(),
        ]);
    }

    private function markError(KusukaNikCache $cache): void
    {
        $cache->update([
            'kusuka_status_pencarian' => 'ERROR',
            'retry_count' => $this->currentAttempt,
            'last_checked_at' => now(),
        ]);
    }

    private function finishNik(QuarterlySubmission $submission): void
    {
        $this->afterNik = $this->currentNik;
        $this->currentNik = null;
        $this->currentAttempt = 0;
        $this->currentNik = $this->findNextEligibleNik($submission);

        if ($this->currentNik === null) {
            $this->complete($submission);

            return;
        }

        $this->release(1);
    }

    private function complete(QuarterlySubmission $submission): void
    {
        $source = self::sourceFor($submission->nama_data);
        $hasPending = DB::table($source['table'].' as data')
            ->join('kusuka_nik_caches as cache', 'cache.nik', '=', 'data.'.$source['nik'])
            ->where('data.quarterly_submission_id', $submission->getKey())
            ->where('cache.kusuka_status_pencarian', 'PENDING')
            ->exists();

        $submission->update(['enrichment_status' => $hasPending ? 'processing' : 'completed']);
    }

    private function stringValue(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, 255);
    }
}
