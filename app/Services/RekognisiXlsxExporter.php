<?php

namespace App\Services;

use ZipArchive;

class RekognisiXlsxExporter
{
    /**
     * Generate a genuine, styled .xlsx file (OpenXML) with grid borders,
     * colored table header, column widths, text wrapping, and autofilter.
     */
    public function generateTempFile(array $rows, string $subtitle = ''): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'rekognisi_xlsx_');
        if ($tempPath === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk export XLSX.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuka arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildSheetXml($rows, $subtitle));

        $zip->close();

        return $tempPath;
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Rekognisi Mahasiswa" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Style indices (cellXfs):
     * 0 = Default
     * 1 = Title (Bold 14pt, #17334F)
     * 2 = Subtitle (Italic 10pt, #64748B)
     * 3 = Table Header (Bold 11pt White, #416F65 fill, center, border)
     * 4 = Data Center (10pt, white fill, center, thin border)
     * 5 = Data Left Wrap (10pt, white fill, left + wrap, thin border)
     * 6 = Data Center Zebra (10pt, #F8FAFC fill, center, thin border)
     * 7 = Data Left Wrap Zebra (10pt, #F8FAFC fill, left + wrap, thin border)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            .   '<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="14"/><color rgb="FF17334F"/><name val="Calibri"/></font>'
            .   '<font><i/><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF416F65"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border>'
            .     '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .     '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .     '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .     '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .     '<diagonal/>'
            .   '</border>'
            .   '<border>'
            .     '<left style="thin"><color rgb="FF345C53"/></left>'
            .     '<right style="thin"><color rgb="FF345C53"/></right>'
            .     '<top style="thin"><color rgb="FF345C53"/></top>'
            .     '<bottom style="medium"><color rgb="FF17334F"/></bottom>'
            .     '<diagonal/>'
            .   '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildSheetXml(array $rows, string $subtitle): string
    {
        $headers = [
            'No',
            'Nama Mahasiswa',
            'NIM',
            'Angkatan',
            'Nama Kegiatan',
            'Bidang Rekognisi',
            'Kategori Tingkat',
            'Deskripsi',
            'Tanggal Input',
        ];

        $colWidths = [6, 26, 16, 12, 34, 20, 20, 44, 18];
        $centerCols = [0, 2, 3, 5, 6, 8]; // 0-indexed columns centered

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $width) {
            $colNum = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        // Row 1: Title
        $sheetData .= '<row r="1" ht="26" customHeight="1">'
            . '<c r="A1" t="inlineStr" s="1"><is><t>' . $this->esc('LAPORAN DATA REKOGNISI MAHASISWA') . '</t></is></c>'
            . '</row>';

        // Row 2: Subtitle / export info
        $sheetData .= '<row r="2" ht="18" customHeight="1">'
            . '<c r="A2" t="inlineStr" s="2"><is><t>' . $this->esc($subtitle) . '</t></is></c>'
            . '</row>';

        // Row 4: Table Header
        $headerRowNum = 4;
        $sheetData .= '<row r="' . $headerRowNum . '" ht="28" customHeight="1">';
        foreach ($headers as $idx => $h) {
            $ref = $this->colLetter($idx + 1) . $headerRowNum;
            $sheetData .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t>' . $this->esc($h) . '</t></is></c>';
        }
        $sheetData .= '</row>';

        // Data Rows starting at Row 5
        $currentRow = 5;
        foreach ($rows as $rowIndex => $row) {
            $isZebra = ($rowIndex % 2) === 1;
            $descLen = mb_strlen((string) ($row[7] ?? ''));
            $estimatedLines = max(1, (int) ceil($descLen / 42));
            $rowHeight = max(22, min(120, $estimatedLines * 15 + 8));

            $sheetData .= '<row r="' . $currentRow . '" ht="' . $rowHeight . '" customHeight="1">';
            foreach ($row as $colIdx => $val) {
                $ref = $this->colLetter($colIdx + 1) . $currentRow;
                $isCenter = in_array($colIdx, $centerCols, true);
                $styleId = $isZebra ? ($isCenter ? 6 : 7) : ($isCenter ? 4 : 5);

                if ($colIdx === 0 && is_numeric($val)) {
                    $sheetData .= '<c r="' . $ref . '" s="' . $styleId . '"><v>' . (int) $val . '</v></c>';
                } else {
                    $sheetData .= '<c r="' . $ref . '" t="inlineStr" s="' . $styleId . '"><is><t>' . $this->esc((string) $val) . '</t></is></c>';
                }
            }
            $sheetData .= '</row>';
            $currentRow++;
        }

        $lastRow = max($headerRowNum, $currentRow - 1);
        $sheetData .= '</sheetData>';

        $mergeCells = '<mergeCells count="2">'
            . '<mergeCell ref="A1:I1"/>'
            . '<mergeCell ref="A2:I2"/>'
            . '</mergeCells>';

        $autoFilter = '<autoFilter ref="A4:I' . $lastRow . '"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews>'
            .   '<sheetView showGridLines="1" tabSelected="1" workbookViewId="0">'
            .     '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
            .   '</sheetView>'
            . '</sheetViews>'
            . '<sheetFormatPr defaultRowHeight="20"/>'
            . $colsXml
            . $sheetData
            . $autoFilter
            . $mergeCells
            . '</worksheet>';
    }
}
