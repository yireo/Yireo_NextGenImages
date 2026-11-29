<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\AlpineRequest;

class AlpineRequestTest extends AbstractTestCase
{
    /**
     * @dataProvider provideHeaderValues
     */
    #[DataProvider('provideHeaderValues')]
    public function testIsAlpineRequest(mixed $headerValue, bool $expected): void
    {
        $request = $this->getMagentoMock(Http::class);
        $request->method('getHeader')->with('X-Alpine-Request')->willReturn($headerValue);

        $this->assertSame($expected, (new AlpineRequest($request))->isAlpineRequest());
    }

    public static function provideHeaderValues(): array
    {
        return [
            ['true', true],
            ['1', true],
            [false, false],
            ['false', false],
            ['0', false],
            ['TRUE', false],
        ];
    }

    public function testRequestWithoutHeaderSupport(): void
    {
        $request = $this->createMock(RequestInterface::class);

        $this->assertFalse((new AlpineRequest($request))->isAlpineRequest());
    }
}
