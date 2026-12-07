<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

class QuarterlyDataReadFilter implements IReadFilter
{
    public function __construct(private readonly int $dataColumnCount) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return Coordinate::columnIndexFromString($columnAddress) <= $this->dataColumnCount;
    }
}
