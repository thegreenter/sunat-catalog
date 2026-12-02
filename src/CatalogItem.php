<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

/**
 * Código de un catálogo, con su descripción y las columnas adicionales del catálogo (atributos).
 */
final class CatalogItem
{
    /**
     * @param array<string, string> $attributes
     */
    public function __construct(
        private string $code,
        private string $description,
        private array $attributes = [],
    ) {
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @return array<string, string> Nombre del atributo (snake_case) => valor
     */
    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getAttribute(string $name): ?string
    {
        return $this->attributes[$name] ?? null;
    }
}
