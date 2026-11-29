<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Browser;

use Magento\Framework\App\Request\Http;
use Magento\Framework\HTTP\Header;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Browser\BrowserSupport;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class BrowserSupportTest extends AbstractTestCase
{
    /**
     * @dataProvider provideBrowsers
     */
    #[DataProvider('provideBrowsers')]
    public function testHasWebpSupport(
        bool $fullPageCache,
        string $accept,
        string $userAgent,
        ?string $cookie,
        bool $expected
    ): void {
        $browserSupport = $this->getBrowserSupport($fullPageCache, $accept, $userAgent, $cookie);
        $this->assertSame($expected, $browserSupport->hasWebpSupport());
    }

    public static function provideBrowsers(): array
    {
        $chrome = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
        $oldChrome = 'Mozilla/5.0 AppleWebKit/534.13 (KHTML, like Gecko) Chrome/9.0.597.0 Safari/534.13';
        $firefox = 'Mozilla/5.0 (X11; Linux x86_64; rv:120.0) Gecko/20100101 Firefox/120.0';

        return [
            'full page cache' => [true, 'image/webp,*/*', $chrome, '1', false],
            'accept header' => [false, 'image/avif,image/webp,*/*', $firefox, null, true],
            'chrome' => [false, '*/*', $chrome, null, true],
            'old chrome' => [false, '*/*', $oldChrome, null, false],
            'cookie' => [false, '*/*', $firefox, '1', true],
            'cookie disabled' => [false, '*/*', $firefox, '0', false],
            'nothing' => [false, '*/*', $firefox, null, false],
        ];
    }

    private function getBrowserSupport(
        bool $fullPageCache,
        string $accept,
        string $userAgent,
        ?string $cookie
    ): BrowserSupport {
        $header = $this->getMagentoMock(Header::class);
        $header->method('getHttpUserAgent')->willReturn($userAgent);

        $cookieManager = $this->getMagentoMock(CookieManagerInterface::class);
        $cookieManager->method('getCookie')->with('webp')->willReturn($cookie);

        $request = $this->getMagentoMock(Http::class);
        $request->method('getHeader')->with('ACCEPT')->willReturn($accept);

        $config = $this->getMagentoMock(Config::class);
        $config->method('hasFullPageCacheEnabled')->willReturn($fullPageCache);

        return new BrowserSupport(
            $header,
            $cookieManager,
            $request,
            $config,
            $this->getMagentoMock(LayoutInterface::class)
        );
    }
}
