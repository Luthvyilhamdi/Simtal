<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SuksesorExport implements WithMultipleSheets
{
    use Exportable;

    public function __construct(private int $periode)
    {
    }

    public function sheets(): array
    {
        return [
            new SuksesorDetailSheet($this->periode),
            new SuksesorReportSheet($this->periode),
        ];
    }
}
