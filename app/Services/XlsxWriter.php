<?php

namespace App\Services;

class XlsxWriter
{
    /**
     * @param  list<string>  $headers
     * @param  list<array<string, int|string>>  $rows
     * @param  array<string, int>  $totals
     */
    public function write(string $sheetName, array $headers, array $rows, array $totals): string
    {
        $sheetName = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', '-', $sheetName) ?: 'Laporan', 0, 31);
        $data = [];
        foreach ($rows as $row) {
            $data[] = array_values($row);
        }
        $data[] = array_map(fn (string $header, int $index): int|string => $index === 0 ? 'TOTAL' : ($totals[$header] ?? 0), $headers, array_keys($headers));

        $xmlRows = '<row r="1">';
        foreach ($headers as $index => $header) {
            $xmlRows .= $this->cell($this->column($index + 1).'1', $header, true);
        }
        $xmlRows .= '</row>';
        foreach ($data as $rowIndex => $row) {
            $excelRow = $rowIndex + 2;
            $xmlRows .= '<row r="'.$excelRow.'">';
            foreach ($row as $columnIndex => $value) {
                $xmlRows .= $this->cell($this->column($columnIndex + 1).$excelRow, $value, ! is_int($value) && ! is_float($value));
            }
            $xmlRows .= '</row>';
        }

        $lastColumn = $this->column(count($headers));
        $lastRow = count($data) + 1;
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="'.$this->escape($sheetName).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:'.$lastColumn.$lastRow.'"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="18"/><sheetData>'.$xmlRows.'</sheetData><autoFilter ref="A1:'.$lastColumn.($lastRow - 1).'"/></worksheet>',
        ];

        return $this->zip($files);
    }

    private function cell(string $reference, int|float|string $value, bool $isString): string
    {
        if ($isString) {
            return '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$this->escape((string) $value).'</t></is></c>';
        }

        return '<c r="'.$reference.'"><v>'.(string) $value.'</v></c>';
    }

    private function column(int $number): string
    {
        $column = '';
        while ($number > 0) {
            $number--;
            $column = chr(65 + ($number % 26)).$column;
            $number = intdiv($number, 26);
        }

        return $column;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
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
            $offset = strlen($body);
            $body .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 8, 0, 0, $checksum, strlen($compressed), strlen($content), $nameLength, 0).$name.$compressed;
            $directory .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 8, 0, 0, $checksum, strlen($compressed), strlen($content), $nameLength, 0, 0, 0, 0, 0, $offset).$name;
        }

        return $body.$directory.pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), strlen($directory), strlen($body), 0);
    }
}
