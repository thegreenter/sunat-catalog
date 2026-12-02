<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog;

/**
 * Excel de SUNAT del que provienen los catálogos y los códigos de retorno.
 *
 * Un mismo catálogo puede tener contenido distinto en cada fuente (ejm: el catálogo 20 de la GRE incluye el motivo
 * "19"): cada comprobante se valida con el catálogo de su fuente.
 */
enum Source: string
{
    /**
     * Reglas de validación de los comprobantes electrónicos: factura, boleta, notas, retención, percepción, resúmenes.
     */
    case Cpe = 'cpe';

    /**
     * Validaciones de la guía de remisión electrónica (remitente y transportista).
     */
    case Gre = 'gre';

    /**
     * Directorio de los datos de esta fuente en el paquete.
     */
    public function getDirectory(): string
    {
        return dirname(__DIR__).'/resources/'.$this->value;
    }
}
