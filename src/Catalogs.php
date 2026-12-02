<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

/**
 * Catálogos de SUNAT (Anexo 8) de una fuente. Cada catálogo se carga la primera vez que se usa.
 */
final class Catalogs
{
    private string $directory;

    /**
     * @var array<string, Catalog>
     */
    private array $loaded = [];

    /**
     * @param Source|string|null $source Fuente de los datos (por defecto Source::Cpe) o directorio con datos propios
     */
    public function __construct(Source|string|null $source = null)
    {
        $directory = is_string($source) ? $source : ($source ?? Source::Cpe)->getDirectory();
        $this->directory = rtrim($directory, '/\\');
    }

    /**
     * @throws CatalogNotFoundException
     */
    public function get(string $id): Catalog
    {
        $id = $this->normalizeId($id);
        if (isset($this->loaded[$id])) {
            return $this->loaded[$id];
        }

        $file = $this->getFilename($id);
        if ($file === null) {
            throw new CatalogNotFoundException("El catálogo $id no existe.");
        }

        /** @var array{id: string, name: string, items: array<string, array{description: string, attributes?: array<string, string>}>, attributes?: list<string>, reference?: array{standard: string, url: string|null}} $data */
        $data = require $file;

        return $this->loaded[$id] = new Catalog(
            $data['id'],
            $data['name'],
            $data['items'],
            $data['attributes'] ?? [],
            $data['reference'] ?? null,
        );
    }

    public function has(string $id): bool
    {
        return $this->getFilename($this->normalizeId($id)) !== null;
    }

    /**
     * Descripción de un código, null si el catálogo o el código no existen.
     */
    public function getDescription(string $catalogId, ?string $code): ?string
    {
        return $this->has($catalogId) ? $this->get($catalogId)->getDescription($code) : null;
    }

    /**
     * @return list<string> Ids de los catálogos disponibles
     */
    public function getIds(): array
    {
        return $this->getSource()['catalogs'];
    }

    /**
     * Documento de SUNAT del que se generaron los datos.
     *
     * @return array{document: string, version: string, file: string, sha256: string, catalogs: list<string>}
     */
    public function getSource(): array
    {
        /** @var array{document: string, version: string, file: string, sha256: string, catalogs: list<string>} $source */
        $source = require $this->directory.'/source.php';

        return $source;
    }

    private function getFilename(string $id): ?string
    {
        if (!preg_match('/^(\d{2}(\.\d+)?|[A-Z]-\d{2})$/', $id)) {
            return null;
        }

        $file = $this->directory.'/catalogs/'.$id.'.php';

        return is_file($file) ? $file : null;
    }

    /**
     * "6" => "06" y "d-37" => "D-37"; los ids de dos dígitos y los subcatálogos ("25.1") no cambian.
     */
    private function normalizeId(string $id): string
    {
        $id = strtoupper(trim($id));

        return preg_match('/^\d$/', $id) ? '0'.$id : $id;
    }
}
