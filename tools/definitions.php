<?php

declare(strict_types=1);

/*
 * Catálogos del Excel que no se publican como lista de códigos.
 */
return [
    // Solo remiten a un estándar externo: se publican con su referencia y sin códigos.
    'references' => [
        '02', // ISO 4217 (monedas)
        '03', // UN/ECE Recommendation 20 (unidades de medida)
        '04', // ISO 3166-1 (países)
        '13', // Ubigeo del INEI
        '25', // UNSPSC (código de producto SUNAT)
    ],

    // Estructura especial (filas de agrupación, códigos repetidos o sin clave única): pendientes.
    'excluded' => [
        '25.1', // Productos SUNAT sujetos a minería, agrupados por tipo de bien
        '25.2', // Productos SUNAT sujetos a detracción
        '25.3', // Productos SUNAT sujetos a percepción (código repetido)
        '62',   // Bienes normalizados (clave: partida arancelaria)
    ],
];
