<?php

declare(strict_types=1);

/*
 * Regenera resources/ desde el Excel de Reglas de validación de SUNAT.
 *
 * Uso: php tools/generate.php RUTA/Reglas_de_validacion.xlsx [--version=DD.MM.AAAA]
 *
 * Si no se indica --version, se toma la fecha DD.MM.AAAA del nombre del archivo.
 */

use Greenter\SunatCatalog\Tools\CatalogExtractor;
use Greenter\SunatCatalog\Tools\ResourceWriter;
use Greenter\SunatCatalog\Tools\XlsxReader;

require dirname(__DIR__).'/vendor/autoload.php';

$args = array_slice($argv, 1);
$options = [];
$files = [];
foreach ($args as $arg) {
    if (preg_match('/^--(\w+)=(.*)$/', $arg, $match)) {
        $options[$match[1]] = $match[2];
    } else {
        $files[] = $arg;
    }
}

if (count($files) !== 1) {
    fwrite(STDERR, "Uso: php tools/generate.php RUTA/Reglas_de_validacion.xlsx [--version=DD.MM.AAAA]\n");
    exit(1);
}

$file = $files[0];
$version = $options['version'] ?? (preg_match('/(\d{2}\.\d{2}\.\d{4})/', basename($file), $m) ? $m[1] : null);
if ($version === null) {
    fwrite(STDERR, "No se encontró la versión (DD.MM.AAAA) en el nombre del archivo: indicar --version.\n");
    exit(1);
}

$definitions = require __DIR__.'/definitions.php';

try {
    $extractor = new CatalogExtractor(new XlsxReader($file), $definitions['references'], $definitions['excluded']);
    $catalogs = $extractor->extractCatalogs();
    $returnCodes = $extractor->extractReturnCodes();

    (new ResourceWriter(dirname(__DIR__).'/resources'))->write($catalogs, $returnCodes, [
        'document' => 'Reglas de validación de los comprobantes electrónicos (SUNAT)',
        'version' => $version,
        'file' => basename($file),
        'sha256' => (string)hash_file('sha256', $file),
    ]);
} catch (RuntimeException $e) {
    fwrite(STDERR, 'Error: '.$e->getMessage()."\n");
    exit(1);
}

printf("%d catálogos y %d códigos de retorno (versión %s).\n", count($catalogs), count($returnCodes), $version);
