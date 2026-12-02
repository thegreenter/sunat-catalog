<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Un catálogo del Anexo 8 de SUNAT.
 *
 * @implements IteratorAggregate<array-key, CatalogItem>
 */
final class Catalog implements IteratorAggregate, Countable
{
    /**
     * @var array<array-key, CatalogItem>|null
     */
    private ?array $items = null;

    /**
     * @param array<string, array{description: string, attributes?: array<string, string>}> $data
     * @param list<string>                                                                    $attributes
     * @param array{standard: string, url: string|null}|null                                  $reference
     */
    public function __construct(
        private string $id,
        private string $name,
        private array $data,
        private array $attributes = [],
        private ?array $reference = null,
    ) {
    }

    /**
     * Número del catálogo, ejm: "06", "51", "25.1".
     */
    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Nombres de las columnas adicionales a código y descripción, ejm: ["codigo_de_tributo"] en el catálogo 07.
     *
     * @return list<string>
     */
    public function getAttributeNames(): array
    {
        return $this->attributes;
    }

    /**
     * Estándar externo al que remite el catálogo (ISO 4217, UN/ECE Rec. 20, ISO 3166-1, INEI, UNSPSC);
     * estos catálogos no tienen códigos en el paquete.
     *
     * @return array{standard: string, url: string|null}|null
     */
    public function getReference(): ?array
    {
        return $this->reference;
    }

    public function isReference(): bool
    {
        return $this->reference !== null;
    }

    public function has(?string $code): bool
    {
        return $code !== null && isset($this->data[$code]);
    }

    public function get(?string $code): ?CatalogItem
    {
        if (!$this->has($code)) {
            return null;
        }

        return $this->getItems()[$code];
    }

    /**
     * Descripción del código, null si no existe en el catálogo.
     */
    public function getDescription(?string $code): ?string
    {
        return $code !== null ? ($this->data[$code]['description'] ?? null) : null;
    }

    /**
     * @return list<string>
     */
    public function getCodes(): array
    {
        return array_map('strval', array_keys($this->data));
    }

    /**
     * Las claves numéricas ("0", "10") son int en los arrays de PHP: usar getCodes() o CatalogItem::getCode()
     * para obtener el código como string.
     *
     * @return array<array-key, CatalogItem>
     */
    public function getItems(): array
    {
        if ($this->items === null) {
            $this->items = [];
            foreach ($this->data as $code => $item) {
                $code = (string)$code;
                $this->items[$code] = new CatalogItem($code, $item['description'], $item['attributes'] ?? []);
            }
        }

        return $this->items;
    }

    /**
     * @return Traversable<array-key, CatalogItem>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->getItems());
    }

    public function count(): int
    {
        return count($this->data);
    }
}
