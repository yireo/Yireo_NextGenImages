<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertTableHasRecordCount;
use Yireo\NextGenImages\Plugin\AddImagesToConfigurableJsonConfig;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

/**
 * @magentoAppArea frontend
 */
class AddImagesToConfigurableJsonConfigTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-configurable-test';

    protected function tearDown(): void
    {
        $this->removeMediaFixture();
        parent::tearDown();
    }

    /**
     * @magentoAppArea frontend
     * @return void
     */
    public function testIfPluginIsEnabled()
    {
        $this->assertInterceptorPluginIsRegistered(
            Configurable::class,
            AddImagesToConfigurableJsonConfig::class,
            'Yireo_NextGenImages::addImagesToConfigurableJsonConfig'
        );
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testAddsWebpImagesToJsonConfig(): void
    {
        $this->createMediaFixture(self::FOLDER);
        $json = $this->objectManager->get(Json::class)->serialize([
            'images' => [
                42 => [['img' => $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg'), 'isMain' => true]],
            ],
        ]);

        $plugin = $this->objectManager->create(AddImagesToConfigurableJsonConfig::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $result = json_decode($plugin->afterGetJsonConfig($this->objectManager->get(Configurable::class), $json), true);

        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg.webp'), $result['images'][42][0]['img_webp']);
        $this->assertTrue($result['images'][42][0]['isMain']);
    }
}
