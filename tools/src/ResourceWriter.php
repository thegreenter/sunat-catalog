<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tools;

use RuntimeException;

/**
 * Escribe los datos como archivos PHP (`return [...]`), que OPcache puede cachear.
 */
final class ResourceWriter
{
    public function __construct(private string $directory)
    {
    }

    /**
     * @param array<string, array<string, mixed>> $catalogs
     * @param array<string, string>               $returnCodes
     * @param array<string, string>               $source
     */
    public function write(array $catalogs, array $returnCodes, array $source): void
    {
        $catalogDir = $this->directory.'/catalogs';
        if (!is_dir($catalogDir) && !mkdir($catalogDir, 0777, true) && !is_dir($catalogDir)) {
            throw new RuntimeException("No se puede crear el directorio $catalogDir.");
        }

        foreach (glob($catalogDir.'/*.php') ?: [] as $old) {
            unlink($old);
        }

        $header = sprintf('Generado por tools/generate.php desde "%s" (versión %s). No editar a mano.', $source['file'], $source['version']);
        foreach ($catalogs as $id => $catalog) {
            $this->writeFile($catalogDir."/$id.php", $catalog, $header);
        }

        $this->writeFile($this->directory.'/return-codes.php', $returnCodes, $header);
        $this->writeFile($this->directory.'/source.php', $source + ['catalogs' => array_map('strval', array_keys($catalogs))], $header);
    }

    /**
     * @param array<mixed> $data
     */
    private function writeFile(string $filename, array $data, string $header): void
    {
        $content = "<?php\n\n// $header\n\nreturn ".$this->export($data, 0).";\n";
        if (file_put_contents($filename, $content) === false) {
            throw new RuntimeException("No se puede escribir $filename.");
        }
    }

    /**
     * @param mixed $value
     */
    private function export($value, int $level): string
    {
        if (!is_array($value)) {
            return var_export($value, true);
        }

        if ($value === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $level + 1);
        $isList = array_is_list($value);
        $lines = [];
        foreach ($value as $key => $item) {
            $prefix = $isList ? '' : var_export((string)$key, true).' => ';
            $lines[] = $indent.$prefix.$this->export($item, $level + 1).',';
        }

        return "[\n".implode("\n", $lines)."\n".str_repeat('    ', $level).']';
    }
}
