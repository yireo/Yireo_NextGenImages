<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Magento\Checkout\CustomerData\ItemInterface;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Plugin\AddImagesToCustomerDataItem;
use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;

/**
 * @magentoAppArea frontend
 */
class AddImagesToCustomerDataItemTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-customer-data-test';

    protected function tearDown(): void
    {
        $this->removeMediaFixture();
        parent::tearDown();
    }

    /**
     * @magentoAppArea frontend
     */
    public function testIfPluginIsEnabled(): void
    {
        $this->assertInterceptorPluginIsRegistered(
            ItemInterface::class,
            AddImagesToCustomerDataItem::class,
            'Yireo_NextGenImages::addImagesToCustomerDataItem'
        );
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testAddsWebpImageToCustomerDataItem(): void
    {
        $this->createMediaFixture(self::FOLDER, ['test1.jpg']);
        $src = $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg');

        $plugin = $this->objectManager->create(AddImagesToCustomerDataItem::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $subject = $this->createMock(ItemInterface::class);
        $result = $plugin->afterGetItemData($subject, ['product_image' => ['src' => $src, 'alt' => 'Test']]);

        $this->assertSame($src, $result['product_image']['src']);
        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg.webp'), $result['product_image']['src_webp']);
        $this->assertSame('Test', $result['product_image']['alt']);
        $this->assertFileExists($this->fixtureMediaFolder.'/test1.jpg.webp');
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testSkipsMissingImage(): void
    {
        $this->createMediaFixture(self::FOLDER, ['test1.jpg']);
        $src = $this->getMediaFixtureUrl(self::FOLDER, 'missing.jpg');

        $plugin = $this->objectManager->create(AddImagesToCustomerDataItem::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $subject = $this->createMock(ItemInterface::class);
        $result = $plugin->afterGetItemData($subject, ['product_image' => ['src' => $src]]);

        $this->assertSame(['product_image' => ['src' => $src]], $result);
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 0
     */
    public function testDoesNothingWhenDisabled(): void
    {
        $this->createMediaFixture(self::FOLDER, ['test1.jpg']);
        $src = $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg');

        $plugin = $this->objectManager->create(AddImagesToCustomerDataItem::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $subject = $this->createMock(ItemInterface::class);
        $result = $plugin->afterGetItemData($subject, ['product_image' => ['src' => $src]]);

        $this->assertSame(['product_image' => ['src' => $src]], $result);
    }
}
