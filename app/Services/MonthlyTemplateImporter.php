<?php

namespace App\Services;

use App\Models\MonthlyTemplate;
use App\Models\Satker;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MonthlyTemplateImporter
{
    public function __construct(private readonly MonthlyTemplateParser $parser) {}

    public function import(Satker $satker, User $uploader, string $path, string $originalName): MonthlyTemplate
    {
        $extension = mb_strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['xlsx', 'xls'], true)) {
            throw new RuntimeException('Template harus berupa file .xlsx atau .xls.');
        }

        $parsed = $this->parser->parse($path);
        if ($parsed['source_code'] !== null && $parsed['source_code'] !== mb_strtoupper($satker->kode)) {
            throw new RuntimeException("Template {$parsed['source_code']} tidak sesuai dengan satker {$satker->kode}.");
        }
        $storedPath = null;

        try {
            return DB::transaction(function () use ($satker, $uploader, $path, $extension, $parsed, &$storedPath): MonthlyTemplate {
                Satker::query()->whereKey($satker->getKey())->lockForUpdate()->firstOrFail();

                $version = ((int) MonthlyTemplate::query()->where('satker_id', $satker->getKey())->max('version')) + 1;
                $storedPath = "monthly-templates/{$satker->kode}/v{$version}.{$extension}";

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

                MonthlyTemplate::query()
                    ->where('satker_id', $satker->getKey())
                    ->where('is_active', true)
                    ->update(['is_active' => false]);

                $template = MonthlyTemplate::query()->create([
                    'satker_id' => $satker->getKey(),
                    'version' => $version,
                    'file_path' => $storedPath,
                    'is_active' => true,
                    'uploaded_by' => $uploader->getKey(),
                ]);

                foreach ($parsed['sheets'] as $sheetDefinition) {
                    $sheet = $template->sheets()->create([
                        'sheet_index' => $sheetDefinition['sheet_index'],
                        'sheet_name' => $sheetDefinition['sheet_name'],
                        'title_row_1' => $sheetDefinition['title_row_1'],
                    ]);

                    foreach ($sheetDefinition['columns'] as $columnDefinition) {
                        $references = $columnDefinition['references'];
                        $column = $sheet->columns()->create([
                            'column_index' => $columnDefinition['column_index'],
                            'column_name' => $columnDefinition['column_name'],
                            'wilayah_level' => $columnDefinition['wilayah_level'],
                            'has_source_reference' => $references !== [],
                        ]);

                        if ($references !== []) {
                            $column->references()->createMany(array_map(
                                fn (string $value): array => ['allowed_value' => $value],
                                $references,
                            ));
                        }
                    }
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
