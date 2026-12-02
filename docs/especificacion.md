# Especificación de `greenter/sunat-catalog`

Versión de la especificación: 1.0 · Datos: Reglas de validación CPE **26.08.2026** y Validaciones GRE **06.11.2026**

## 1. Objetivo

Publicar, como un paquete PHP independiente y sin dependencias, los **catálogos del Anexo 8** y los **códigos de
retorno** (errores y observaciones) que SUNAT publica en los Excel de validaciones de los comprobantes electrónicos y
de la guía de remisión electrónica. El paquete ofrece una API de consulta y un proceso reproducible para actualizarlos
cuando SUNAT publica una versión nueva.

Motivación (estado de Greenter antes de este paquete):

- Los catálogos estaban copiados a mano en varios paquetes y quedaban incompletos o desactualizados:
  - `greenter/report` solo conocía los tipos de documento de identidad `0`, `1` y `6`, así que el carné de extranjería
    (`4`) o el pasaporte (`7`) salían sin etiqueta en la representación impresa.
  - El mismo paquete imprimía el motivo de traslado `19` de la GRE como "Traslado a zona primaria". SUNAT lo publica
    como "Traslado de mercancía extranjera" desde el 14-11-2024.
- Los códigos de retorno (`greenter/xcodes`, 1710 códigos) no se actualizaban desde 2023.
- Actualizar un catálogo obligaba a publicar una versión de todo Greenter.

## 2. Alcance

### 2.1 Fuentes

SUNAT publica un Excel de validaciones por tipo de documento, y cada uno trae los catálogos y códigos de retorno que
aplican a esos documentos. **Un mismo catálogo puede tener contenido distinto en cada Excel**, y cada documento se
valida con el de su Excel, así que el paquete publica cada fuente por separado (`Source`).

| `Source` | Excel de SUNAT | Versión | Catálogos | Códigos de retorno |
|---|---|---|---|---|
| `Cpe` (por defecto) | Reglas de validación de los comprobantes electrónicos (factura, boleta, notas, retención, percepción, resúmenes) | 26.08.2026 | 41: 36 con códigos y 5 de referencia | 2077 |
| `Gre` | Validaciones de la guía de remisión electrónica (remitente y transportista) | 06.11.2026 | 14: 11 con códigos y 3 de referencia | 2040 |

Diferencias entre fuentes en esta versión:

| Catálogo | CPE | GRE |
|---|---|---|
| 01 | 41 códigos; `56` "Comprobante de pago SEAE / DAE-SEAE" | Sin el `25`; `56` "Comprobante de pago SEAE" |
| 06 | 13 códigos | Sin la `H` |
| 20 | 13 motivos | Agrega `19` "Traslado de mercancía extranjera" |
| 55 | 115 conceptos | Agrega `7024` al `7028` |
| 61 | 26 documentos | Agrega `91` al `95` |
| 65 | 97 unidades | 277 unidades; 7 de las comunes incluyen el código en la descripción ("DOCENA (12U)") |
| D-37 | — | Entidades que emiten autorizaciones especiales para el traslado (con `abreviatura`) |
| Códigos de retorno | 2077 | 2040: 59 solo de la GRE y 16 con otro texto |

### 2.2 Incluido en 1.0

| Dato | Origen (hoja del Excel) | Contenido |
|---|---|---|
| Catálogos | `Catálogos` | Lista de códigos con su descripción y las columnas adicionales como atributos |
| Catálogos de referencia | `Catálogos` | Nombre y estándar al que remiten, **sin códigos** |
| Códigos de retorno | `CódigosRetorno` | Código de 4 dígitos y descripción |
| Metadatos | nombre del archivo | Fuente, documento, versión (DD.MM.AAAA), nombre del archivo y SHA-256 |

Catálogos de referencia:

| Id | Estándar | Fuentes |
|---|---|---|
| 02 | ISO 4217 (monedas) | CPE |
| 03 | UN/ECE Recommendation 20 (unidades de medida) | CPE, GRE |
| 04 | ISO 3166-1 (países) | CPE |
| 13 | Ubigeo del INEI | CPE, GRE |
| 25 | UNSPSC (código de producto SUNAT) | CPE, GRE |

La lista completa de catálogos por fuente está en el [README](../README.md#catálogos).

### 2.3 Fuera de 1.0

| Dato | Motivo |
|---|---|
| Catálogos 25.1, 25.2, 25.3 (CPE) y 62 (CPE y GRE) | Estructura especial: filas de agrupación (25.1), códigos repetidos (25.3) o clave distinta al código (62, partida arancelaria). Requieren un modelo propio. |
| Una vista combinada de las fuentes | Mezclarlas ocultaría qué códigos acepta cada documento. Quien necesite una descripción sin importar la fuente consulta una y luego la otra (como `greenter/report`). |
| Vigencia por código (fecha de inicio y fin) | Los Excel no la tienen por código; solo la hoja `Control de Cambios`, en texto libre. |
| Estándares externos (ISO 4217, UN/ECE, ISO 3166-1, ubigeo) | No son datos de SUNAT; si se agregan, irán en paquetes o versiones aparte. |
| Etiquetas abreviadas o en mayúsculas ("DNI", "RUC", "FACTURA") | Son decisiones de presentación de quien imprime el comprobante, no datos del catálogo. |
| Relaciones derivadas (ejm: afectación IGV → tributo para el XML) | Se exponen las columnas tal como están en el Excel (atributos); la lógica de negocio queda en quien la usa. |

## 3. Principios

1. **Los datos vienen de los Excel de SUNAT, sin edición manual.** `resources/` lo genera `tools/generate.php`;
   corregir un dato es corregir el generador o esperar la versión siguiente de SUNAT.
2. **Una fuente por Excel**, sin mezclar contenidos.
3. **Textos tal como los publica SUNAT**, incluidos sus errores ("Registro Unico de Contributentes"). Solo se
   normalizan los espacios: se quitan al inicio y al final, y los espacios no separables pasan a espacios normales.
4. **Sin dependencias en producción** (solo PHP 8.1). El generador usa `ext-zip` y `ext-dom`, solo en desarrollo.
5. **API de instancia**, sin estado global: cada `Catalogs` o `ReturnCodes` carga sus datos la primera vez que se
   consultan.
6. **Códigos como `string`.** "01" y "1" son códigos distintos; no se convierten a número.

## 4. API

Namespace `Greenter\SunatCatalog\`.

### 4.1 `Source`

```php
Source::Cpe;                                // comprobantes electrónicos (por defecto)
Source::Gre;                                // guía de remisión electrónica
Source::Gre->getDirectory();                // directorio de sus datos en el paquete
```

### 4.2 `Catalogs`

```php
$catalogs = new Catalogs();                 // Source::Cpe
$gre = new Catalogs(Source::Gre);
$custom = new Catalogs('/ruta/a/datos');    // directorio con el mismo formato que resources/{fuente}/

$catalogs->get('06');                       // Catalog; CatalogNotFoundException si no existe en la fuente
$catalogs->get('6');                        // igual: "6" => "06"
$gre->get('d-37');                          // igual que 'D-37'
$catalogs->has('D-37');                     // false: D-37 solo está en la GRE
$catalogs->getDescription('06', '4');       // 'Carnet de extranjería'; null si el catálogo o el código no existen
$gre->getDescription('20', '19');           // 'Traslado de mercancía extranjera'
$catalogs->getIds();                        // ['01', '02', ..., '65']
$catalogs->getSource();                     // ['source' => 'cpe', 'document' => ..., 'version' => '26.08.2026', 'file' => ..., 'sha256' => ..., 'catalogs' => [...]]
```

Los ids son de dos dígitos (`06`), subcatálogos (`25.1`) o de la forma letra-guion-número (`D-37`).

### 4.3 `Catalog`

```php
$catalog = $catalogs->get('07');

$catalog->getId();                          // '07'
$catalog->getName();                        // 'Código de tipo de afectación del IGV'
$catalog->has('10');                        // true
$catalog->getDescription('10');             // 'Gravado - Operación Onerosa'
$catalog->get('10');                        // CatalogItem o null
$catalog->getCodes();                       // ['10', '11', ...] (siempre string)
$catalog->getAttributeNames();              // ['codigo_de_tributo']
$catalog->isReference();                    // false; true en los catálogos de referencia
$catalog->getReference();                   // ['standard' => 'ISO 4217 ...', 'url' => '...'] o null
count($catalog);                            // 19
foreach ($catalog as $item) { /* CatalogItem */ }
```

`Catalog::getItems()` y la iteración usan el código como clave. Las claves numéricas ("0", "10") son `int` en los
arrays de PHP: para el código como `string` usar `getCodes()` o `CatalogItem::getCode()`.

### 4.4 `CatalogItem`

```php
$item = $catalogs->get('05')->get('1000');

$item->getCode();                           // '1000'
$item->getDescription();                    // 'IGV Impuesto General a las Ventas'
$item->getAttributes();                     // ['codigo_internacional' => 'VAT', 'nombre' => 'IGV']
$item->getAttribute('nombre');              // 'IGV'; null si no existe
```

Los **atributos** son las columnas del catálogo distintas a código y descripción. Su nombre es el encabezado de la
columna en `snake_case` sin tildes:

| Catálogo | Atributos |
|---|---|
| 05 | `codigo_internacional`, `nombre` |
| 07 | `codigo_de_tributo` |
| 22 | `porcentaje` |
| 24 | `servicio_aplicable` (la descripción es la columna "Código" de la tarifa) |
| 51 | `tipo_de_comprobante_asociado` |
| 53 | `nivel` |
| 61 | `gre_aplicable` |
| 63, 64 | `ubigeo` |
| D-37 | `abreviatura` |

Los valores numéricos (ejm: `porcentaje`) se publican como `string` en notación de PHP ("2", "0.5").

### 4.5 `ReturnCodes` y `ReturnCodeType`

```php
$codes = new ReturnCodes();                 // Source::Cpe; new ReturnCodes(Source::Gre) para la GRE

$codes->getMessage('0102');                 // 'Usuario o contrasena incorrectos'
$codes->getMessage('102');                  // igual: se completan los ceros a la izquierda
$codes->has('2017');                        // true
$codes->getType('2017');                    // ReturnCodeType::Error
$codes->getMessages();                      // ['0100' => '...', ...]
count($codes);                              // 2077
```

| `ReturnCodeType` | Rango | Efecto en SUNAT |
|---|---|---|
| `Exception` | 0100 – 1999 | Excepción: el comprobante no se procesa |
| `Error` | 2000 – 3999 | Rechazo |
| `Observation` | 4000 en adelante | Se acepta con observaciones |

El tipo se deduce del rango. Se verificó contra las hojas de reglas de ambos Excel: los 689 códigos de la CPE y los 263
de la GRE que aparecen como ERROR u OBSERVACION respetan los rangos, sin excepciones. Un código que no es numérico de
1 a 4 dígitos devuelve `null` en `getMessage()` y `getType()`. En `getMessages()`, igual que en
`Catalog::getItems()`, los códigos sin cero a la izquierda ("2017") son claves `int` del array.

## 5. Formato de los datos

`resources/` contiene archivos PHP que devuelven arrays (`return [...]`), para que OPcache los cachee y no haya que
interpretar XML o JSON en cada petición. Cada catálogo es un archivo, y solo se carga si se usa.

```
resources/
├── cpe/
│   ├── source.php        # metadatos del Excel de origen y lista de catálogos
│   ├── return-codes.php  # '0100' => 'El sistema no puede responder su solicitud...'
│   └── catalogs/
│       ├── 01.php
│       ├── 02.php        # catálogo de referencia
│       └── ...
└── gre/
    ├── source.php
    ├── return-codes.php
    └── catalogs/
        ├── 01.php
        ├── ...
        └── D-37.php
```

Catálogo con códigos (`resources/cpe/catalogs/07.php`):

```php
return [
    'id' => '07',
    'name' => 'Código de tipo de afectación del IGV',
    'attributes' => ['codigo_de_tributo'],
    'items' => [
        '10' => [
            'description' => 'Gravado - Operación Onerosa',
            'attributes' => ['codigo_de_tributo' => '1000'],
        ],
        // ...
    ],
];
```

Catálogo de referencia (`resources/cpe/catalogs/02.php`):

```php
return [
    'id' => '02',
    'name' => 'Código de tipo de monedas',
    'reference' => [
        'standard' => 'ISO 4217 Alpha Version 2001',
        'url' => 'http://www.iso.org/iso/home/standards/currency_codes.htm',
    ],
    'items' => [],
];
```

El formato de `resources/` es interno: puede cambiar en versiones *minor*. La interfaz pública es la API de la
sección 4.

## 6. Generación

```bash
composer install
php tools/generate.php --source=cpe "Reglas de validación 26.08.2026.xlsx"
php tools/generate.php --source=gre "ValidacionesGREv20261106_publicacion_v1.0.xlsx"
```

La versión se toma del nombre del archivo (`DD.MM.AAAA` o `vAAAAMMDD`) o de `--version=DD.MM.AAAA`.

1. `XlsxReader` lee el Excel con `ZipArchive` y DOM, sin librerías externas: solo los valores de las celdas.
2. `CatalogExtractor` separa los bloques de la hoja `Catálogos`. Cada bloque empieza con una fila `No. | <id>`, sigue
   la fila con el nombre del catálogo, luego la del encabezado y después los datos hasta el bloque siguiente.
   - `tools/definitions.php` indica, por fuente:
     - el nombre del documento;
     - los catálogos de referencia y los excluidos;
     - los títulos de sección entre catálogos que se omiten (ejm: "Otros Listados" antes del D-37 en la GRE).
   - **Falla** si un catálogo se repite, si una fila no tiene código o descripción (incluido un título de sección no
     declarado) o si un código se repite dentro de un catálogo. Así un cambio de formato del Excel no publica datos
     incompletos.
3. Los códigos de retorno salen de la hoja `CódigosRetorno`. Se omiten los encabezados, los códigos se completan a 4
   dígitos y el generador falla si un código se repite con otra descripción.
4. `ResourceWriter` reescribe `resources/{fuente}/` completo. Cada archivo indica el Excel y la versión de origen.

Los Excel no se guardan en el repositorio: el SHA-256 en `resources/{fuente}/source.php` identifica el archivo usado.

## 7. Versionado y publicación

- SemVer, independiente de Greenter.
- **Datos nuevos de SUNAT** (versión nueva de un Excel con códigos agregados o textos corregidos): versión *minor*.
- **Fuentes nuevas** (otro Excel de SUNAT): versión *minor*, con un nuevo caso en `Source`.
- **Códigos eliminados por SUNAT o cambios en la API**: versión *major* si rompen el uso documentado; los datos
  siguen exactamente al Excel.
- El CHANGELOG de cada versión indica la versión de cada Excel de origen (ver `Catalogs::getSource()`).

Proceso para una versión nueva de SUNAT:

1. Descargar el Excel de validaciones desde cpe.sunat.gob.pe.
2. `php tools/generate.php --source=... RUTA.xlsx` y revisar el diff de `resources/{fuente}/`.
3. Si el generador falla por un cambio de formato, ajustar `tools/` o `tools/definitions.php` y agregar el caso a la
   prueba con el Excel mínimo (`tests/Fixtures/reglas-minimo.xlsx`).
4. Pull request y nueva versión *minor*.

## 8. Uso en Greenter

| Paquete | Uso | Estado |
|---|---|---|
| `greenter/report` | El filtro Twig `catalog` busca la descripción en la fuente CPE y, si no está, en la GRE. Mantiene etiquetas propias de la representación impresa ("FACTURA", "DNI") solo para los códigos que ya tenía. | Greenter 6.0 |
| `greenter/xcodes` | Se elimina en Greenter 6.0. `ReturnCodes` lo reemplaza: quien usaba `XmlErrorCodeProvider` puede implementar `ErrorCodeProviderInterface` con `ReturnCodes` (ver UPGRADE-6.0.md de Greenter). | Greenter 6.0 |
| `greenter/ws` | Adaptador `ErrorCodeProviderInterface` sobre `ReturnCodes` (CPE para SOAP, GRE para el API de guías), con prioridad al mensaje que envía SUNAT | Propuesto |
| `greenter/validator` | Restricción `Catalog('06')` que valide que el código existe en la fuente del documento | Propuesto |
| `greenter/xml` | `TributoFunction` (afectación IGV → tributo) desde los catálogos 05 y 07 | Propuesto |

## 9. Calidad

- PHPUnit sobre la API y sobre todos los catálogos de ambas fuentes. Cada catálogo carga, su id coincide con el
  archivo y tiene códigos y descripciones no vacíos; cada código de retorno tiene 4 dígitos y descripción.
- El generador se prueba con `tests/Fixtures/reglas-minimo.xlsx`, un Excel con la misma estructura que los de SUNAT,
  que incluye un título de sección y un catálogo `D-xx`.
- La salida del generador se contrastó con una extracción independiente (openpyxl) de ambos Excel: sin diferencias en
  catálogos ni en códigos de retorno.
- CI con PHP 8.1, 8.3 y 8.4.
