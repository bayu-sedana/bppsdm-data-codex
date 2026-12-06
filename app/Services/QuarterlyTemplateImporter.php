<?php

namespace App\Services;

use App\Models\QuarterlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class QuarterlyTemplateImporter
{
    private const SATKER_DATASETS = [
        'PUSLUH' => 'KELOMPOK_DISULUH',
        'PUSLAT' => 'MASYARAKAT_DILATIH',
        'PUSDIK' => 'PESERTA_DIDIK',
    ];

    public function __construct(private readonly QuarterlyTemplateParser $parser) {}

    public function import(Satker $satker, User $uploader, string $path, string $originalName): QuarterlyTemplate
    {
        $extension = mb_strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['xlsx', 'xls'], true)) {
            throw new RuntimeException('Template harus berupa file .xlsx atau .xls.');
        }

        $parsed = $this->parser->parse($path);
        $expectedDataset = self::SATKER_DATASETS[$satker->kode] ?? null;
        if ($expectedDataset !== null && $parsed['nama_data'] !== $expectedDataset) {
            throw new RuntimeException("Dataset {$parsed['nama_data']} tidak sesuai dengan satker {$satker->kode} ({$expectedDataset}).");
        }

        $storedPath = null;

        try {
            return DB::transaction(function () use ($satker, $uploader, $path, $extension, $parsed, &$storedPath): QuarterlyTemplate {
                Satker::query()->whereKey($satker->getKey())->lockForUpdate()->firstOrFail();

                $version = ((int) QuarterlyTemplate::query()
                    ->where('satker_id', $satker->getKey())
                    ->where('nama_data', $parsed['nama_data'])
                    ->max('version')) + 1;
                $storedPath = "quarterly-templates/{$satker->kode}/{$parsed['nama_data']}/v{$version}.{$extension}";

                $stream = fopen($path, 'rb');
                try {
                    if ($stream === false || ! Storage::disk('local')->put($storedPath, $stream)) {
                        throw new RuntimeException('File template gagal disimpan.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                QuarterlyTemplate::query()
                    ->where('satker_id', $satker->getKey())
                    ->where('nama_data', $parsed['nama_data'])
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $template = QuarterlyTemplate::query()->create([
                    'satker_id' => $satker->getKey(),
                    'nama_data' => $parsed['nama_data'],
                    'version' => $version,
                    'file_path' => $storedPath,
                    'is_active' => true,
                    'uploaded_by' => $uploader->getKey(),
                ]);

                $now = now();
                $rows = [];
                foreach ($parsed['references'] as $columnName => $values) {
                    foreach ($values as $value) {
                        $rows[] = [
                            'quarterly_template_id' => $template->getKey(),
                            'column_name' => $columnName,
                            'allowed_value' => $value,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }

                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('quarterly_template_references')->insert($chunk);
                }

                return $template->load('satker');
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }
}
