# Especificación de `greenter/sunat-catalog`

Versión de la especificación: 1.0 · Datos: Reglas de validación SUNAT **26.08.2026**

## 1. Objetivo

Publicar, como un paquete PHP independiente y sin dependencias, los **catálogos del Anexo 8** y los **códigos de
retorno** (errores y observaciones) que SUNAT publica en el Excel de *Reglas de validación* de los comprobantes
electrónicos, con una API de consulta y un proceso reproducible para actualizarlos cuando SUNAT publica una versión
nueva.

Motivación (estado de Greenter antes de este paquete):

- Los catálogos estaban copiados a mano en varios paquetes y quedaban incompletos. Por ejemplo, `greenter/report`
  solo conocía los tipos de documento de identidad `0`, `1` y `6`, y el carné de extranjería (`4`) o el pasaporte (`7`)
  salían sin etiqueta en la representación impresa.
- Los códigos de retorno (`greenter/xcodes`, 1710 códigos) no se actualizaban desde 2023. El Excel 26.08.2026 tiene
  2077.
- Actualizar un catálogo obligaba a publicar una versión de todo Greenter.

## 2. Alcance

### 2.1 Incluido en 1.0

| Dato | Origen (hoja del Excel) | Contenido |
|---|---|---|
| Catálogos | `Catálogos` | 41 catálogos: 36 con códigos y 5 que solo remiten a un estándar externo |
| Códigos de retorno | `CódigosRetorno` | 2077 códigos con su descripción |
| Metadatos del origen | nombre del archivo | Documento, versión (DD.MM.AAAA), nombre del archivo y SHA-256 |

Catálogos con códigos: 01, 05 a 12, 14 a 24, 26, 27, 51 a 61 y 63 a 65 (ver la lista completa en el
[README](../README.md#catálogos)).

Catálogos de referencia, publicados con su nombre y el estándar al que remiten, **sin códigos**:

| Id | Estándar |
|---|---|
| 02 | ISO 4217 (monedas) |
| 03 | UN/ECE Recommendation 20 (unidades de medida) |
| 04 | ISO 3166-1 (países) |
| 13 | Ubigeo del INEI |
| 25 | UNSPSC (código de producto SUNAT) |

### 2.2 Fuera de 1.0

| Dato | Motivo |
|---|---|
| Catálogos 25.1, 25.2, 25.3 y 62 | Estructura especial: filas de agrupación (25.1), códigos repetidos (25.3) o clave distinta al código (62, partida arancelaria). Requieren un modelo propio. |
| Catálogos de la GRE que no están en este Excel (ejm: motivo de traslado `19` "Traslado a zona primaria") | Provienen del Excel de reglas de la guía de remisión. Se agregarán como una segunda fuente. |
| Vigencia por código (fecha de inicio y fin) | El Excel no la tiene por código; solo la hoja `Control de Cambios`, en texto libre. |
| Estándares externos (ISO 4217, UN/ECE, ISO 3166-1, ubigeo) | No son datos de SUNAT; si se agregan, irán en paquetes o versiones aparte. |
| Etiquetas abreviadas o en mayúsculas ("DNI", "RUC", "FACTURA") | Son decisiones de presentación de quien imprime el comprobante, no datos del catálogo. |
| Relaciones derivadas (ejm: afectación IGV → tributo para el XML) | Se exponen las columnas tal como están en el Excel (atributos); la lógica de negocio queda en quien la usa. |

## 3. Principios

1. **Los datos vienen del Excel de SUNAT, sin edición manual.** `resources/` lo genera `tools/generate.php`;
   corregir un dato es corregir el generador o esperar la versión siguiente de SUNAT.
2. **Textos tal como los publica SUNAT**, incluidos sus errores ("Registro Unico de Contributentes"). Solo se
   normalizan los espacios: se quitan al inicio y al final, y los espacios no separables pasan a espacios normales.
3. **Sin dependencias en producción** (solo PHP 8.1). El generador usa `ext-zip` y `ext-dom`, solo en desarrollo.
4. **API de instancia**, sin estado global: cada `Catalogs` o `ReturnCodes` carga sus datos la primera vez que se
   consultan.
5. **Códigos como `string`.** "01" y "1" son códigos distintos; no se convierten a número.

## 4. API

Namespace `Greenter\SunatCatalog\`.

### 4.1 `Catalogs`

```php
$catalogs = new Catalogs();                 // o new Catalogs('/ruta/a/resources')

$catalogs->get('06');                       // Catalog; CatalogNotFoundException si no existe
$catalogs->get('6');                        // igual: "6" => "06"
$catalogs->has('25.1');                     // false (fuera de 1.0)
$catalogs->getDescription('06', '4');       // 'Carnet de extranjería'; null si el catálogo o el código no existen
$catalogs->getIds();                        // ['01', '02', ..., '65']
$catalogs->getSource();                     // ['document' => ..., 'version' => '26.08.2026', 'file' => ..., 'sha256' => ..., 'catalogs' => [...]]
```

### 4.2 `Catalog`

```php
$catalog = $catalogs->get('07');

$catalog->getId();                          // '07'
$catalog->getName();                        // 'Código de tipo de afectación del IGV'
$catalog->has('10');                        // true
$catalog->getDescription('10');             // 'Gravado - Operación Onerosa'
$catalog->get('10');                        // CatalogItem o null
$catalog->getCodes();                       // ['10', '11', ...] (siempre string)
$catalog->getAttributeNames();              // ['codigo_de_tributo']
$catalog->isReference();                    // false; true en 02, 03, 04, 13 y 25
$catalog->getReference();                   // ['standard' => 'ISO 4217 ...', 'url' => '...'] o null
count($catalog);                            // 19
foreach ($catalog as $item) { /* CatalogItem */ }
```

`Catalog::getItems()` y la iteración usan el código como clave. Las claves numéricas ("0", "10") son `int` en los
arrays de PHP: para el código como `string` usar `getCodes()` o `CatalogItem::getCode()`.

### 4.3 `CatalogItem`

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

Los valores numéricos (ejm: `porcentaje`) se publican como `string` en notación de PHP ("2", "0.5").

### 4.4 `ReturnCodes` y `ReturnCodeType`

```php
$codes = new ReturnCodes();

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

El tipo se deduce del rango. Se verificó contra las hojas de reglas del Excel 26.08.2026: los 689 códigos que aparecen
como ERROR u OBSERVACION respetan los rangos, sin excepciones. Un código que no es numérico de 1 a 4 dígitos devuelve
`null` en `getMessage()` y `getType()`. En `getMessages()`, igual que en `Catalog::getItems()`, los códigos sin cero a
la izquierda ("2017") son claves `int` del array.

## 5. Formato de los datos

`resources/` contiene archivos PHP que devuelven arrays (`return [...]`), para que OPcache los cachee y no haya que
interpretar XML o JSON en cada petición. Cada catálogo es un archivo, y solo se carga si se usa.

```
resources/
├── source.php            # metadatos del Excel de origen y lista de catálogos
├── return-codes.php      # '0100' => 'El sistema no puede responder su solicitud...'
└── catalogs/
    ├── 01.php
    ├── 02.php            # catálogo de referencia
    └── ...
```

Catálogo con códigos (`resources/catalogs/07.php`):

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

Catálogo de referencia (`resources/catalogs/02.php`):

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
php tools/generate.php "Reglas de validación 26.08.2026.xlsx"     # o --version=26.08.2026
```

1. `XlsxReader` lee el Excel con `ZipArchive` y DOM, sin librerías externas: solo los valores de las celdas.
2. `CatalogExtractor` separa los bloques de la hoja `Catálogos`. Cada bloque empieza con una fila `No. | <id>`, sigue
   la fila con el nombre del catálogo, luego la del encabezado y después los datos hasta el bloque siguiente.
   - `tools/definitions.php` indica qué catálogos son de referencia y cuáles se excluyen.
   - **Falla** si un catálogo se repite, si una fila no tiene código o descripción, o si un código se repite dentro de
     un catálogo. Así un cambio de formato del Excel no publica datos incompletos.
3. Los códigos de retorno salen de la hoja `CódigosRetorno`. Se omiten los encabezados, los códigos se completan a 4
   dígitos y el generador falla si un código se repite con otra descripción.
4. `ResourceWriter` reescribe `resources/` completo. Cada archivo indica el Excel y la versión de origen.

El Excel no se guarda en el repositorio: el SHA-256 en `resources/source.php` identifica el archivo usado.

## 7. Versionado y publicación

- SemVer, independiente de Greenter.
- **Datos nuevos de SUNAT** (versión nueva del Excel con códigos agregados o textos corregidos): versión *minor*.
- **Códigos eliminados por SUNAT o cambios en la API**: versión *major* si rompen el uso documentado; los datos
  siguen exactamente al Excel.
- El CHANGELOG de cada versión indica la versión del Excel de origen (ver `Catalogs::getSource()`).

Proceso para una versión nueva de SUNAT:

1. Descargar el Excel de Reglas de validación desde cpe.sunat.gob.pe.
2. `php tools/generate.php RUTA.xlsx` y revisar el diff de `resources/`.
3. Si el generador falla por un cambio de formato, ajustar `tools/` o `tools/definitions.php` y agregar el caso a la
   prueba con el Excel mínimo (`tests/Fixtures/reglas-minimo.xlsx`).
4. Pull request y nueva versión *minor*.

## 8. Uso en Greenter

| Paquete | Uso | Estado |
|---|---|---|
| `greenter/report` | El filtro Twig `catalog` toma las descripciones de `Catalogs`, con etiquetas propias de la representación impresa ("FACTURA", "DNI") solo para los códigos que ya tenían | Greenter 6.0 |
| `greenter/xcodes` | Se elimina en Greenter 6.0. `ReturnCodes` lo reemplaza: quien usaba `XmlErrorCodeProvider` puede implementar `ErrorCodeProviderInterface` con `ReturnCodes` (ver UPGRADE-6.0.md de Greenter) | Greenter 6.0 |
| `greenter/ws` | Adaptador `ErrorCodeProviderInterface` sobre `ReturnCodes`, con prioridad al mensaje que envía SUNAT | Propuesto |
| `greenter/validator` | Restricción `Catalog('06')` que valide que el código existe | Propuesto |
| `greenter/xml` | `TributoFunction` (afectación IGV → tributo) desde los catálogos 05 y 07 | Propuesto |

## 9. Calidad

- PHPUnit sobre la API y sobre todos los catálogos publicados: cada catálogo carga, su id coincide con el archivo y
  tiene códigos y descripciones no vacíos, y cada código de retorno tiene 4 dígitos y descripción.
- El generador se prueba con `tests/Fixtures/reglas-minimo.xlsx`, un Excel con la misma estructura que el de SUNAT.
- CI con PHP 8.1, 8.3 y 8.4.
