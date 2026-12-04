<?php

namespace App\Exports;

use App\Enums\ContentPillar;
use App\Enums\ContentType;
use App\Enums\DataStatus;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ContentLogTemplateSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Template Import';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Tanggal Posting',
            'Platform',
            'Jenis Konten',
            'Judul Konten',
            'Pilar Konten',
            'PIC',
            'Link Evidence',
            'Views H+30',
            'Viewers H+30',
            'Likes',
            'Comments',
            'Shares / Reposts',
            'Saves',
            'Follows',
            'Status Data',
            'Catatan',
        ];
    }

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        return [
            [
                '2026-03-01',
                'Instagram',
                ContentType::Reels->value,
                'Contoh: Behind the Scene Dharma Group',
                ContentPillar::EmployerBranding->value,
                'Tim Kreatif',
                'https://www.instagram.com/reel/contoh',
                1000,
                850,
                120,
                15,
                8,
                20,
                5,
                DataStatus::Completed->value,
                'Contoh baris data (ubah atau hapus sebelum import)',
            ],
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '6D28D9'],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '5B21B6'],
                    ],
                ],
            ],
            2 => [
                'font' => [
                    'italic' => true,
                    'color' => ['rgb' => '4B5563'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F9FAFB'],
                ],
            ],
        ];
    }
}
