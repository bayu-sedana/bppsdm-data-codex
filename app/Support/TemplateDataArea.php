<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TemplateDataArea
{
    public static function clear(Worksheet $sheet, int $firstRow, int $lastColumn): void
    {
        foreach ($sheet->getCoordinates(sorted: false) as $address) {
            [$column, $row] = Coordinate::indexesFromString($address);

            if ($row >= $firstRow && $column <= $lastColumn) {
                $sheet->getCell($address)->setValue(null);
            }
        }
    }
}
