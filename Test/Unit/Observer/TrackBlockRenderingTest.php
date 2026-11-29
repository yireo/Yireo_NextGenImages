<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Observer;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Yireo\NextGenImages\Observer\TrackBlockRendering;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\AlpineRequest;
use Yireo\NextGenImages\Util\BlockRenderStack;

class TrackBlockRenderingTest extends AbstractTestCase
{
    public function testDoesNotTrackRegularRequests(): void
    {
        $stack = new BlockRenderStack();
        $this->getTracker($stack, false)->execute($this->getEventObserver($this->getBlock()));

        $this->assertTrue($stack->isEmpty());
    }

    public function testIgnoresEventWithoutBlock(): void
    {
        $stack = new BlockRenderStack();
        $this->getTracker($stack, true)->execute($this->getEventObserver(new DataObject()));

        $this->assertTrue($stack->isEmpty());
    }

    public function testDoesNotTrackBlockWithDisabledOutput(): void
    {
        $scopeConfig = $this->getMagentoMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')
            ->with('advanced/modules_disable_output/Magento_Catalog', ScopeInterface::SCOPE_STORE)
            ->willReturn('1');

        $stack = new BlockRenderStack();
        $this->getTracker($stack, true, $scopeConfig)->execute($this->getEventObserver($this->getBlock()));

        $this->assertTrue($stack->isEmpty());
    }

    public function testTracksBlockInAlpineRequest(): void
    {
        $block = $this->getBlock();
        $stack = new BlockRenderStack();
        $this->getTracker($stack, true)->execute($this->getEventObserver($block));

        $this->assertFalse($stack->isEmpty());
        $stack->pop($block);
        $this->assertTrue($stack->isEmpty());
    }

    private function getBlock(): Template
    {
        $block = $this->getMagentoMock(Template::class);
        $block->method('getModuleName')->willReturn('Magento_Catalog');

        return $block;
    }

    private function getTracker(
        BlockRenderStack $stack,
        bool $isAlpineRequest,
        ?ScopeConfigInterface $scopeConfig = null
    ): TrackBlockRendering {
        $request = $this->getMagentoMock(Http::class);
        $request->method('getHeader')->willReturn($isAlpineRequest ? 'true' : false);

        return new TrackBlockRendering(
            $stack,
            $scopeConfig ?? $this->getMagentoMock(ScopeConfigInterface::class),
            new AlpineRequest($request)
        );
    }

    private function getEventObserver(object $block): Observer
    {
        return new Observer(['event' => new Event(['block' => $block])]);
    }
}
