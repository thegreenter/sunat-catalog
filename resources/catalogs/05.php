<?php

// Generado por tools/generate.php desde "Reglas de validación 26.08.2026.xlsx" (versión 26.08.2026). No editar a mano.

return [
    'id' => '05',
    'name' => 'Código de tipos de tributos y otros conceptos',
    'attributes' => [
        'codigo_internacional',
        'nombre',
    ],
    'items' => [
        '1000' => [
            'description' => 'IGV Impuesto General a las Ventas',
            'attributes' => [
                'codigo_internacional' => 'VAT',
                'nombre' => 'IGV',
            ],
        ],
        '1016' => [
            'description' => 'Impuesto a la Venta Arroz Pilado',
            'attributes' => [
                'codigo_internacional' => 'VAT',
                'nombre' => 'IVAP',
            ],
        ],
        '2000' => [
            'description' => 'ISC Impuesto Selectivo al Consumo',
            'attributes' => [
                'codigo_internacional' => 'EXC',
                'nombre' => 'ISC',
            ],
        ],
        '3000' => [
            'description' => 'Impuesto a la Renta',
            'attributes' => [
                'codigo_internacional' => 'TOX',
                'nombre' => 'IR',
            ],
        ],
        '7152' => [
            'description' => 'Impuesto a la bolsa plastica',
            'attributes' => [
                'codigo_internacional' => 'OTH',
                'nombre' => 'ICBPER',
            ],
        ],
        '9995' => [
            'description' => 'Exportación',
            'attributes' => [
                'codigo_internacional' => 'FRE',
                'nombre' => 'EXP',
            ],
        ],
        '9996' => [
            'description' => 'Gratuito',
            'attributes' => [
                'codigo_internacional' => 'FRE',
                'nombre' => 'GRA',
            ],
        ],
        '9997' => [
            'description' => 'Exonerado',
            'attributes' => [
                'codigo_internacional' => 'VAT',
                'nombre' => 'EXO',
            ],
        ],
        '9998' => [
            'description' => 'Inafecto',
            'attributes' => [
                'codigo_internacional' => 'FRE',
                'nombre' => 'INA',
            ],
        ],
        '9999' => [
            'description' => 'Otros tributos',
            'attributes' => [
                'codigo_internacional' => 'OTH',
                'nombre' => 'OTROS',
            ],
        ],
    ],
];
