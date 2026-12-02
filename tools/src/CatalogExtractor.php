<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tools;

use RuntimeException;

/**
 * Extrae los catálogos (hoja "Catálogos") y los códigos de retorno (hoja "CódigosRetorno")
 * del Excel de Reglas de validación de SUNAT.
 */
final class CatalogExtractor
{
    public const CATALOG_SHEET = 'Catálogos';
    public const RETURN_CODE_SHEET = 'CódigosRetorno';

    /**
     * @param list<string> $references Catálogos que solo remiten a un estándar externo (ISO 4217, UN/ECE, INEI, ...)
     * @param list<string> $excluded   Catálogos con estructura especial que no se publican
     * @param list<string> $headings   Títulos de sección entre catálogos (filas con una sola celda) que se omiten
     */
    public function __construct(
        private XlsxReader $reader,
        private array $references,
        private array $excluded,
        private array $headings = [],
    ) {
    }

    /**
     * @return array<string, array<string, mixed>> Id del catálogo => definición
     */
    public function extractCatalogs(): array
    {
        $rows = $this->reader->getRows(self::CATALOG_SHEET);
        $starts = [];
        foreach ($rows as $number => $cells) {
            if (isset($cells[0], $cells[1]) && str_starts_with($cells[0], 'No')) {
                $starts[] = $number;
            }
        }

        $catalogs = [];
        foreach ($starts as $index => $start) {
            $end = $starts[$index + 1] ?? PHP_INT_MAX;
            $block = array_filter($rows, static fn (int $n): bool => $n > $start && $n < $end, ARRAY_FILTER_USE_KEY);
            $id = $this->normalizeId($rows[$start][1]);

            if (in_array($id, $this->excluded, true)) {
                continue;
            }

            if (isset($catalogs[$id])) {
                throw new RuntimeException("Catálogo $id duplicado (fila $start).");
            }

            $catalogs[$id] = $this->buildCatalog($id, array_values($block), $start);
        }

        ksort($catalogs, SORT_NATURAL);

        return $catalogs;
    }

    /**
     * @return array<string, string> Código => mensaje
     */
    public function extractReturnCodes(): array
    {
        $codes = [];
        foreach ($this->reader->getRows(self::RETURN_CODE_SHEET) as $number => $cells) {
            $code = $cells[0] ?? '';
            if (!preg_match('/^\d+$/', $code)) {
                continue; // Encabezados
            }

            $code = str_pad($code, 4, '0', STR_PAD_LEFT);
            $message = $cells[1] ?? '';
            if ($message === '') {
                throw new RuntimeException("Código de retorno $code sin descripción (fila $number).");
            }

            if (isset($codes[$code]) && $codes[$code] !== $message) {
                throw new RuntimeException("Código de retorno $code duplicado con otra descripción (fila $number).");
            }

            $codes[$code] = $message;
        }

        ksort($codes, SORT_STRING);

        return $codes;
    }

    /**
     * @param list<array<int, string>> $rows Filas del bloque: título, encabezado y datos
     *
     * @return array<string, mixed>
     */
    private function buildCatalog(string $id, array $rows, int $start): array
    {
        $name = $rows[0][1] ?? '';
        $header = $rows[1] ?? [];
        $data = array_slice($rows, 2);

        if (in_array($id, $this->references, true)) {
            return [
                'id' => $id,
                'name' => $name,
                'reference' => [
                    'standard' => $data[0][0] ?? '',
                    'url' => $data[1][0] ?? null,
                ],
                'items' => [],
            ];
        }

        $attributes = $this->getAttributeNames($header);
        $items = [];
        foreach ($data as $cells) {
            if (count($cells) === 1 && in_array($cells[0] ?? null, $this->headings, true)) {
                continue;
            }

            $code = $cells[0] ?? '';
            $description = $cells[1] ?? '';
            if ($code === '' || $description === '') {
                throw new RuntimeException("Catálogo $id (fila $start): fila sin código o sin descripción: ".json_encode($cells, JSON_UNESCAPED_UNICODE));
            }

            if (isset($items[$code])) {
                throw new RuntimeException("Catálogo $id (fila $start): código $code duplicado.");
            }

            $item = ['description' => $description];
            foreach ($attributes as $column => $attribute) {
                if (isset($cells[$column])) {
                    $item['attributes'][$attribute] = $cells[$column];
                }
            }

            $items[$code] = $item;
        }

        return [
            'id' => $id,
            'name' => $name,
            'attributes' => array_values($attributes),
            'items' => $items,
        ];
    }

    /**
     * Columnas adicionales al código y la descripción, con el nombre del encabezado en snake_case.
     *
     * @param array<int, string> $header
     *
     * @return array<int, string> Índice de columna => nombre del atributo
     */
    private function getAttributeNames(array $header): array
    {
        $names = [];
        foreach ($header as $column => $title) {
            if ($column < 2) {
                continue;
            }

            $names[$column] = $this->slug($title);
        }

        return $names;
    }

    private function slug(string $value): string
    {
        $ascii = strtr(mb_strtolower($value), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $slug = preg_replace('/[^a-z0-9]+/', '_', $ascii) ?? '';

        return trim($slug, '_');
    }

    private function normalizeId(string $id): string
    {
        return preg_match('/^\d$/', $id) ? '0'.$id : $id;
    }
}
