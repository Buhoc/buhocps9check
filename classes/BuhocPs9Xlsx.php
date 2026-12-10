<?php
/**
 * Buhoc PrestaShop 9 Compatibility Checker
 *
 * Hoja de Excel (.xlsx) mínima, sin librerías ni la extensión zip, para que funcione también
 * en tiendas antiguas con PHP 5.6. Una sola hoja, con cabecera, filtros y colores por resultado.
 *
 * @author    Buhoc <https://www.buhoc.com>
 * @copyright Buhoc
 * @license   MIT
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BuhocPs9Xlsx
{
    // Estilos de celda definidos en styles(): 1 cabecera, 2 texto, 3-5 resultado.
    const STYLE_HEADER = 1;
    const STYLE_TEXT = 2;
    const STYLE_BLOCKED = 3;
    const STYLE_REVIEW = 4;
    const STYLE_RETIRED = 5;

    /**
     * @param string $sheetName
     * @param array $headers Textos de la cabecera
     * @param array $rows Filas; cada celda es un texto o array(texto, estilo)
     * @param array $widths Anchos de columna en caracteres
     *
     * @return string Contenido binario del archivo .xlsx
     */
    public static function build($sheetName, array $headers, array $rows, array $widths)
    {
        $sheetName = trim(preg_replace('#[\[\]\*\?/\\\\:]#', ' ', $sheetName));
        $sheetName = function_exists('mb_substr') ? mb_substr($sheetName, 0, 31, 'UTF-8') : substr($sheetName, 0, 31);

        $files = array(
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="' . self::xml($sheetName) . '" sheetId="1" r:id="rId1"/></sheets>'
                . '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\'' . self::xml(str_replace("'", "''", $sheetName)) . '\'!$A$1:$' . self::col(count($headers) - 1) . '$' . (count($rows) + 1) . '</definedName></definedNames>'
                . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => self::styles(),
            'xl/worksheets/sheet1.xml' => self::sheet($headers, $rows, $widths),
        );

        return self::zip($files);
    }

    private static function sheet(array $headers, array $rows, array $widths)
    {
        $last = self::col(count($headers) - 1);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>';
        foreach ($widths as $i => $width) {
            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (float) $width . '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';

        $all = array_merge(array(array_map(function ($h) {
            return array($h, BuhocPs9Xlsx::STYLE_HEADER);
        }, $headers)), $rows);
        foreach ($all as $r => $row) {
            $xml .= '<row r="' . ($r + 1) . '">';
            foreach (array_values($row) as $c => $cell) {
                $style = self::STYLE_TEXT;
                if (is_array($cell)) {
                    $style = $cell[1];
                    $cell = $cell[0];
                }
                $xml .= '<c r="' . self::col($c) . ($r + 1) . '" s="' . (int) $style . '" t="inlineStr"><is><t xml:space="preserve">'
                    . self::xml((string) $cell) . '</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData><autoFilter ref="A1:' . $last . (count($rows) + 1) . '"/>'
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }

    private static function styles()
    {
        $fill = function ($rgb) {
            return '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $rgb . '"/><bgColor indexed="64"/></patternFill></fill>';
        };
        $xf = function ($font, $fill) {
            return '<xf numFmtId="0" fontId="' . $font . '" fillId="' . $fill . '" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
                . '<alignment vertical="top" wrapText="1"/></xf>';
        };

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFA1211B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF6B5200"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF5A3F8C"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="6"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . $fill('2466A8') . $fill('FDE3E1') . $fill('FFF3D6') . $fill('EEE7F8') . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FFD7E0EC"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . $xf(1, 2) . $xf(0, 0) . $xf(2, 3) . $xf(3, 4) . $xf(4, 5) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /**
     * ZIP sin compresión (método «stored»), suficiente para Excel, LibreOffice y Numbers.
     */
    private static function zip(array $files)
    {
        $data = '';
        $central = '';
        $time = getdate();
        $dosTime = ($time['hours'] << 11) | ($time['minutes'] << 5) | (int) ($time['seconds'] / 2);
        $dosDate = (max(0, $time['year'] - 1980) << 9) | ($time['mon'] << 5) | $time['mday'];

        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $size = strlen($content);
            $offset = strlen($data);
            $common = pack('vvvvVVVv', 0x0800, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name));
            $data .= pack('Vv', 0x04034b50, 20) . $common . pack('v', 0) . $name . $content;
            $central .= pack('Vvv', 0x02014b50, 20, 20) . $common . pack('vvvvVV', 0, 0, 0, 0, 0, $offset) . $name;
        }

        return $data . $central
            . pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), strlen($central), strlen($data), 0);
    }

    private static function col($index)
    {
        $name = '';
        for ($i = $index + 1; $i > 0; $i = (int) (($i - 1) / 26)) {
            $name = chr(65 + (($i - 1) % 26)) . $name;
        }

        return $name;
    }

    private static function xml($text)
    {
        // Quita los caracteres de control que XML no admite.
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
