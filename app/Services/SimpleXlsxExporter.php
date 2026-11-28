<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

class SimpleXlsxExporter
{
    /**
     * Build a styled XLSX workbook binary in a temporary file and return its path.
     *
     * @param  array<int, array{
     *     header: string,
     *     align?: 'left'|'center'|'right',
     *     type?: 'string'|'int'|'currency',
     *     min_width?: int,
     *     total?: bool
     * }>  $columns
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    public function createWorkbook(
        string $sheetTitle,
        string $reportTitle,
        string $subtitle,
        array $columns,
        array $rows,
        string $emptyMessage = 'Tidak ada data untuk ditampilkan.'
    ): string {
        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Unable to create temporary file for XLSX export.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Unable to open ZipArchive for XLSX export.');
        }

        $safeSheetTitle = $this->sanitizeSheetTitle($sheetTitle);

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($safeSheetTitle));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSheetXml($reportTitle, $subtitle, $columns, $rows, $emptyMessage));
        $zip->close();

        return $tempPath;
    }

    private function sanitizeSheetTitle(string $title): string
    {
        $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', $title) ?? 'Laporan';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? 'Laporan');
        $clean = mb_substr($clean, 0, 31);

        return $clean !== '' ? $clean : 'Laporan';
    }

    private function escapeXml(string $value): string
    {
        // Strip invalid XML 1.0 control characters (keep tab, LF, CR)
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function sanitizeFormulaCell(?string $val): string
    {
        $str = (string) ($val ?? '');
        $trimmed = ltrim($str, " \t\r\n");
        if ($trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)) {
            return "'".$str;
        }
        if ($str !== '' && in_array($str[0], ["\t", "\r", "\n"], true)) {
            return "'".$str;
        }

        return $str;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    /**
     * @param  array<int, array<string, mixed>>  $columns
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    private function buildSheetXml(
        string $reportTitle,
        string $subtitle,
        array $columns,
        array $rows,
        string $emptyMessage
    ): string {
        $colCount = count($columns);
        $lastCol = $this->columnLetter($colCount - 1);

        // Compute column widths from headers and cell values
        $widths = [];
        foreach ($columns as $cIdx => $col) {
            $maxLen = mb_strlen($col['header']);
            foreach ($rows as $row) {
                $val = $row[$cIdx] ?? '';
                if (($col['type'] ?? 'string') === 'currency') {
                    $display = 'Rp '.number_format((float) $val, 0, ',', '.');
                } elseif (($col['type'] ?? 'string') === 'int') {
                    $display = number_format((float) $val, 0, ',', '.');
                } else {
                    $display = (string) $val;
                }
                $len = mb_strlen($display);
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }
            $minW = $col['min_width'] ?? 10;
            $widths[$cIdx] = min(52, max($minW, $maxLen + 4));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0">';
        $xml .= '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>';
        $xml .= '</sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="20"/>';

        $xml .= '<cols>';
        foreach ($widths as $cIdx => $w) {
            $colNum = $cIdx + 1;
            $xml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $xml .= '</cols>';

        $xml .= '<sheetData>';

        // Row 1: Report Title
        $xml .= '<row r="1" ht="28" customHeight="1">';
        $xml .= $this->stringCell('A1', $reportTitle, 1);
        for ($c = 1; $c < $colCount; $c++) {
            $xml .= '<c r="'.$this->columnLetter($c).'1" s="1"/>';
        }
        $xml .= '</row>';

        // Row 2: Subtitle / Filter Summary
        $xml .= '<row r="2" ht="20" customHeight="1">';
        $xml .= $this->stringCell('A2', $subtitle, 2);
        for ($c = 1; $c < $colCount; $c++) {
            $xml .= '<c r="'.$this->columnLetter($c).'2" s="2"/>';
        }
        $xml .= '</row>';

        // Row 3: Spacer
        $xml .= '<row r="3" ht="10" customHeight="1"/>';

        // Row 4: Table Headers
        $xml .= '<row r="4" ht="24" customHeight="1">';
        foreach ($columns as $cIdx => $col) {
            $align = $col['align'] ?? 'left';
            $style = match ($align) {
                'center' => 4,
                'right' => 5,
                default => 3,
            };
            $xml .= $this->stringCell($this->columnLetter($cIdx).'4', $col['header'], $style);
        }
        $xml .= '</row>';

        $merges = [
            "A1:{$lastCol}1",
            "A2:{$lastCol}2",
        ];

        $dataStartRow = 5;
        $currentRow = $dataStartRow;

        if (empty($rows)) {
            $xml .= "<row r=\"{$currentRow}\" ht=\"26\" customHeight=\"1\">";
            $xml .= $this->stringCell("A{$currentRow}", $emptyMessage, 17);
            for ($c = 1; $c < $colCount; $c++) {
                $xml .= '<c r="'.$this->columnLetter($c)."{$currentRow}\" s=\"17\"/>";
            }
            $xml .= '</row>';
            $merges[] = "A{$currentRow}:{$lastCol}{$currentRow}";
        } else {
            foreach ($rows as $rowIndex => $row) {
                $isEven = ($rowIndex % 2) === 1;
                $xml .= "<row r=\"{$currentRow}\" ht=\"21\" customHeight=\"1\">";

                foreach ($columns as $cIdx => $col) {
                    $ref = $this->columnLetter($cIdx).$currentRow;
                    $type = $col['type'] ?? 'string';
                    $align = $col['align'] ?? 'left';
                    $val = $row[$cIdx] ?? '';

                    if ($type === 'currency') {
                        $style = $isEven ? 13 : 12;
                        $xml .= $this->numberCell($ref, (float) $val, $style);
                    } elseif ($type === 'int') {
                        $style = $align === 'center'
                            ? ($isEven ? 9 : 8)
                            : ($isEven ? 11 : 10);
                        $xml .= $this->numberCell($ref, (int) $val, $style);
                    } else {
                        $style = $isEven ? 7 : 6;
                        $xml .= $this->stringCell($ref, $this->sanitizeFormulaCell((string) $val), $style);
                    }
                }

                $xml .= '</row>';
                $currentRow++;
            }

            $dataEndRow = $currentRow - 1;

            // Summary Total Row if any column requests total
            $firstTotalIdx = null;
            foreach ($columns as $cIdx => $col) {
                if (! empty($col['total'])) {
                    $firstTotalIdx = $cIdx;
                    break;
                }
            }

            if ($firstTotalIdx !== null && $firstTotalIdx > 0) {
                $totalRow = $currentRow;
                $labelEndCol = $this->columnLetter($firstTotalIdx - 1);
                $xml .= "<row r=\"{$totalRow}\" ht=\"24\" customHeight=\"1\">";

                $xml .= $this->stringCell("A{$totalRow}", 'TOTAL KESELURUHAN', 14);
                for ($c = 1; $c < $firstTotalIdx; $c++) {
                    $xml .= '<c r="'.$this->columnLetter($c)."{$totalRow}\" s=\"14\"/>";
                }
                if ($firstTotalIdx > 1) {
                    $merges[] = "A{$totalRow}:{$labelEndCol}{$totalRow}";
                }

                for ($c = $firstTotalIdx; $c < $colCount; $c++) {
                    $col = $columns[$c];
                    $colLetter = $this->columnLetter($c);
                    $ref = "{$colLetter}{$totalRow}";
                    if (! empty($col['total'])) {
                        $style = ($col['type'] ?? 'int') === 'currency' ? 16 : 15;
                        $xml .= "<c r=\"{$ref}\" s=\"{$style}\"><f>SUM({$colLetter}{$dataStartRow}:{$colLetter}{$dataEndRow})</f></c>";
                    } else {
                        $xml .= "<c r=\"{$ref}\" s=\"14\"/>";
                    }
                }

                $xml .= '</row>';
            }
        }

        $xml .= '</sheetData>';

        if (! empty($merges)) {
            $xml .= '<mergeCells count="'.count($merges).'">';
            foreach ($merges as $merge) {
                $xml .= "<mergeCell ref=\"{$merge}\"/>";
            }
            $xml .= '</mergeCells>';
        }

        $xml .= '</worksheet>';

        return $xml;
    }

    private function stringCell(string $ref, string $value, int $styleId): string
    {
        return "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$styleId}\"><is><t xml:space=\"preserve\">".$this->escapeXml($value).'</t></is></c>';
    }

    private function numberCell(string $ref, int|float $value, int $styleId): string
    {
        return "<c r=\"{$ref}\" t=\"n\" s=\"{$styleId}\"><v>{$value}</v></c>";
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function buildWorkbookXml(string $sheetTitle): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'
            .'<sheet name="'.$this->escapeXml($sheetTitle).'" sheetId="1" r:id="rId1"/>'
            .'</sheets>'
            .'</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2">'
            .'<numFmt numFmtId="164" formatCode="#,##0"/>'
            .'<numFmt numFmtId="165" formatCode="&quot;Rp &quot;#,##0"/>'
            .'</numFmts>'
            .'<fonts count="6">'
            .'<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="13"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><sz val="9.5"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="7">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEA580C"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFFFF7ED"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="4">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FF334155"/></left><right style="thin"><color rgb="FF334155"/></right><top style="thin"><color rgb="FF334155"/></top><bottom style="thin"><color rgb="FF334155"/></bottom><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="medium"><color rgb="FF94A3B8"/></top><bottom style="double"><color rgb="FF475569"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="18">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="4" fillId="6" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="4" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="165" fontId="4" fillId="6" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="5" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'</cellXfs>'
            .'</styleSheet>';
    }
}
