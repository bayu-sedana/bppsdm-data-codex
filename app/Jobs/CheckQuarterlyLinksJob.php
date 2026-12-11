<?php

namespace App\Jobs;

use App\Models\QuarterlySubmission;
use App\Services\QuarterlyLinkValidatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Memeriksa keterjangkauan tautan setelah impor selesai.
 *
 * Job ini bekerja dari tabel dataset, bukan dari berkas Excel, sehingga tidak
 * membuka ulang workbook. Posisi terakhir disimpan pada link_check_cursor agar
 * pekerjaan dapat dilanjutkan setelah release() dan aman dijalankan ulang.
 */
class CheckQuarterlyLinksJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 0;

    public int $timeout = 120;

    /** @var array<string, array{table: string, label: string}> */
    private const SOURCES = [
        'KELOMPOK_DISULUH' => ['table' => 'quarterly_kelompok_disuluh', 'label' => 'nama_kelompok'],
        'MASYARAKAT_DILATIH' => ['table' => 'quarterly_masyarakat_dilatih', 'label' => 'nama'],
        'PESERTA_DIDIK' => ['table' => 'quarterly_peserta_didik', 'label' => 'nama'],
    ];

    public function __construct(public QuarterlySubmission $submission)
    {
        $this->onQueue('link-checks');
    }

    /** @return array<int, WithoutOverlapping> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('link-check-'.$this->submission->getKey()))
            ->releaseAfter(5)
            ->expireAfter(300)];
    }

    public function handle(QuarterlyLinkValidatorService $validator): void
    {
        $submission = $this->submission->fresh();

        if (! $submission || $submission->import_status !== 'success') {
            return;
        }

        $columns = $validator->columnsFor($submission->nama_data);
        $source = self::SOURCES[$submission->nama_data] ?? null;

        if ($columns === [] || $source === null || ! config('services.link_check.enabled', true)) {
            $submission->update([
                'link_check_status' => 'completed',
                'link_check_checked_at' => now(),
            ]);

            return;
        }

        $submission->update(['link_check_status' => 'processing']);

        $deadline = now()->addSeconds(max(1, (int) config('services.link_check.time_budget', 100)));
        $chunkSize = max(1, (int) config('services.link_check.chunk_size', 500));

        try {
            while (true) {
                $rows = DB::table($source['table'])
                    ->where('quarterly_submission_id', $submission->getKey())
                    ->where('id', '>', (int) $submission->link_check_cursor)
                    ->orderBy('id')
                    ->limit($chunkSize)
                    ->get();

                if ($rows->isEmpty()) {
                    $this->finish($submission);

                    return;
                }

                $this->checkChunk($submission, $validator, $columns, $source['label'], $rows);

                $submission->update([
                    'link_check_cursor' => (int) $rows->last()->id,
                    'link_check_total' => (int) $submission->link_check_total + $rows->count(),
                    'link_check_failed' => DB::table('quarterly_link_failures')
                        ->where('quarterly_submission_id', $submission->getKey())
                        ->count(),
                ]);

                if (now()->greaterThan($deadline)) {
                    $this->release(1);

                    return;
                }
            }
        } catch (Throwable $exception) {
            report($exception);

            $submission->fresh()?->update([
                'link_check_status' => 'failed',
                'link_check_checked_at' => now(),
            ]);
        }
    }

    /**
     * @param  array<int, string>  $columns
     * @param  Collection<int, object>  $rows
     */
    private function checkChunk(
        QuarterlySubmission $submission,
        QuarterlyLinkValidatorService $validator,
        array $columns,
        string $labelColumn,
        $rows,
    ): void {
        $failures = [];
        $urls = [];

        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $value = trim((string) ($row->{$column} ?? ''));

                if (! $validator->isHttpUrl($value)) {
                    $failures[] = $this->failureRow($submission, $row, $labelColumn, $column, $value, null, 'format');

                    continue;
                }

                $urls[$value] = true;
            }
        }

        $statuses = $validator->checkUrls(array_keys($urls));

        foreach ($rows as $row) {
            foreach ($columns as $column) {
                $value = trim((string) ($row->{$column} ?? ''));

                if (! array_key_exists($value, $statuses)) {
                    continue;
                }

                $status = $statuses[$value];

                if (! $validator->isReachable($status)) {
                    $failures[] = $this->failureRow($submission, $row, $labelColumn, $column, $value, $status, 'unreachable');
                }
            }
        }

        if ($failures !== []) {
            DB::table('quarterly_link_failures')->upsert(
                $failures,
                ['quarterly_submission_id', 'source_id', 'column_name'],
                ['source_table', 'record_label', 'url', 'http_status', 'reason', 'updated_at'],
            );
        }
    }

    /** @return array<string, mixed> */
    private function failureRow(
        QuarterlySubmission $submission,
        object $row,
        string $labelColumn,
        string $column,
        string $url,
        ?int $status,
        string $reason,
    ): array {
        $label = trim((string) ($row->{$labelColumn} ?? ''));

        return [
            'quarterly_submission_id' => $submission->getKey(),
            'source_table' => self::SOURCES[$submission->nama_data]['table'],
            'source_id' => (int) $row->id,
            'record_label' => $label === '' ? null : Str::limit($label, 255, ''),
            'column_name' => $column,
            'url' => $url,
            'http_status' => $status,
            'reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    private function finish(QuarterlySubmission $submission): void
    {
        $failed = DB::table('quarterly_link_failures')
            ->where('quarterly_submission_id', $submission->getKey())
            ->count();

        $submission->update([
            'link_check_status' => $failed > 0 ? 'failed' : 'completed',
            'link_check_failed' => $failed,
            'link_check_checked_at' => now(),
        ]);
    }
}
