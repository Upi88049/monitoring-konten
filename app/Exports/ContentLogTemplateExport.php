<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ContentLogTemplateExport implements Export, WithMultipleSheets
{
    /**
     * @return array<int, object>
     */
    public function sheets(): array
    {
        return [
            new ContentLogTemplateSheet,
            new ContentLogGuideSheet,
        ];
    }
}
