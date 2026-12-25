<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use RuntimeException;

class ReportWorkbookTemplate
{
    /**
     * @param  Collection<int, array<string, mixed>>  $days
     */
    public function write(Collection $days, CarbonImmutable $from, CarbonImmutable $to): string
    {
        $path = base_path('Contoh Laporan Penjualan Tiket Museum.xlsx');
        $archive = file_get_contents($path);
        if ($archive === false) {
            throw new RuntimeException('Template laporan Excel tidak ditemukan.');
        }

        $files = $this->unzip($archive);
        $xml = $files['xl/worksheets/sheet1.xml'] ?? throw new RuntimeException('Sheet template laporan tidak tersedia.');
        $count = $days->count();
        $extraRows = max(0, $count - 27);
        $extraMainRows = max(0, $count - 31);
        if ($extraRows > 0) {
            $xml = $this->insertRows($xml, 147, $extraRows, 146);
            $xml = $this->insertRows($xml, 111, $extraRows, 110);
            $xml = $this->insertRows($xml, 77, $extraRows, 76);
        }
        if ($extraMainRows > 0) {
            $xml = $this->insertRows($xml, 37, $extraMainRows, 36);
        }

        $month = $this->monthName($from).' '.$from->format('Y');
        $this->setCell($xml, 'A1', 'Laporan Penjualan Tiket Bulan '.$month);
        $this->setCell($xml, 'A'.(45 + $extraMainRows), 'Pelaporan Setoran Ke Sinuhun '.$month);
        $this->setCell($xml, 'A'.(79 + $extraMainRows + $extraRows), 'Pelaporan Setoran Ke Sasono Wilopo '.$month);
        $this->setCell($xml, 'A'.(115 + $extraMainRows + ($extraRows * 2)), 'Pelaporan Setoran Ke KGPH '.$month);

        foreach ($days->values() as $index => $day) {
            $metrics = $day['metrics'];
            $date = $day['date'];
            $mainRow = 6 + $index;
            $sinuhunRow = 50 + $extraMainRows + $index;
            $sasonoRow = 84 + $extraMainRows + $extraRows + $index;
            $kgphRow = 120 + $extraMainRows + ($extraRows * 2) + $index;

            $this->setRow($xml, $mainRow, [
                'A' => $this->dateLabel($date), 'B' => $metrics['domestic_quantity'], 'C' => $metrics['domestic_amount'],
                'D' => $metrics['student_quantity'], 'E' => $metrics['student_amount'], 'F' => $metrics['domestic_student_quantity'],
                'G' => $metrics['domestic_student_amount'], 'H' => $metrics['tax'], 'I' => $metrics['after_tax'],
                'J' => $metrics['foreign_quantity'], 'K' => $metrics['foreign_amount'], 'L' => $metrics['camera_quantity'],
                'M' => $metrics['camera_amount'], 'N' => $metrics['guide_count'], 'O' => $metrics['guide_amount'],
                'P' => $metrics['guide_fee'], 'Q' => $metrics['lunch'], 'R' => $metrics['nett_income_1'], 'S' => $metrics['nett_income_2'],
            ]);
            $this->setRow($xml, $sinuhunRow, [
                'A' => $this->dateLabel($date), 'B' => $metrics['domestic_quantity'], 'C' => $metrics['sinuhun_amount'],
                'D' => $metrics['sinuhun_tax'], 'E' => $metrics['sinuhun_after_tax'],
            ]);
            $this->setRow($xml, $sasonoRow, [
                'A' => $this->dateLabel($date), 'B' => $metrics['domestic_quantity'], 'C' => $metrics['sasono_domestic_amount'],
                'D' => $metrics['sasono_domestic_tax'], 'E' => $metrics['sasono_domestic_after_tax'],
                'F' => $metrics['student_quantity'], 'G' => $metrics['sasono_student_amount'], 'H' => $metrics['sasono_student_tax'],
                'I' => $metrics['sasono_student_after_tax'], 'J' => $metrics['domestic_student_quantity'], 'K' => $metrics['guide_count'],
                'L' => $metrics['foreign_quantity'], 'M' => $metrics['sasono_foreign_amount'], 'N' => $metrics['camera_quantity'],
                'O' => $metrics['sasono_camera_amount'], 'P' => $metrics['sasono_amount'],
            ]);
            $this->setRow($xml, $kgphRow, [
                'A' => $this->dateLabel($date), 'B' => $metrics['domestic_student_quantity'], 'C' => $metrics['guide_taxable_amount'],
                'D' => $metrics['guide_tax'], 'E' => $metrics['guide_after_tax'], 'F' => $metrics['foreign_quantity'],
                'G' => $metrics['guide_count'], 'H' => $metrics['guide_amount'], 'I' => $metrics['guide_fee'],
                'J' => $metrics['lunch'], 'K' => $metrics['kgph_net_deposit'], 'L' => $metrics['nett_income_1'],
            ]);
        }

        for ($index = $count; $index < 31 + $extraMainRows; $index++) {
            $this->clearRow($xml, 6 + $index, range('A', 'S'));
        }
        for ($index = $count; $index < 27 + $extraRows; $index++) {
            $this->clearRow($xml, 50 + $extraMainRows + $index, ['A', 'B', 'C', 'D', 'E']);
            $this->clearRow($xml, 84 + $extraMainRows + $extraRows + $index, range('A', 'P'));
            $this->clearRow($xml, 120 + $extraMainRows + ($extraRows * 2) + $index, range('A', 'L'));
        }

        $totals = array_fill_keys(array_keys($days->first()['metrics'] ?? []), 0);
        foreach ($days as $day) {
            foreach ($day['metrics'] as $key => $value) {
                $totals[$key] += $value;
            }
        }
        $this->setRow($xml, 5, [
            'C' => $totals['domestic_quantity'] > 0 ? intdiv($totals['domestic_amount'], $totals['domestic_quantity']) : 0,
            'E' => $totals['student_quantity'] > 0 ? intdiv($totals['student_amount'], $totals['student_quantity']) : 0,
            'K' => $totals['foreign_quantity'] > 0 ? intdiv($totals['foreign_amount'], $totals['foreign_quantity']) : 0,
            'M' => $totals['camera_quantity'] > 0 ? intdiv($totals['camera_amount'], $totals['camera_quantity']) : 0,
            'O' => $totals['guide_count'] > 0 ? intdiv($totals['guide_amount'], $totals['guide_count']) : 0,
        ]);
        $this->setRow($xml, 37 + $extraMainRows, [
            'A' => 'Umum/Domestik', 'B' => $totals['domestic_quantity'], 'C' => $totals['domestic_quantity'] > 0 ? intdiv($totals['domestic_amount'], $totals['domestic_quantity']) : 0, 'D' => $totals['domestic_amount'],
        ]);
        $this->setRow($xml, 38 + $extraMainRows, [
            'A' => 'Pelajar', 'B' => $totals['student_quantity'], 'C' => $totals['student_quantity'] > 0 ? intdiv($totals['student_amount'], $totals['student_quantity']) : 0, 'D' => $totals['student_amount'],
        ]);
        $this->setRow($xml, 39 + $extraMainRows, [
            'A' => 'Asing', 'B' => $totals['foreign_quantity'], 'C' => $totals['foreign_quantity'] > 0 ? intdiv($totals['foreign_amount'], $totals['foreign_quantity']) : 0, 'D' => $totals['foreign_amount'],
        ]);
        $this->setRow($xml, 40 + $extraMainRows, [
            'A' => 'Kamera', 'B' => $totals['camera_quantity'], 'C' => $totals['camera_quantity'] > 0 ? intdiv($totals['camera_amount'], $totals['camera_quantity']) : 0, 'D' => $totals['camera_amount'],
        ]);
        $this->setRow($xml, 42 + $extraMainRows, ['A' => 'Total', 'B' => $totals['domestic_quantity'] + $totals['student_quantity'] + $totals['foreign_quantity'] + $totals['camera_quantity'], 'D' => $totals['gross_amount']]);
        $this->setRow($xml, 77 + $extraMainRows + $extraRows, ['B' => $totals['domestic_quantity'], 'C' => $totals['sinuhun_amount'], 'D' => $totals['sinuhun_tax'], 'E' => $totals['sinuhun_after_tax']]);
        $sasonoTotalRow = 111 + $extraMainRows + ($extraRows * 2);
        $this->setRow($xml, $sasonoTotalRow, [
            'B' => $totals['domestic_quantity'], 'C' => $totals['sasono_domestic_amount'], 'D' => $totals['sasono_domestic_tax'], 'E' => $totals['sasono_domestic_after_tax'],
            'F' => $totals['student_quantity'], 'G' => $totals['sasono_student_amount'], 'H' => $totals['sasono_student_tax'], 'I' => $totals['sasono_student_after_tax'],
            'J' => $totals['domestic_student_quantity'], 'K' => $totals['guide_count'], 'L' => $totals['foreign_quantity'], 'M' => $totals['sasono_foreign_amount'],
            'N' => $totals['camera_quantity'], 'O' => $totals['sasono_camera_amount'], 'Q' => $totals['sasono_tax'],
        ]);
        $kgphTotalRow = 147 + $extraMainRows + ($extraRows * 3);
        $this->setRow($xml, $kgphTotalRow, [
            'B' => $totals['domestic_student_quantity'], 'C' => $totals['guide_taxable_amount'], 'D' => $totals['guide_tax'], 'E' => $totals['guide_after_tax'],
            'F' => $totals['foreign_quantity'], 'G' => $totals['guide_count'], 'H' => $totals['guide_amount'], 'I' => $totals['guide_fee'],
            'J' => $totals['lunch'], 'K' => $totals['kgph_net_deposit'], 'L' => $totals['nett_income_1'],
        ]);

        $files['xl/worksheets/sheet1.xml'] = $xml;

        return $this->zip($files);
    }

    private function insertRows(string $xml, int $insertAt, int $count, int $sampleRow): string
    {
        if ($count === 0) {
            return $xml;
        }

        preg_match('/<row\b[^>]*\br="'.$sampleRow.'"[^>]*>.*?<\/row>/s', $xml, $sample);
        if (! isset($sample[0])) {
            throw new RuntimeException('Baris template Excel untuk laporan tidak ditemukan.');
        }
        $xml = preg_replace_callback('/(<row\b[^>]*\br=")(\d+)("[^>]*>)/', fn (array $match): string => (int) $match[2] >= $insertAt ? $match[1].((int) $match[2] + $count).$match[3] : $match[0], $xml) ?? $xml;
        $xml = preg_replace_callback('/(\br=")([A-Z]+)(\d+)(")/', fn (array $match): string => (int) $match[3] >= $insertAt ? $match[1].$match[2].((int) $match[3] + $count).$match[4] : $match[0], $xml) ?? $xml;
        $xml = preg_replace_callback('/\bref="([A-Z]+\d+)(?::([A-Z]+\d+))?"/', function (array $match) use ($insertAt, $count): string {
            $shift = static fn (string $cell): string => preg_replace_callback('/([A-Z]+)(\d+)/', fn (array $part): string => (int) $part[2] >= $insertAt ? $part[1].((int) $part[2] + $count) : $part[0], $cell) ?? $cell;

            return 'ref="'.$shift($match[1]).(isset($match[2]) ? ':'.$shift($match[2]) : '').'"';
        }, $xml) ?? $xml;

        $inserted = '';
        for ($row = $insertAt; $row < $insertAt + $count; $row++) {
            $copy = preg_replace('/(<row\b[^>]*\br=")'.$sampleRow.'("[^>]*>)/', '$1'.$row.'$2', $sample[0], 1) ?? $sample[0];
            $copy = preg_replace_callback('/(\br=")([A-Z]+)'.$sampleRow.'(")/', fn (array $match): string => $match[1].$match[2].$row.$match[3], $copy) ?? $copy;
            $inserted .= $copy;
        }

        return preg_replace('/(<row\b[^>]*\br="'.$insertAt.'"[^>]*>)/', $inserted.'$1', $xml, 1) ?? $xml;
    }

    /** @param array<string, int|string> $values */
    private function setRow(string &$xml, int $row, array $values): void
    {
        foreach ($values as $column => $value) {
            $this->setCell($xml, $column.$row, $value);
        }
    }

    /** @param list<string> $columns */
    private function clearRow(string &$xml, int $row, array $columns): void
    {
        $values = array_fill_keys($columns, 0);
        $values['A'] = '';
        $this->setRow($xml, $row, $values);
    }

    private function setCell(string &$xml, string $reference, int|string $value): void
    {
        $pattern = '/<c\b(?=[^>]*\br="'.preg_quote($reference, '/').'"[^>]*)(?:[^>]*\/\s*>|[^>]*>.*?<\/c>)/s';
        if (preg_match($pattern, $xml, $match) === 1) {
            preg_match('/^<c\b([^>]*?)(?:\/\s*>|>)/', $match[0], $attributes);
            $cellAttributes = preg_replace('/\s+t="[^"]*"/', '', $attributes[1] ?? '');
            $replacement = is_int($value)
                ? '<c'.$cellAttributes.'><v>'.$value.'</v></c>'
                : '<c'.$cellAttributes.' t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            $xml = preg_replace($pattern, $replacement, $xml, 1) ?? $xml;

            return;
        }

        $row = (int) preg_replace('/\D/', '', $reference);
        $replacement = is_int($value)
            ? '<c r="'.$reference.'"><v>'.$value.'</v></c>'
            : '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
        $xml = preg_replace('/(<row\b[^>]*\br="'.$row.'"[^>]*>)/', '$1'.$replacement, $xml, 1) ?? $xml;
    }

    private function dateLabel(CarbonImmutable $date): string
    {
        $weekdays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return $weekdays[(int) $date->format('w')].' '.$date->format('j').' '.$this->monthName($date).' '.$date->format('Y');
    }

    private function monthName(CarbonImmutable $date): string
    {
        return [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'][(int) $date->format('n')];
    }

    /** @return array<string, string> */
    private function unzip(string $archive): array
    {
        $end = strrpos($archive, "PK\x05\x06");
        if ($end === false) {
            throw new RuntimeException('File template Excel rusak.');
        }
        $endFields = unpack('Vsignature/vdisk/vdirectoryDisk/ventriesDisk/ventries/VdirectorySize/VdirectoryOffset/vcommentLength', substr($archive, $end, 22));
        $offset = (int) $endFields['directoryOffset'];
        $files = [];
        for ($index = 0; $index < (int) $endFields['entries']; $index++) {
            $fields = unpack('Vsignature/vmade/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength/vcommentLength/vdisk/vinternal/Vexternal/VlocalOffset', substr($archive, $offset, 46));
            $name = substr($archive, $offset + 46, (int) $fields['nameLength']);
            $local = (int) $fields['localOffset'];
            $localFields = unpack('Vsignature/vneeded/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLength/vextraLength', substr($archive, $local, 30));
            $start = $local + 30 + (int) $localFields['nameLength'] + (int) $localFields['extraLength'];
            $compressed = substr($archive, $start, (int) $fields['compressed']);
            $content = (int) $fields['method'] === 8 ? gzinflate($compressed) : $compressed;
            if (! str_ends_with($name, '/') && is_string($content)) {
                $files[$name] = $content;
            }
            $offset += 46 + (int) $fields['nameLength'] + (int) $fields['extraLength'] + (int) $fields['commentLength'];
        }

        return $files;
    }

    /** @param array<string, string> $files */
    private function zip(array $files): string
    {
        $body = '';
        $directory = '';
        foreach ($files as $name => $content) {
            $compressed = gzdeflate($content);
            $checksum = crc32($content);
            $nameLength = strlen($name);
            $localOffset = strlen($body);
            $body .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 8, 0, 0, $checksum, strlen($compressed), strlen($content), $nameLength, 0).$name.$compressed;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 8, 0, 0, $checksum, strlen($compressed), strlen($content), $nameLength, 0, 0, 0, 0, 0, $localOffset).$name;
        }

        return $body.$directory.pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), strlen($directory), strlen($body), 0);
    }
}
