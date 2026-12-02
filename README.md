# SUNAT Catalog - Greenter

Catálogos de SUNAT (Anexo 8) y códigos de retorno (errores y observaciones) de los comprobantes electrónicos y de la
guía de remisión electrónica de Perú, generados desde los Excel de validaciones que publica SUNAT. Sin dependencias,
PHP 8.1+.

| Fuente | Excel de SUNAT | Catálogos | Códigos de retorno |
|---|---|---|---|
| `Source::Cpe` (por defecto) | Reglas de validación de los comprobantes electrónicos **26.08.2026** | 41 | 2077 |
| `Source::Gre` | Validaciones de la guía de remisión electrónica **06.11.2026** | 14 | 2040 |

Un mismo catálogo puede tener contenido distinto en cada fuente: cada documento se valida con el de su Excel.

## Instalación

```bash
composer require greenter/sunat-catalog
```

## Uso

```php
use Greenter\SunatCatalog\Catalogs;
use Greenter\SunatCatalog\ReturnCodes;
use Greenter\SunatCatalog\Source;

$catalogs = new Catalogs();                         // Source::Cpe

$catalogs->getDescription('06', '4');              // 'Carnet de extranjería'
$catalogs->get('07')->get('10')->getAttribute('codigo_de_tributo'); // '1000'
$catalogs->get('01')->has('99');                   // false

foreach ($catalogs->get('59') as $item) {
    echo $item->getCode(), ' - ', $item->getDescription(), PHP_EOL;
}

$gre = new Catalogs(Source::Gre);
$gre->getDescription('20', '19');                   // 'Traslado de mercancía extranjera'
$gre->get('D-37')->get('06')->getAttribute('abreviatura'); // 'MTC'

$codes = new ReturnCodes();                         // new ReturnCodes(Source::Gre) para la GRE
$codes->getMessage('2335');                        // 'El documento electrónico ingresado ha sido alterado'
$codes->getType('2335');                           // ReturnCodeType::Error
```

Detalle de la API, el formato de los datos y el proceso de actualización en la
[especificación](docs/especificacion.md).

## Catálogos

### Comprobantes electrónicos (`Source::Cpe`)

| Id | Nombre | Contenido |
|---|---|---|
| 01 | Código de tipo de documento | 41 códigos |
| 02 | Código de tipo de monedas | Referencia: ISO 4217 Alpha Version 2001 |
| 03 | Código de tipo de unidad de medida comercial | Referencia: UN/ECE Recommendation 20 Revision 13 |
| 04 | Código de país | Referencia: ISO 3166-1 |
| 05 | Código de tipos de tributos y otros conceptos | 10 códigos · `codigo_internacional`, `nombre` |
| 06 | Código de tipo de documento de identidad | 13 códigos |
| 07 | Código de tipo de afectación del IGV | 19 códigos · `codigo_de_tributo` |
| 08 | Código de tipos de sistema de cálculo del ISC | 3 códigos |
| 09 | Códigos de tipo de nota de crédito electrónica | 13 códigos |
| 10 | Códigos de tipo de nota de débito electrónica | 6 códigos |
| 11 | Códigos de tipo de valor de venta (Resumen diario de boletas y notas) | 9 códigos |
| 12 | Código de documentos relacionados tributarios | 11 códigos |
| 13 | Código de ubicación geográfica (UBIGEO) | Referencia: Catálogo de ubigeos del INEI |
| 14 | Código de otros conceptos tributarios | 12 códigos |
| 15 | Códigos de elementos adicionales en la factura y boleta electrónica | 45 códigos |
| 16 | Código de tipo de precio de venta unitario | 3 códigos |
| 17 | Código de tipo de operación | 20 códigos |
| 18 | Código de modalidad de transporte | 2 códigos |
| 19 | Código de estado del ítem (resumen diario) | 3 códigos |
| 20 | Código de motivo de traslado | 13 códigos |
| 21 | Código de documentos relacionados (sólo guía de remisión electrónica) | 6 códigos |
| 22 | Código de regimen de percepciones | 3 códigos · `porcentaje` |
| 23 | Código de regimen de retenciones | 2 códigos |
| 24 | Código de tarifa de servicios públicos | 49 códigos · `servicio_aplicable` |
| 25 | Código de producto SUNAT | Referencia: United Nations Standard Products and Services Code - Código de productos y servicios estándar de las Naciones Unidas - UNSPSC v14_0801 |
| 26 | Tipo de préstamo (créditos hipotecarios) | 3 códigos |
| 27 | Indicador de primera vivienda | 4 códigos |
| 51 | Código de tipo de operación | 31 códigos · `tipo_de_comprobante_asociado` |
| 52 | Códigos de leyendas | 15 códigos |
| 53 | Códigos de cargos, descuentos y otras deducciones | 22 códigos · `nivel` |
| 54 | Códigos de bienes y servicios sujetos a detracciones | 44 códigos |
| 55 | Código de identificación del concepto tributario | 115 códigos |
| 56 | Código de tipo de servicio público | 7 códigos |
| 57 | Código de tipo de servicio públicos - telecomunicaciones | 4 códigos |
| 58 | Código de tipo de medidor (recibo de luz) | 2 códigos |
| 59 | Medios de Pago | 22 códigos |
| 60 | Código de tipo de dirección | 5 códigos |
| 61 | Documentos relacionados al transporte de mercancías | 26 códigos · `gre_aplicable` |
| 63 | Puertos del Perú | 21 códigos · `ubigeo` |
| 64 | Aeropuertos del Perú | 31 códigos · `ubigeo` |
| 65 | Código de unidades de medida (para uso solo para la GRE en DAM o DS) | 97 códigos |

Los catálogos 25.1, 25.2, 25.3 y 62 aún no se publican (estructura especial, ver la
[especificación](docs/especificacion.md#23-fuera-de-10)).

### Guía de remisión electrónica (`Source::Gre`)

| Id | Nombre | Contenido |
|---|---|---|
| 01 | Código de tipo de documento | 40 códigos |
| 03 | Código de tipo de unidad de medida comercial | Referencia: UN/ECE Recommendation 20 Revision 13 |
| 06 | Código de tipo de documento de identidad | 12 códigos |
| 13 | Código de ubicación geográfica (UBIGEO) | Referencia: Catálogo de ubigeos del INEI |
| 18 | Código de modalidad de transporte | 2 códigos |
| 20 | Código de motivo de traslado | 14 códigos |
| 25 | Código de producto SUNAT | Referencia: Sistema de Codificación Común de las Naciones Unidas - UNSPSC v14_0801 (nivel 3) |
| 52 | Códigos de leyendas | 15 códigos |
| 55 | Código de identificación del concepto tributario | 120 códigos |
| 61 | Documentos relacionados aplicables a las GRE (versión 2.0) | 31 códigos · `gre_aplicable` |
| 63 | Puertos del Perú | 21 códigos · `ubigeo` |
| 64 | Aeropuertos del Perú | 31 códigos · `ubigeo` |
| 65 | Código de unidades de medida (para uso solo para la GRE en DAM o DS) | 276 códigos |
| D-37 | Entidades que emiten autorizaciones especiales para el traslado | 13 códigos · `abreviatura` |

El catálogo 62 aún no se publica.

## Actualizar los datos

```bash
composer install
php tools/generate.php --source=cpe "Reglas de validación DD.MM.AAAA.xlsx"
php tools/generate.php --source=gre "ValidacionesGREvAAAAMMDD_publicacion_v1.0.xlsx"
```

## Recursos
- [Documentación](https://greenter.dev/)
- [Reportar un error](https://github.com/thegreenter/sunat-catalog/issues)
