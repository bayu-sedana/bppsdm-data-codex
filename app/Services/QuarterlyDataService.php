<?php

namespace App\Services;

use App\Models\QuarterlySubmission;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuarterlyDataService
{
    /** @var array<int, string> */
    public const KUSUKA_COLUMNS = [
        'kusuka_status_pencarian',
        'kusuka_no_kusuka',
        'kusuka_nama_pelaku_kp',
        'kusuka_jenis_pelaku_kp',
        'kusuka_profesi_utama_text',
        'kusuka_prov_text',
        'kusuka_kab_text',
        'kusuka_bentuk_bu_text',
        'kusuka_status_text',
        'kusuka_desil_nasional',
    ];

    /** @var array<int, string> */
    public const KUSUKA_STATUSES = ['FOUND', 'NOT_FOUND', 'PENDING', 'ERROR', 'TANPA_CACHE'];

    /**
     * @return array{table: string, nik: string, columns: array<int, string>}|null
     */
    public function dataset(string $name): ?array
    {
        $source = match ($name) {
            'KELOMPOK_DISULUH' => ['table' => 'quarterly_kelompok_disuluh', 'nik' => 'nik_ketua_kelompok'],
            'MASYARAKAT_DILATIH' => ['table' => 'quarterly_masyarakat_dilatih', 'nik' => 'nik'],
            'PESERTA_DIDIK' => ['table' => 'quarterly_peserta_didik', 'nik' => 'nik_kepala_keluarga'],
            default => null,
        };

        if (! $source) {
            return null;
        }

        return [...$source, 'columns' => QuarterlyTemplateParser::STANDARD_COLUMNS[$name]];
    }

    public function query(QuarterlySubmission $submission, ?string $kusukaStatus = null): Builder
    {
        $dataset = $this->dataset($submission->nama_data);
        abort_unless($dataset, 422, 'Dataset triwulanan ini belum memiliki tabel baku.');

        $query = DB::table($dataset['table'].' as data')
            ->leftJoin('kusuka_nik_caches as cache', 'cache.nik', '=', 'data.'.$dataset['nik'])
            ->where('data.quarterly_submission_id', $submission->getKey())
            ->select('data.id as _row_id');

        foreach ($dataset['columns'] as $column) {
            $query->addSelect('data.'.$column);
        }
        foreach (self::KUSUKA_COLUMNS as $column) {
            $query->addSelect('cache.'.$column);
        }

        if ($kusukaStatus === 'TANPA_CACHE') {
            $query->whereNull('cache.nik');
        } elseif (in_array($kusukaStatus, array_slice(self::KUSUKA_STATUSES, 0, 4), true)) {
            $query->where('cache.kusuka_status_pencarian', $kusukaStatus);
        }

        return $query;
    }

    /** @return array<int, array{key: string, label: string, group: string}> */
    public function columns(QuarterlySubmission $submission): array
    {
        $dataset = $this->dataset($submission->nama_data);
        abort_unless($dataset, 422, 'Dataset triwulanan ini belum memiliki tabel baku.');

        return [
            ...array_map(fn (string $column): array => [
                'key' => $column,
                'label' => $this->label($column),
                'group' => 'data',
            ], $dataset['columns']),
            ...array_map(fn (string $column): array => [
                'key' => $column,
                'label' => $this->label($column),
                'group' => 'kusuka',
            ], self::KUSUKA_COLUMNS),
        ];
    }

    private function label(string $column): string
    {
        return (string) Str::of($column)
            ->headline()
            ->replace(['Nik', 'Kusuka', 'Kab ', 'Prov '], ['NIK', 'KUSUKA', 'Kabupaten ', 'Provinsi ']);
    }
}
