<?php

declare(strict_types=1);

namespace Greenter\SunatCatalog\Tests;

use Greenter\SunatCatalog\ReturnCodes;
use Greenter\SunatCatalog\ReturnCodeType;
use Greenter\SunatCatalog\Source;
use PHPUnit\Framework\TestCase;

class ReturnCodesTest extends TestCase
{
    private ReturnCodes $codes;

    protected function setUp(): void
    {
        $this->codes = new ReturnCodes();
    }

    public function testMessage(): void
    {
        $this->assertSame('El encabezado de seguridad es incorrecto', $this->codes->getMessage('0101'));
        $this->assertSame('El encabezado de seguridad es incorrecto', $this->codes->getMessage('101'));
        $this->assertTrue($this->codes->has('2017'));
        $this->assertFalse($this->codes->has('9999'));
        $this->assertNull($this->codes->getMessage('9999'));
    }

    /**
     * @dataProvider invalidProvider
     */
    public function testInvalidCode(?string $code): void
    {
        $this->assertFalse($this->codes->has($code));
        $this->assertNull($this->codes->getMessage($code));
        $this->assertNull($this->codes->getType($code));
    }

    public function invalidProvider(): array
    {
        return [[null], [''], ['ABC'], ['12345'], ['-100']];
    }

    /**
     * @dataProvider typeProvider
     */
    public function testType(string $code, ReturnCodeType $type): void
    {
        $this->assertSame($type, $this->codes->getType($code));
    }

    public function typeProvider(): array
    {
        return [
            ['0100', ReturnCodeType::Exception],
            ['1999', ReturnCodeType::Exception],
            ['2000', ReturnCodeType::Error],
            ['3999', ReturnCodeType::Error],
            ['4000', ReturnCodeType::Observation],
        ];
    }

    /**
     * @dataProvider sourceProvider
     */
    public function testAllCodes(Source $source): void
    {
        $codes = new ReturnCodes($source);
        $messages = $codes->getMessages();

        $this->assertCount(count($messages), $codes);
        $this->assertGreaterThan(2000, count($messages));
        foreach ($messages as $code => $message) {
            $this->assertMatchesRegularExpression('/^\d{4}$/', (string)$code);
            $this->assertNotSame('', $message);
        }
    }

    public function sourceProvider(): array
    {
        return [[Source::Cpe], [Source::Gre]];
    }
}
