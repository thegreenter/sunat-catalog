<?php

declare(strict_types=1);

/*
 * Regenera resources/{fuente}/ desde un Excel de validaciones de SUNAT.
 *
 * Uso: php tools/generate.php --source=cpe|gre RUTA.xlsx [--version=DD.MM.AAAA]
 *
 * - cpe: Reglas de validación de los comprobantes electrónicos (ejm: "Reglas de validación 26.08.2026.xlsx").
 * - gre: Validaciones de la guía de remisión electrónica (ejm: "ValidacionesGREv20261106_publicacion_v1.0.xlsx").
 *
 * Si no se indica --version, se toma del nombre del archivo: DD.MM.AAAA o vAAAAMMDD.
 */

use Greenter\SunatCatalog\Tools\CatalogExtractor;
use Greenter\SunatCatalog\Tools\ResourceWriter;
use Greenter\SunatCatalog\Tools\XlsxReader;

require dirname(__DIR__).'/vendor/autoload.php';

$usage = "Uso: php tools/generate.php --source=cpe|gre RUTA.xlsx [--version=DD.MM.AAAA]\n";
$options = [];
$files = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--(\w+)=(.*)$/', $arg, $match)) {
        $options[$match[1]] = $match[2];
    } else {
        $files[] = $arg;
    }
}

$definitions = require __DIR__.'/definitions.php';
$source = $options['source'] ?? '';
if (count($files) !== 1 || !isset($definitions[$source])) {
    fwrite(STDERR, $usage);
    exit(1);
}

$file = $files[0];
$version = $options['version'] ?? null;
if ($version === null && preg_match('/(\d{2}\.\d{2}\.\d{4})/', basename($file), $m)) {
    $version = $m[1];
} elseif ($version === null && preg_match('/v(\d{4})(\d{2})(\d{2})/', basename($file), $m)) {
    $version = "$m[3].$m[2].$m[1]";
}

if ($version === null) {
    fwrite(STDERR, "No se encontró la versión (DD.MM.AAAA o vAAAAMMDD) en el nombre del archivo: indicar --version.\n");
    exit(1);
}

$definition = $definitions[$source];

try {
    $extractor = new CatalogExtractor(new XlsxReader($file), $definition['references'], $definition['excluded'], $definition['headings'] ?? []);
    $catalogs = $extractor->extractCatalogs();
    $returnCodes = $extractor->extractReturnCodes();

    (new ResourceWriter(dirname(__DIR__).'/resources/'.$source))->write($catalogs, $returnCodes, [
        'source' => $source,
        'document' => $definition['document'],
        'version' => $version,
        'file' => basename($file),
        'sha256' => (string)hash_file('sha256', $file),
    ]);
} catch (RuntimeException $e) {
    fwrite(STDERR, 'Error: '.$e->getMessage()."\n");
    exit(1);
}

printf("%s: %d catálogos y %d códigos de retorno (versión %s).\n", $source, count($catalogs), count($returnCodes), $version);
