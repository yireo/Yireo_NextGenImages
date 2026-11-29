<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Util;

use Magento\Framework\View\Layout;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Util\ShouldModifyOutput;

/**
 * @magentoAppArea frontend
 */
class ShouldModifyOutputTest extends AbstractTestCase
{
    public function testSkippedHandlesAreInjected(): void
    {
        $skippedHandles = $this->objectManager->get(ShouldModifyOutput::class)->getSkippedHandles();

        $this->assertContains('webp_skip', $skippedHandles);
        $this->assertContains('nextgenimages_skip', $skippedHandles);
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testShouldModifyOutputWithRealLayout(): void
    {
        $shouldModifyOutput = $this->objectManager->get(ShouldModifyOutput::class);

        $this->assertFalse($shouldModifyOutput->shouldModifyOutput($this->getLayout([])));
        $this->assertTrue($shouldModifyOutput->shouldModifyOutput($this->getLayout(['default', 'cms_index_index'])));
        $this->assertFalse($shouldModifyOutput->shouldModifyOutput($this->getLayout(['default', 'nextgenimages_skip'])));
        $this->assertFalse($shouldModifyOutput->shouldModifyOutput($this->getLayout(['sales_email_order_items'])));
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 0
     */
    public function testShouldNotModifyOutputWhenDisabled(): void
    {
        $shouldModifyOutput = $this->objectManager->get(ShouldModifyOutput::class);

        $this->assertFalse($shouldModifyOutput->shouldModifyOutput($this->getLayout(['default'])));
    }

    private function getLayout(array $handles): Layout
    {
        $layout = $this->objectManager->create(Layout::class);
        if (!empty($handles)) {
            $layout->getUpdate()->addHandle($handles);
        }

        return $layout;
    }
}
