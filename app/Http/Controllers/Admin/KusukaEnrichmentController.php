<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\EnrichKusukaNikJob;
use App\Models\KusukaNikCache;
use App\Models\QuarterlySubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KusukaEnrichmentController extends Controller
{
    public function index(): View
    {
        $counts = KusukaNikCache::query()
            ->select('kusuka_status_pencarian', DB::raw('COUNT(*) as total'))
            ->groupBy('kusuka_status_pencarian')
            ->pluck('total', 'kusuka_status_pencarian');

        return view('admin.kusuka-enrichment.index', [
            'counts' => collect(['FOUND', 'NOT_FOUND', 'PENDING', 'ERROR'])
                ->mapWithKeys(fn (string $status): array => [$status => (int) ($counts[$status] ?? 0)]),
            'recentCaches' => KusukaNikCache::query()->latest('updated_at')->limit(10)->get(),
            'configured' => $this->configured(),
        ]);
    }

    public function retry(): RedirectResponse
    {
        if (! config('services.kusuka.check_enabled', true)) {
            return to_route('admin.kusuka-enrichment.index')
                ->with('success', 'Pemeriksaan KUSUKA sedang dimatikan melalui KUSUKA_CHECK_ENABLED=false.');
        }

        if (! $this->configured()) {
            return to_route('admin.kusuka-enrichment.index')
                ->withErrors(['kusuka' => 'Kredensial KUSUKA_API_USERNAME dan KUSUKA_API_PASSWORD belum dikonfigurasi.']);
        }

        $queued = 0;
        QuarterlySubmission::query()
            ->where('import_status', 'success')
            ->orderBy('id')
            ->eachById(function (QuarterlySubmission $submission) use (&$queued): void {
                $source = EnrichKusukaNikJob::sourceFor($submission->nama_data);
                $hasRetryableNik = DB::table($source['table'].' as data')
                    ->join('kusuka_nik_caches as cache', 'cache.nik', '=', 'data.'.$source['nik'])
                    ->where('data.quarterly_submission_id', $submission->getKey())
                    ->whereIn('cache.kusuka_status_pencarian', ['NOT_FOUND', 'ERROR'])
                    ->exists();

                if ($hasRetryableNik) {
                    $submission->update(['enrichment_status' => 'pending']);
                    EnrichKusukaNikJob::dispatch($submission, retryOnly: true);
                    $queued++;
                }
            });

        return to_route('admin.kusuka-enrichment.index')->with(
            'success',
            $queued > 0
                ? "Enrichment ulang untuk {$queued} submission telah masuk antrean."
                : 'Tidak ada NIK berstatus NOT_FOUND atau ERROR untuk diproses ulang.',
        );
    }

    private function configured(): bool
    {
        return trim((string) config('services.kusuka.username')) !== ''
            && (string) config('services.kusuka.password') !== '';
    }
}
