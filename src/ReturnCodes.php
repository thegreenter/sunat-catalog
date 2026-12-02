<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

use Countable;

/**
 * Códigos de retorno de SUNAT (errores y observaciones de la validación de comprobantes).
 */
final class ReturnCodes implements Countable
{
    private string $file;

    /**
     * @var array<array-key, string>|null
     */
    private ?array $messages = null;

    /**
     * @param string|null $resourcesDir Directorio con los datos (por defecto, resources/ del paquete)
     */
    public function __construct(?string $resourcesDir = null)
    {
        $this->file = rtrim($resourcesDir ?? dirname(__DIR__).'/resources', '/\\').'/return-codes.php';
    }

    public function has(?string $code): bool
    {
        $code = $this->normalize($code);

        return $code !== null && isset($this->getMessages()[$code]);
    }

    /**
     * Descripción del código, null si no existe. Acepta el código sin ceros a la izquierda ("100" => "0100").
     */
    public function getMessage(?string $code): ?string
    {
        $code = $this->normalize($code);

        return $code !== null ? ($this->getMessages()[$code] ?? null) : null;
    }

    /**
     * Tipo del código por su rango, null si no es un código numérico.
     */
    public function getType(?string $code): ?ReturnCodeType
    {
        $code = $this->normalize($code);

        return $code !== null ? ReturnCodeType::fromCode((int)$code) : null;
    }

    /**
     * Código => descripción. Los códigos sin cero a la izquierda ("2017") son claves int en los arrays de PHP.
     *
     * @return array<array-key, string>
     */
    public function getMessages(): array
    {
        if ($this->messages === null) {
            /** @var array<array-key, string> $messages */
            $messages = require $this->file;
            $this->messages = $messages;
        }

        return $this->messages;
    }

    public function count(): int
    {
        return count($this->getMessages());
    }

    private function normalize(?string $code): ?string
    {
        $code = trim((string)$code);
        if (!preg_match('/^\d{1,4}$/', $code)) {
            return null;
        }

        return str_pad($code, 4, '0', STR_PAD_LEFT);
    }
}
