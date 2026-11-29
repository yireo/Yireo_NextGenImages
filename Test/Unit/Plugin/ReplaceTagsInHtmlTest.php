<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin;

use Magento\Framework\View\LayoutInterface;
use Yireo\NextGenImages\Plugin\ReplaceTagsInHtml;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\HtmlReplacer;
use Yireo\NextGenImages\Util\ShouldModifyOutput;

class ReplaceTagsInHtmlTest extends AbstractTestCase
{
    public function testOutputIsKeptWhenOutputShouldNotBeModified(): void
    {
        $htmlReplacer = $this->getMagentoMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->never())->method('replace');

        $plugin = new ReplaceTagsInHtml($htmlReplacer, $this->getShouldModifyOutput(false));

        $this->assertSame('<img src="/a.jpg">', $plugin->afterGetOutput($this->getLayout(), '<img src="/a.jpg">'));
    }

    public function testOutputIsReplaced(): void
    {
        $htmlReplacer = $this->getMagentoMock(HtmlReplacer::class);
        $htmlReplacer->expects($this->once())->method('replace')->with('<img src="/a.jpg">')->willReturn('replaced');

        $plugin = new ReplaceTagsInHtml($htmlReplacer, $this->getShouldModifyOutput(true));

        $this->assertSame('replaced', $plugin->afterGetOutput($this->getLayout(), '<img src="/a.jpg">'));
    }

    private function getShouldModifyOutput(bool $value): ShouldModifyOutput
    {
        $shouldModifyOutput = $this->getMagentoMock(ShouldModifyOutput::class);
        $shouldModifyOutput->method('shouldModifyOutput')->willReturn($value);

        return $shouldModifyOutput;
    }

    private function getLayout(): LayoutInterface
    {
        return $this->getMagentoMock(LayoutInterface::class);
    }
}
