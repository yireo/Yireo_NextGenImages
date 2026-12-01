<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Catalog\Block\Product\View\Gallery;
use Yireo\NextGenImages\Plugin\AddImagesToGalleryImagesJson;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

/**
 * @magentoAppArea frontend
 */
class AddImagesToGalleryImagesJsonTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-gallery-test';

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
            Gallery::class,
            AddImagesToGalleryImagesJson::class,
            'Yireo_NextGenImages::addImagesToGalleryImagesJson'
        );
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testAddsWebpImagesToGalleryJson(): void
    {
        $this->createMediaFixture(self::FOLDER, ['test1.jpg', 'test2.jpg']);
        $json = $this->objectManager->get(Json::class)->serialize([
            [
                'thumb' => $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg'),
                'img' => $this->getMediaFixtureUrl(self::FOLDER, 'test2.jpg'),
                'full' => $this->getMediaFixtureUrl(self::FOLDER, 'missing.jpg'),
            ],
        ]);

        $plugin = $this->objectManager->create(AddImagesToGalleryImagesJson::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $result = json_decode($plugin->afterGetGalleryImagesJson($this->objectManager->get(Gallery::class), $json), true);

        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg.webp'), $result[0]['thumb_webp']);
        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test2.jpg.webp'), $result[0]['img_webp']);
        $this->assertArrayNotHasKey('full_webp', $result[0]);
        $this->assertFileExists($this->fixtureMediaFolder.'/test2.jpg.webp');
    }
}
