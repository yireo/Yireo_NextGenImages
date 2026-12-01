<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;
use Magento\Swatches\Helper\Data as SwatchesHelper;
use Yireo\NextGenImages\Plugin\CorrectImagesInAjaxResponse;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

/**
 * @magentoAppArea frontend
 */
class CorrectImagesInAjaxResponseTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-ajax-test';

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
        //$this->assertDiFileIsLoaded('Yireo_NextGenImages', 'etc/frontend/di.xml');

        $this->assertInterceptorPluginIsRegistered(
            SwatchesHelper::class,
            CorrectImagesInAjaxResponse::class,
            'Yireo_NextGenImages::correctImagesInAjaxResponse'
        );
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     */
    public function testAddsWebpImagesToMediaGallery(): void
    {
        $this->createMediaFixture(self::FOLDER, ['test1.jpg', 'test2.jpg']);
        $data = [
            'large' => $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg'),
            'gallery' => [
                7 => ['large' => $this->getMediaFixtureUrl(self::FOLDER, 'test2.jpg')],
            ],
        ];

        $plugin = $this->objectManager->create(CorrectImagesInAjaxResponse::class, [
            'imageCollector' => $this->getFakeImageCollector(),
        ]);
        $result = $plugin->afterGetProductMediaGallery($this->objectManager->get(SwatchesHelper::class), $data);

        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg.webp'), $result['large_webp']);
        $this->assertSame($this->getMediaFixtureUrl(self::FOLDER, 'test2.jpg.webp'), $result['gallery'][7]['large_webp']);
    }
}
