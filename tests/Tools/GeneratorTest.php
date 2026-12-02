<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tests\Tools;

use Greenter\SunatCatalog\Catalogs;
use Greenter\SunatCatalog\ReturnCodes;
use Greenter\SunatCatalog\Tools\CatalogExtractor;
use Greenter\SunatCatalog\Tools\ResourceWriter;
use Greenter\SunatCatalog\Tools\XlsxReader;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Excel -> resources/ -> API, con un Excel mínimo con la misma estructura que el de SUNAT.
 */
class GeneratorTest extends TestCase
{
    private const FIXTURE = __DIR__.'/../Fixtures/reglas-minimo.xlsx';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/sunat-catalog-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/{,catalogs/}*.php', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }
        @rmdir($this->directory.'/catalogs');
        @rmdir($this->directory);
    }

    public function testReader(): void
    {
        $reader = new XlsxReader(self::FIXTURE);
        $rows = $reader->getRows(CatalogExtractor::CATALOG_SHEET);

        $this->assertSame(['General', 'Catálogos', 'CódigosRetorno'], $reader->getSheetNames());
        $this->assertSame(['No.', '01'], $rows[3]);
        $this->assertSame(['01', 'Percepción Venta Interna', '2'], $rows[19]);
        $this->assertSame('0.5', $rows[20][2]);
        $this->assertSame('27', $rows[26][1]);
    }

    public function testGenerate(): void
    {
        $extractor = new CatalogExtractor(new XlsxReader(self::FIXTURE), ['02'], ['25.1'], ['Otros Listados']);
        (new ResourceWriter($this->directory))->write($extractor->extractCatalogs(), $extractor->extractReturnCodes(), [
            'document' => 'Prueba',
            'version' => '01.01.2026',
            'file' => 'reglas-minimo.xlsx',
            'sha256' => '',
        ]);

        $catalogs = new Catalogs($this->directory);
        $this->assertSame(['01', '02', '22', '27', 'D-37'], $catalogs->getIds());
        $this->assertSame('SUCAMEC', $catalogs->get('d-37')->get('01')->getAttribute('abreviatura'));
        $this->assertSame('Comprobante de Percepción', $catalogs->getDescription('01', '40'));
        $this->assertSame('Línea con'."\n".'salto y espacio', $catalogs->getDescription('27', '1'));
        $this->assertSame('0.5', $catalogs->get('22')->get('03')->getAttribute('porcentaje'));
        $this->assertSame('http://www.iso.org/iso/home/standards/currency_codes.htm', $catalogs->get('02')->getReference()['url']);
        $this->assertFalse($catalogs->has('25.1'));

        $codes = new ReturnCodes($this->directory);
        $this->assertCount(3, $codes);
        $this->assertSame('El documento ya fue presentado anteriormente.', $codes->getMessage('4000'));
    }

    /**
     * Una fila inesperada (ejm: un título de sección no declarado) detiene la generación.
     */
    public function testUnexpectedRow(): void
    {
        $extractor = new CatalogExtractor(new XlsxReader(self::FIXTURE), ['02'], ['25.1']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Otros Listados');
        $extractor->extractCatalogs();
    }

    public function testInvalidFile(): void
    {
        $this->expectException(RuntimeException::class);

        new XlsxReader(__FILE__);
    }

    public function testMissingSheet(): void
    {
        $this->expectException(RuntimeException::class);

        (new XlsxReader(self::FIXTURE))->getRows('No existe');
    }
}
