<?php

namespace App\Services;

use App\Models\MonthlySubmission;
use App\Models\MonthlyTemplateSheet;

class MonthlyDataPivotService
{
    public function build(MonthlySubmission $submission, MonthlyTemplateSheet $sheet): array
    {
        $columns = $sheet->columns->sortBy('column_index')->values();
        abort_if($columns->count() < 2, 422, 'Tabel pivot membutuhkan minimal dua kolom.');

        $dimensions = $columns->slice(1, -1)->values();
        $tree = [];
        $groups = [];
        $depth = max(1, $dimensions->count());

        foreach ($submission->rows()->where('monthly_template_sheet_id', $sheet->id)->with('cells')->orderBy('row_number')->lazy(500) as $row) {
            $values = $row->cells->pluck('cell_value', 'monthly_template_column_id');
            $label = (string) ($values[$columns->first()->id] ?? '');
            $rowKey = json_encode([$label], JSON_THROW_ON_ERROR);
            $path = $dimensions->map(fn ($column) => (string) ($values[$column->id] ?? ''))->all();
            $leafKey = json_encode($path, JSON_THROW_ON_ERROR);
            $branch = &$tree;
            foreach ($path as $category) {
                $key = json_encode([$category], JSON_THROW_ON_ERROR);
                $branch[$key] ??= ['label' => $category, 'children' => []];
                $branch = &$branch[$key]['children'];
            }
            unset($branch);

            $groups[$rowKey] ??= ['label' => $label, 'cells' => []];
            $cell = &$groups[$rowKey]['cells'][$leafKey];
            if ($cell === null) {
                $value = (string) ($values[$columns->last()->id] ?? '');
                $cell = ['value' => $value === '' ? '0' : $value, 'source_rows' => []];
            }
            $cell['source_rows'][] = $row->row_number;
            if (count($cell['source_rows']) > 1) {
                $cell['value'] = 'Duplikat';
            }
            unset($cell);
        }

        $headers = array_fill(0, $depth, []);
        $leaves = [];
        $walk = function (array $nodes, array $path = []) use (&$walk, &$headers, &$leaves): int {
            $count = 0;
            foreach ($nodes as $node) {
                $nextPath = [...$path, $node['label']];
                $level = count($path);
                $position = count($headers[$level]);
                $headers[$level][] = ['label' => $node['label'] === '' ? '(Kosong)' : $node['label'], 'span' => 1];
                if ($node['children'] === []) {
                    $leaves[] = ['key' => json_encode($nextPath, JSON_THROW_ON_ERROR), 'path' => $nextPath];
                    $span = 1;
                } else {
                    $span = $walk($node['children'], $nextPath);
                }
                $headers[$level][$position]['span'] = $span;
                $count += $span;
            }

            return $count;
        };
        $walk($tree);

        if ($dimensions->isEmpty()) {
            $leaves = [['key' => '[]', 'path' => []]];
            $headers = [[['label' => $columns->last()->column_name, 'span' => 1]]];
        } elseif ($leaves === []) {
            foreach ($dimensions as $index => $dimension) {
                $headers[$index] = [['label' => $dimension->column_name, 'span' => 1]];
            }
        }

        $duplicates = [];
        $rows = [];
        foreach ($groups as $group) {
            $cells = [];
            foreach ($leaves as $leaf) {
                $cell = $group['cells'][$leaf['key']] ?? ['value' => '0', 'source_rows' => []];
                $cells[] = $cell['value'];
                if (count($cell['source_rows']) > 1) {
                    $duplicates[] = [
                        'label' => $group['label'],
                        'categories' => implode(' / ', array_map(fn ($value) => $value === '' ? '(Kosong)' : $value, $leaf['path'])),
                        'source_rows' => $cell['source_rows'],
                    ];
                }
            }
            $rows[] = ['label' => $group['label'], 'cells' => $cells];
        }

        return [
            'row_label' => $columns->first()->column_name,
            'value_label' => $columns->last()->column_name,
            'dimensions' => $dimensions->pluck('column_name')->all(),
            'headers' => $headers,
            'depth' => $depth,
            'column_count' => max(1, count($leaves)) + 1,
            'rows' => $rows,
            'duplicates' => $duplicates,
        ];
    }
}
