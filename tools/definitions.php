<?php

declare(strict_types=1);

/*
 * Por fuente (Excel de SUNAT): documento de origen y catálogos que no se publican como lista de códigos.
 *
 * - references: solo remiten a un estándar externo; se publican con su referencia y sin códigos.
 * - excluded: estructura especial (filas de agrupación, códigos repetidos o sin clave única), pendientes.
 * - headings: títulos de sección entre catálogos (filas con una sola celda) que se omiten.
 */
return [
    'cpe' => [
        'document' => 'Reglas de validación de los comprobantes electrónicos (SUNAT)',
        'references' => [
            '02', // ISO 4217 (monedas)
            '03', // UN/ECE Recommendation 20 (unidades de medida)
            '04', // ISO 3166-1 (países)
            '13', // Ubigeo del INEI
            '25', // UNSPSC (código de producto SUNAT)
        ],
        'excluded' => [
            '25.1', // Productos SUNAT sujetos a minería, agrupados por tipo de bien
            '25.2', // Productos SUNAT sujetos a detracción
            '25.3', // Productos SUNAT sujetos a percepción (código repetido)
            '62',   // Bienes normalizados (clave: partida arancelaria)
        ],
    ],
    'gre' => [
        'document' => 'Validaciones de la guía de remisión electrónica (SUNAT)',
        'references' => [
            '03', // UN/ECE Recommendation 20 (unidades de medida)
            '13', // Ubigeo del INEI
            '25', // UNSPSC (código de producto SUNAT)
        ],
        'excluded' => [
            '62', // Bienes normalizados (clave: partida arancelaria)
        ],
        'headings' => [
            'Otros Listados', // Antes del catálogo D-37
        ],
    ],
];
