<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Observer;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\BlockInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Observer\ReplaceBlockHtml;
use Yireo\NextGenImages\Observer\TrackBlockRendering;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\AlpineRequest;
use Yireo\NextGenImages\Util\BlockRenderStack;
use Yireo\NextGenImages\Util\HtmlReplacer;
use Yireo\NextGenImages\Util\ShouldModifyOutput;

class ReplaceBlockHtmlTest extends AbstractTestCase
{
    private const HTML = '<div><img src="/media/test.jpg"/></div>';

    /**
     * @dataProvider getHeaderValues
     */
    #[DataProvider('getHeaderValues')]
    public function testHeaderStrictness(mixed $headerValue, bool $expectReplace): void
    {
        $htmlReplacer = $this->getHtmlReplacer($expectReplace ? 1 : 0);
        $observer = $this->getObserver($htmlReplacer, $headerValue, new BlockRenderStack());

        $transport = new DataObject(['html' => self::HTML]);
        $observer->execute($this->getEventObserver($this->getMagentoMock(Template::class), $transport));
        $this->assertSame($expectReplace ? 'replaced' : self::HTML, $transport->getData('html'));
    }

    public static function getHeaderValues(): array
    {
        return [
            ['true', true],
            ['1', true],
            [false, false],
            ['', false],
            ['TRUE', false],
            ['yes', false],
            ['1abc', false],
            ['0', false],
            ['true ', false],
        ];
    }

    public function testOnlyOutermostBlockIsProcessed(): void
    {
        $stack = new BlockRenderStack();
        $htmlReplacer = $this->getHtmlReplacer(1);
        $observer = $this->getObserver($htmlReplacer, 'true', $stack);
        $tracker = $this->getTracker($stack, 'true');

        $parent = $this->getMagentoMock(Template::class);
        $child = $this->getMagentoMock(Template::class);

        $tracker->execute($this->getEventObserver($parent));
        $tracker->execute($this->getEventObserver($child));

        $childTransport = new DataObject(['html' => self::HTML]);
        $observer->execute($this->getEventObserver($child, $childTransport));
        $this->assertSame(self::HTML, $childTransport->getData('html'));

        $parentTransport = new DataObject(['html' => self::HTML]);
        $observer->execute($this->getEventObserver($parent, $parentTransport));
        $this->assertSame('replaced', $parentTransport->getData('html'));
        $this->assertTrue($stack->isEmpty());
    }

    /**
     * @dataProvider getHeaderValues
     */
    #[DataProvider('getHeaderValues')]
    public function testTrackingOnlyHappensForAlpineRequests(mixed $headerValue, bool $expectTracking): void
    {
        $stack = new BlockRenderStack();
        $this->getTracker($stack, $headerValue)->execute(
            $this->getEventObserver($this->getMagentoMock(Template::class))
        );

        $this->assertSame(!$expectTracking, $stack->isEmpty());
    }

    public function testSkipWithoutImagesAndWithoutCssBackgrounds(): void
    {
        $htmlReplacer = $this->getHtmlReplacer(0);
        $observer = $this->getObserver($htmlReplacer, 'true', new BlockRenderStack(), false);

        $transport = new DataObject(['html' => '<div style="background: url(x.jpg)">foo</div>']);
        $observer->execute($this->getEventObserver($this->getMagentoMock(Template::class), $transport));
        $this->assertSame('<div style="background: url(x.jpg)">foo</div>', $transport->getData('html'));
    }

    public function testNoSkipWithoutImagesButWithCssBackgrounds(): void
    {
        $htmlReplacer = $this->getHtmlReplacer(1);
        $observer = $this->getObserver($htmlReplacer, 'true', new BlockRenderStack(), true);

        $transport = new DataObject(['html' => '<div style="background: url(/x.jpg)">foo</div>']);
        $observer->execute($this->getEventObserver($this->getMagentoMock(Template::class), $transport));
        $this->assertSame('replaced', $transport->getData('html'));
    }

    public function testSkipWithoutImagesAndWithoutUrlWhenCssBackgroundsEnabled(): void
    {
        $htmlReplacer = $this->getHtmlReplacer(0);
        $observer = $this->getObserver($htmlReplacer, 'true', new BlockRenderStack(), true);

        $transport = new DataObject(['html' => '<div>foo</div>']);
        $observer->execute($this->getEventObserver($this->getMagentoMock(Template::class), $transport));
        $this->assertSame('<div>foo</div>', $transport->getData('html'));
    }

    public function testUppercaseImgTagIsNotSkipped(): void
    {
        $htmlReplacer = $this->getHtmlReplacer(1);
        $observer = $this->getObserver($htmlReplacer, 'true', new BlockRenderStack(), false);

        $transport = new DataObject(['html' => '<IMG src="/media/test.jpg">']);
        $observer->execute($this->getEventObserver($this->getMagentoMock(Template::class), $transport));
        $this->assertSame('replaced', $transport->getData('html'));
    }

    /**
     * @dataProvider getFullPageCacheCases
     */
    #[DataProvider('getFullPageCacheCases')]
    public function testFullPageCacheBlock(
        mixed $ttl,
        bool $depersonalized,
        bool $shouldModifyOutput,
        bool $expectReplace
    ): void {
        $block = $this->getMagentoMock(Template::class);
        $block->method('getData')->willReturnCallback(fn ($key = '') => $key === 'ttl' ? $ttl : null);

        $observer = $this->getObserver(
            $this->getHtmlReplacer($expectReplace ? 1 : 0),
            false,
            new BlockRenderStack(),
            false,
            $depersonalized,
            $shouldModifyOutput
        );

        $transport = new DataObject(['html' => self::HTML]);
        $observer->execute($this->getEventObserver($block, $transport));
        $this->assertSame($expectReplace ? 'replaced' : self::HTML, $transport->getData('html'));
    }

    public static function getFullPageCacheCases(): array
    {
        return [
            'block with ttl' => [3600, false, true, true],
            'block with ttl on depersonalized layout' => [3600, true, true, false],
            'block without ttl' => [null, false, true, false],
            'block with ttl but output should not be modified' => [3600, false, false, false],
        ];
    }

    public function testEventWithoutBlockIsIgnored(): void
    {
        $observer = $this->getObserver($this->getHtmlReplacer(0), 'true', new BlockRenderStack());

        $transport = new DataObject(['html' => self::HTML]);
        $observer->execute(new Observer(['event' => new Event(['block' => null, 'transport' => $transport])]));
        $this->assertSame(self::HTML, $transport->getData('html'));
    }

    private function getHtmlReplacer(int $expectedCalls): HtmlReplacer
    {
        $htmlReplacer = $this->getMagentoMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->exactly($expectedCalls))->method('replace')->willReturn('replaced');
        return $htmlReplacer;
    }

    private function getObserver(
        HtmlReplacer $htmlReplacer,
        mixed $headerValue,
        BlockRenderStack $stack,
        bool $convertCssBackgrounds = false,
        bool $depersonalized = false,
        bool $shouldModify = true
    ): ReplaceBlockHtml {
        $shouldModifyOutput = $this->getMagentoMock(ShouldModifyOutput::class);
        $shouldModifyOutput->method('shouldModifyOutput')->willReturn($shouldModify);

        $config = $this->getMagentoMock(Config::class);
        $config->method('convertCssBackgrounds')->willReturn($convertCssBackgrounds);
        $config->method('hasFullPageCacheEnabled')->willReturn($depersonalized);

        return new ReplaceBlockHtml(
            $htmlReplacer,
            $shouldModifyOutput,
            $this->getMagentoMock(LayoutInterface::class),
            $config,
            $this->getAlpineRequest($headerValue),
            $stack
        );
    }

    private function getTracker(BlockRenderStack $stack, mixed $headerValue): TrackBlockRendering
    {
        return new TrackBlockRendering(
            $stack,
            $this->getMagentoMock(ScopeConfigInterface::class),
            $this->getAlpineRequest($headerValue)
        );
    }

    private function getAlpineRequest(mixed $headerValue): AlpineRequest
    {
        $request = $this->getMagentoMock(Http::class);
        $request->method('getHeader')->with('X-Alpine-Request')->willReturn($headerValue);

        return new AlpineRequest($request);
    }

    private function getEventObserver(BlockInterface $block, ?DataObject $transport = null): Observer
    {
        $data = ['block' => $block];
        if ($transport !== null) {
            $data['transport'] = $transport;
        }

        return new Observer(['event' => new Event($data)]);
    }
}
