<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

use InvalidArgumentException;

/**
 * El catálogo solicitado no existe en esta versión del paquete.
 */
class CatalogNotFoundException extends InvalidArgumentException
{
}
