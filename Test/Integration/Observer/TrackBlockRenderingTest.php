<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Observer;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Text;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\Request;
use Yireo\NextGenImages\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Util\BlockRenderStack;

/**
 * @magentoAppArea frontend
 */
class TrackBlockRenderingTest extends AbstractTestCase
{
    /**
     * @magentoAppIsolation enabled
     */
    public function testStackIsEmptyAfterRendering(): void
    {
        $this->setAlpineRequestHeader();

        $html = $this->renderBlock();

        $this->assertStringContainsString('foobar', $html);
        $this->assertTrue(Bootstrap::getObjectManager()->get(BlockRenderStack::class)->isEmpty());
    }

    /**
     * @magentoAppIsolation enabled
     * @magentoConfigFixture current_store advanced/modules_disable_output/Yireo_NextGenImagesTest 1
     */
    public function testBlockWithDisabledOutputIsNotTracked(): void
    {
        $this->setAlpineRequestHeader();

        $html = $this->renderBlock();

        $this->assertSame('', $html);
        $this->assertTrue(Bootstrap::getObjectManager()->get(BlockRenderStack::class)->isEmpty());
    }

    private function setAlpineRequestHeader(): void
    {
        /** @var Request $request */
        $request = Bootstrap::getObjectManager()->get(RequestInterface::class);
        $request->getHeaders()->addHeaderLine('X-Alpine-Request', 'true');
    }

    private function renderBlock(): string
    {
        $layout = Bootstrap::getObjectManager()->get(LayoutInterface::class);
        $block = $layout->createBlock(Text::class, 'ngi.track.' . uniqid());
        $block->setData('module_name', 'Yireo_NextGenImagesTest');
        $block->setText('<div>foobar</div>');

        return (string)$block->toHtml();
    }
}
