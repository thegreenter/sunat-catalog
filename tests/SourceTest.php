<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tests;

use Greenter\SunatCatalog\Catalogs;
use Greenter\SunatCatalog\ReturnCodes;
use Greenter\SunatCatalog\Source;
use PHPUnit\Framework\TestCase;

/**
 * Cada fuente (Excel de SUNAT) tiene sus propios catálogos y códigos de retorno.
 */
class SourceTest extends TestCase
{
    public function testDefaultIsCpe(): void
    {
        $this->assertSame((new Catalogs(Source::Cpe))->getSource(), (new Catalogs())->getSource());
        $this->assertSame('cpe', (new Catalogs())->getSource()['source']);
        $this->assertCount(count(new ReturnCodes(Source::Cpe)), new ReturnCodes());
    }

    public function testGre(): void
    {
        $catalogs = new Catalogs(Source::Gre);
        $source = $catalogs->getSource();

        $this->assertSame('gre', $source['source']);
        $this->assertSame('06.11.2026', $source['version']);
        $this->assertContains('D-37', $catalogs->getIds());
        $this->assertNotContains('05', $catalogs->getIds());
        $this->assertSame('SUCAMEC', $catalogs->get('D-37')->get('01')->getAttribute('abreviatura'));
        $this->assertSame('MTC', $catalogs->get('d-37')->get('06')->getAttribute('abreviatura'));
    }

    /**
     * El mismo catálogo tiene contenido distinto en cada fuente.
     */
    public function testSameCatalogDiffersBySource(): void
    {
        $cpe = new Catalogs(Source::Cpe);
        $gre = new Catalogs(Source::Gre);

        $this->assertFalse($cpe->get('20')->has('19'));
        $this->assertSame('Traslado de mercancía extranjera', $gre->getDescription('20', '19'));
        $this->assertTrue($cpe->get('06')->has('H'));
        $this->assertFalse($gre->get('06')->has('H'));
        $this->assertSame('DOCENA', $cpe->getDescription('65', '12U'));
        $this->assertSame('DOCENA (12U)', $gre->getDescription('65', '12U'));
        $this->assertGreaterThan(count($cpe->get('65')), count($gre->get('65')));
    }

    public function testGreReturnCodes(): void
    {
        $gre = new ReturnCodes(Source::Gre);
        $cpe = new ReturnCodes(Source::Cpe);

        $this->assertTrue($gre->has('3463'));
        $this->assertFalse($cpe->has('3463'));
        $this->assertSame('El archivo ZIP esta vacio', $gre->getMessage('0155'));
    }

    public function testDirectory(): void
    {
        $this->assertDirectoryExists(Source::Cpe->getDirectory());
        $this->assertDirectoryExists(Source::Gre->getDirectory());
    }
}
