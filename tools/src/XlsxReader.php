<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tools;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

/**
 * Lector mínimo de XLSX (solo valores de celdas, sin estilos ni fórmulas), sin dependencias externas.
 */
final class XlsxReader
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const NS_PKG_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private ZipArchive $zip;

    /**
     * @var list<string>
     */
    private array $sharedStrings = [];

    /**
     * Nombre de la hoja => ruta dentro del zip.
     *
     * @var array<string, string>
     */
    private array $sheets = [];

    public function __construct(string $filename)
    {
        $zip = new ZipArchive();
        if (!is_file($filename) || $zip->open($filename, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException("No se puede abrir el archivo XLSX: $filename");
        }

        $this->zip = $zip;
        $this->loadSharedStrings();
        $this->loadSheets();
    }

    /**
     * @return list<string>
     */
    public function getSheetNames(): array
    {
        return array_keys($this->sheets);
    }

    /**
     * Filas de la hoja: número de fila => [índice de columna (0 = A) => valor].
     * Las celdas vacías se omiten y los valores se devuelven sin espacios al inicio ni al final.
     *
     * @return array<int, array<int, string>>
     */
    public function getRows(string $sheetName): array
    {
        if (!isset($this->sheets[$sheetName])) {
            throw new RuntimeException("La hoja '$sheetName' no existe.");
        }

        $xpath = $this->loadXml($this->sheets[$sheetName]);
        $rows = [];
        foreach ($xpath->query('//m:sheetData/m:row') as $rowNode) {
            /** @var DOMElement $rowNode */
            $cells = [];
            foreach ($xpath->query('m:c', $rowNode) as $cell) {
                /** @var DOMElement $cell */
                $value = $this->getCellValue($xpath, $cell);
                if ($value !== '') {
                    $cells[$this->getColumnIndex($cell->getAttribute('r'))] = $value;
                }
            }

            if ($cells !== []) {
                $rows[(int)$rowNode->getAttribute('r')] = $cells;
            }
        }

        return $rows;
    }

    private function getCellValue(DOMXPath $xpath, DOMElement $cell): string
    {
        $type = $cell->getAttribute('t');
        if ($type === 'inlineStr') {
            return $this->normalize($this->getText($xpath, 'm:is', $cell));
        }

        $value = $xpath->query('m:v', $cell)->item(0);
        if ($value === null) {
            return '';
        }

        $raw = (string)$value->nodeValue;
        if ($type === 's') {
            return $this->normalize($this->sharedStrings[(int)$raw] ?? '');
        }

        return $this->normalize($type === '' || $type === 'n' ? $this->formatNumber($raw) : $raw);
    }

    /**
     * Los números se guardan como texto en notación de PHP (ejm: "0.5", "25.1", "2").
     */
    private function formatNumber(string $raw): string
    {
        if (!is_numeric($raw)) {
            return $raw;
        }

        $number = (float)$raw;
        if (floor($number) === $number && abs($number) < PHP_INT_MAX) {
            return (string)(int)$number;
        }

        return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
    }

    private function normalize(string $value): string
    {
        // Espacios no separables y saltos de línea de Excel.
        $value = str_replace(["\u{00A0}", "\r\n", "\r"], [' ', "\n", "\n"], $value);

        return trim($value);
    }

    private function getColumnIndex(string $reference): int
    {
        $letters = preg_replace('/\d+/', '', $reference) ?? '';
        $index = 0;
        foreach (str_split(strtoupper($letters)) as $letter) {
            $index = $index * 26 + (ord($letter) - 64);
        }

        return $index - 1;
    }

    private function loadSharedStrings(): void
    {
        if ($this->zip->locateName('xl/sharedStrings.xml') === false) {
            return;
        }

        $xpath = $this->loadXml('xl/sharedStrings.xml');
        foreach ($xpath->query('/m:sst/m:si') as $item) {
            $this->sharedStrings[] = $this->getText($xpath, '.', $item);
        }
    }

    private function loadSheets(): void
    {
        $rels = [];
        $relXpath = $this->loadXml('xl/_rels/workbook.xml.rels');
        foreach ($relXpath->query('/pr:Relationships/pr:Relationship') as $rel) {
            /** @var DOMElement $rel */
            $target = ltrim($rel->getAttribute('Target'), '/');
            $rels[$rel->getAttribute('Id')] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
        }

        $xpath = $this->loadXml('xl/workbook.xml');
        foreach ($xpath->query('/m:workbook/m:sheets/m:sheet') as $sheet) {
            /** @var DOMElement $sheet */
            $id = $sheet->getAttributeNS(self::NS_REL, 'id');
            if (isset($rels[$id])) {
                $this->sheets[trim($sheet->getAttribute('name'))] = $rels[$id];
            }
        }
    }

    /**
     * Texto de un elemento de texto enriquecido (t o varios r/t), sin las anotaciones fonéticas (rPh).
     */
    private function getText(DOMXPath $xpath, string $query, DOMElement $context): string
    {
        $text = '';
        foreach ($xpath->query($query.'/m:t | '.$query.'/m:r/m:t', $context) as $node) {
            $text .= $node->nodeValue;
        }

        return $text;
    }

    private function loadXml(string $path): DOMXPath
    {
        $content = $this->zip->getFromName($path);
        if ($content === false) {
            throw new RuntimeException("El archivo XLSX no contiene $path.");
        }

        $doc = new DOMDocument();
        if (!$doc->loadXML($content, LIBXML_NONET | LIBXML_PARSEHUGE)) {
            throw new RuntimeException("No se puede leer $path del archivo XLSX.");
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('m', self::NS_MAIN);
        $xpath->registerNamespace('pr', self::NS_PKG_REL);

        return $xpath;
    }
}
