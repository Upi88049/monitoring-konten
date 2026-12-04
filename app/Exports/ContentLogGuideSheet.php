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
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ContentLogGuideSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function title(): string
    {
        return 'Panduan Pengisian';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Nama Kolom',
            'Wajib / Opsional',
            'Format & Nilai Valid',
            'Keterangan',
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $contentTypes = implode(', ', array_map(fn (ContentType $case) => $case->value, ContentType::cases()));
        $pillars = implode(', ', array_map(fn (ContentPillar $case) => $case->value, ContentPillar::cases()));
        $statuses = implode(', ', array_map(fn (DataStatus $case) => $case->value, DataStatus::cases()));

        return [
            ['Tanggal Posting', 'Wajib', 'YYYY-MM-DD (contoh: 2026-03-01)', 'Tanggal konten dipublikasikan.'],
            ['Platform', 'Opsional', 'Teks (default: Instagram)', 'Nama platform media sosial.'],
            ['Jenis Konten', 'Wajib', $contentTypes, 'Jenis format konten yang diposting.'],
            ['Judul Konten', 'Wajib', 'Teks', 'Judul atau topik utama konten.'],
            ['Pilar Konten', 'Opsional', $pillars, 'Pilar atau tujuan konten (default: Internal/Culture).'],
            ['PIC', 'Opsional', 'Teks', 'Nama penanggung jawab konten.'],
            ['Link Evidence', 'Opsional', 'URL', 'Tautan postingan sebagai bukti publikasi.'],
            ['Views H+30', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah views pada evaluasi H+30.'],
            ['Viewers H+30', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah viewers unik pada evaluasi H+30.'],
            ['Likes', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah likes.'],
            ['Comments', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah komentar.'],
            ['Shares / Reposts', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah share atau repost.'],
            ['Saves', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah save/bookmark.'],
            ['Follows', 'Opsional', 'Angka bulat (default: 0)', 'Jumlah follower baru dari konten.'],
            ['Status Data', 'Opsional', $statuses, 'Jika dikosongkan, sistem menentukan otomatis dari nilai metrik.'],
            ['Catatan', 'Opsional', 'Teks', 'Catatan tambahan evaluasi konten.'],
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1F2937'],
                ],
            ],
        ];
    }
}
