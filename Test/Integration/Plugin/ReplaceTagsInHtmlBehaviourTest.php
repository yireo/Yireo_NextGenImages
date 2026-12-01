<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Magento\Framework\View\Layout;
use Magento\Framework\View\LayoutInterface;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Plugin\ReplaceTagsInHtml;
use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;
use Yireo\NextGenImages\Util\HtmlReplacer;

/**
 * @magentoAppArea frontend
 */
class ReplaceTagsInHtmlBehaviourTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-layout-test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createMediaFixture(self::FOLDER);
    }

    protected function tearDown(): void
    {
        $this->removeMediaFixture();
        parent::tearDown();
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testImageIsReplacedWithPicture(): void
    {
        $output = $this->getOutput(['default', 'cms_index_index']);

        $this->assertStringContainsString('<picture>', $output);
        $this->assertStringContainsString(
            '<source type="image/webp" srcset="'.$this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg.webp').'">',
            $output
        );
        $this->assertStringContainsString('alt="Test"', $output);
        $this->assertFileExists($this->fixtureMediaFolder.'/test1.jpg.webp');
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 0
     */
    public function testImageIsKeptWhenDisabled(): void
    {
        $this->assertStringNotContainsString('<picture', $this->getOutput(['default']));
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testImageIsKeptWithSkippedHandle(): void
    {
        $this->assertStringNotContainsString('<picture', $this->getOutput(['default', 'nextgenimages_skip']));
        $this->assertStringNotContainsString('<picture', $this->getOutput(['default', 'webp_skip']));
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testImageIsKeptInEmail(): void
    {
        $this->assertStringNotContainsString('<picture', $this->getOutput(['sales_email_order_items']));
    }

    private function getOutput(array $handles): string
    {
        $layout = $this->objectManager->create(Layout::class);
        $layout->getUpdate()->addHandle($handles);

        $htmlReplacer = $this->objectManager->create(HtmlReplacer::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $plugin = $this->objectManager->create(ReplaceTagsInHtml::class, ['htmlReplacer' => $htmlReplacer]);

        $html = '<div><img src="'.$this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg').'" alt="Test"></div>';

        return $plugin->afterGetOutput($layout, $html);
    }
}
