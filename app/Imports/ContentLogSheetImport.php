<?php

namespace App\Imports;

use App\Enums\ContentPillar;
use App\Enums\ContentType;
use App\Enums\DataStatus;
use App\Models\ContentLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ContentLogSheetImport implements ToCollection, WithHeadingRow
{
    protected int $totalFound = 0;

    protected int $imported = 0;

    protected int $updated = 0;

    /** @var list<string> */
    protected array $errors = [];

    /**
     * @param  Collection<int, Collection<string, mixed>>  $rows
     */
    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $title = trim((string) $this->firstNonEmpty($row, ['judul_konten', 'judul', 'title']));
            $rawDate = $this->firstNonEmpty($row, ['tanggal_posting', 'tanggal', 'post_date']);

            if ($title === '' && ($rawDate === null || trim((string) $rawDate) === '')) {
                continue;
            }

            $this->totalFound++;

            try {
                if ($title === '') {
                    throw new Exception('Judul Konten wajib diisi.');
                }

                $postDate = $this->parseDate($rawDate);
                $rawContentType = trim((string) $this->firstNonEmpty($row, ['jenis_konten', 'content_type']));
                $contentType = ContentType::tryFromLoose($rawContentType) ?? ContentType::Feed;

                $rawPillar = trim((string) $this->firstNonEmpty($row, ['pilar_konten', 'pilar', 'pillar']));
                $pillar = ContentPillar::tryFromLoose($rawPillar) ?? ($rawPillar !== '' ? $rawPillar : ContentPillar::InternalCulture);

                $platform = trim((string) $this->firstNonEmpty($row, ['platform']));
                $platform = $platform !== '' ? $platform : 'Instagram';

                $picName = trim((string) $this->firstNonEmpty($row, ['pic', 'pic_name']));
                $evidenceUrl = trim((string) $this->firstNonEmpty($row, ['link_evidence', 'evidence_url']));
                $notes = trim((string) $this->firstNonEmpty($row, ['catatan', 'notes']));

                $rawStatus = trim((string) $this->firstNonEmpty($row, ['status_data', 'data_status']));
                $dataStatus = $this->parseDataStatus($rawStatus);

                $attributes = [
                    'post_date' => $postDate,
                    'platform' => $platform,
                    'content_type' => $contentType,
                    'title' => $title,
                    'pillar' => $pillar,
                    'pic_name' => $picName !== '' ? $picName : null,
                    'evidence_url' => $evidenceUrl !== '' ? $evidenceUrl : null,
                    'views_h30' => $this->toInt($this->firstNonEmpty($row, ['views_h30', 'views_h_30', 'views'])),
                    'viewers_h30' => $this->toInt($this->firstNonEmpty($row, ['viewers_h30', 'viewers_h_30', 'viewers'])),
                    'likes' => $this->toInt($this->firstNonEmpty($row, ['likes'])),
                    'comments' => $this->toInt($this->firstNonEmpty($row, ['comments'])),
                    'shares_reposts' => $this->toInt($this->firstNonEmpty($row, ['shares_reposts', 'shares'])),
                    'saves' => $this->toInt($this->firstNonEmpty($row, ['saves'])),
                    'follows' => $this->toInt($this->firstNonEmpty($row, ['follows'])),
                    'notes' => $notes !== '' ? $notes : null,
                ];

                if ($dataStatus !== null) {
                    $attributes['data_status'] = $dataStatus;
                }

                $existing = ContentLog::where('title', $title)
                    ->whereDate('post_date', $postDate)
                    ->first();

                if ($existing) {
                    $existing->update($attributes);
                    $this->updated++;
                } else {
                    ContentLog::create($attributes);
                    $this->imported++;
                }
            } catch (Exception $e) {
                $this->errors[] = "Baris {$rowNumber} ('{$title}'): ".$e->getMessage();
            }
        }
    }

    /**
     * @return array{total_found: int, imported: int, updated: int, errors: list<string>}
     */
    public function getSummary(): array
    {
        return [
            'total_found' => $this->totalFound,
            'imported' => $this->imported,
            'updated' => $this->updated,
            'errors' => $this->errors,
        ];
    }

    /**
     * @param  Collection<string, mixed>  $row
     * @param  list<string>  $keys
     */
    protected function firstNonEmpty(Collection $row, array $keys): mixed
    {
        foreach ($keys as $key) {
            if ($row->has($key) && $row->get($key) !== null && $row->get($key) !== '') {
                return $row->get($key);
            }
        }

        return null;
    }

    protected function toInt(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        return is_numeric($value) ? max(0, (int) $value) : 0;
    }

    protected function parseDataStatus(string $rawStatus): ?DataStatus
    {
        if ($rawStatus === '') {
            return null;
        }

        foreach (DataStatus::cases() as $case) {
            if (strcasecmp($case->value, $rawStatus) === 0) {
                return $case;
            }
        }

        return null;
    }

    protected function parseDate(mixed $rawDate): string
    {
        if ($rawDate === null || trim((string) $rawDate) === '') {
            throw new Exception('Tanggal Posting wajib diisi.');
        }

        if (is_numeric($rawDate)) {
            return ExcelDate::excelToDateTimeObject((float) $rawDate)->format('Y-m-d');
        }

        return Carbon::parse((string) $rawDate)->format('Y-m-d');
    }
}
