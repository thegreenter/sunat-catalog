<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tests;

use Greenter\SunatCatalog\CatalogItem;
use Greenter\SunatCatalog\CatalogNotFoundException;
use Greenter\SunatCatalog\Catalogs;
use Greenter\SunatCatalog\Source;
use PHPUnit\Framework\TestCase;

class CatalogsTest extends TestCase
{
    private Catalogs $catalogs;

    protected function setUp(): void
    {
        $this->catalogs = new Catalogs();
    }

    public function testDescription(): void
    {
        $catalog = $this->catalogs->get('06');

        $this->assertSame('06', $catalog->getId());
        $this->assertSame('Código de tipo de documento de identidad', $catalog->getName());
        $this->assertSame('Carnet de extranjería', $catalog->getDescription('4'));
        $this->assertSame('Pasaporte', $this->catalogs->getDescription('06', '7'));
        $this->assertNull($catalog->getDescription('X'));
        $this->assertNull($catalog->getDescription(null));
    }

    public function testNormalizeId(): void
    {
        $this->assertSame($this->catalogs->get('06'), $this->catalogs->get('6'));
        $this->assertTrue($this->catalogs->has('6'));
    }

    public function testNumericCodesAreStrings(): void
    {
        $catalog = $this->catalogs->get('06');

        $this->assertTrue($catalog->has('0'));
        $this->assertSame('0', $catalog->get('0')->getCode());
        $this->assertContainsOnly('string', $catalog->getCodes());
        foreach ($catalog as $item) {
            $this->assertIsString($item->getCode());
        }
    }

    public function testAttributes(): void
    {
        $catalog = $this->catalogs->get('05');
        $igv = $catalog->get('1000');

        $this->assertSame(['codigo_internacional', 'nombre'], $catalog->getAttributeNames());
        $this->assertInstanceOf(CatalogItem::class, $igv);
        $this->assertSame('VAT', $igv->getAttribute('codigo_internacional'));
        $this->assertSame('IGV', $igv->getAttribute('nombre'));
        $this->assertNull($igv->getAttribute('no_existe'));
        $this->assertSame(['codigo_internacional' => 'VAT', 'nombre' => 'IGV'], $igv->getAttributes());
        $this->assertNull($catalog->get('0000'));
        $this->assertSame('1000', $this->catalogs->get('07')->get('10')->getAttribute('codigo_de_tributo'));
    }

    public function testReferenceCatalog(): void
    {
        $catalog = $this->catalogs->get('02');

        $this->assertTrue($catalog->isReference());
        $this->assertStringStartsWith('ISO 4217', $catalog->getReference()['standard']);
        $this->assertCount(0, $catalog);
        $this->assertFalse($catalog->has('PEN'));
        $this->assertFalse($this->catalogs->get('01')->isReference());
    }

    public function testIterate(): void
    {
        $catalog = $this->catalogs->get('18');
        $items = iterator_to_array($catalog);

        $this->assertCount(2, $catalog);
        $this->assertSame(['01', '02'], array_keys($items));
        $this->assertSame('Transporte privado', $items['02']->getDescription());
    }

    /**
     * @dataProvider invalidIdProvider
     */
    public function testNotFound(string $id): void
    {
        $this->assertFalse($this->catalogs->has($id));
        $this->assertNull($this->catalogs->getDescription($id, '01'));

        $this->expectException(CatalogNotFoundException::class);
        $this->catalogs->get($id);
    }

    public function invalidIdProvider(): array
    {
        return [
            'no existe' => ['99'],
            'excluido' => ['25.1'],
            'ruta' => ['../source'],
            'de la GRE' => ['D-37'],
            'vacío' => [''],
        ];
    }

    public function testSource(): void
    {
        $source = $this->catalogs->getSource();

        $this->assertSame('26.08.2026', $source['version']);
        $this->assertContains('06', $this->catalogs->getIds());
        $this->assertNotContains('25.1', $this->catalogs->getIds());
    }

    /**
     * Todos los catálogos publicados se cargan y tienen códigos y descripciones no vacíos.
     *
     * @dataProvider sourceProvider
     */
    public function testAllCatalogs(Source $source): void
    {
        $catalogs = new Catalogs($source);
        $this->assertSame($source->value, $catalogs->getSource()['source']);

        foreach ($catalogs->getIds() as $id) {
            $catalog = $catalogs->get($id);

            $this->assertSame($id, $catalog->getId());
            $this->assertNotSame('', $catalog->getName());
            $this->assertSame($catalog->isReference(), count($catalog) === 0, "Catálogo $id");
            foreach ($catalog as $code => $item) {
                $this->assertNotSame('', $code);
                $this->assertNotSame('', $item->getDescription());
            }
        }
    }

    public function sourceProvider(): array
    {
        return [[Source::Cpe], [Source::Gre]];
    }
}
