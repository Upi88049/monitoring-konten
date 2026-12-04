<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ContentLogImport implements Import, WithMultipleSheets
{
    public function __construct(
        public ContentLogSheetImport $sheetImport = new ContentLogSheetImport
    ) {}

    /**
     * Hanya impor lembar kerja pertama agar sheet panduan diabaikan.
     *
     * @return array<int, ContentLogSheetImport>
     */
    public function sheets(): array
    {
        return [
            0 => $this->sheetImport,
        ];
    }

    /**
     * @return array{total_found: int, imported: int, updated: int, errors: list<string>}
     */
    public function getSummary(): array
    {
        return $this->sheetImport->getSummary();
    }
}
