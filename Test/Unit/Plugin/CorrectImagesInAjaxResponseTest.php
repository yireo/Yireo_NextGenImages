<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin;

use Magento\Swatches\Helper\Data as SwatchesDataHelper;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Plugin\CorrectImagesInAjaxResponse;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class CorrectImagesInAjaxResponseTest extends AbstractTestCase
{
    public function testReturnsOriginalWhenDisabled(): void
    {
        $data = ['large' => '/media/large.jpg'];
        $this->assertSame($data, $this->getPlugin(false)->afterGetProductMediaGallery($this->getSubject(), $data));
    }

    public function testReturnsEmptyData(): void
    {
        $this->assertSame([], $this->getPlugin(true)->afterGetProductMediaGallery($this->getSubject(), []));
    }

    public function testAddsNextGenImages(): void
    {
        $data = [
            'large' => '/media/large.jpg',
            'medium' => '/media/medium.jpg',
            'small' => '',
        ];

        $result = $this->getPlugin(true)->afterGetProductMediaGallery($this->getSubject(), $data);

        $this->assertSame('/media/large.webp', $result['large_webp']);
        $this->assertSame('/media/medium.webp', $result['medium_webp']);
        $this->assertArrayNotHasKey('small_webp', $result);
        $this->assertArrayNotHasKey('gallery', $result);
    }

    public function testAddsNextGenImagesToGallery(): void
    {
        $data = [
            'large' => '/media/large.jpg',
            'gallery' => [
                5 => ['large' => '/media/g-large.jpg', 'small' => '/media/g-small.png'],
                6 => ['medium' => '/media/g2-medium.jpg'],
            ],
        ];

        $result = $this->getPlugin(true)->afterGetProductMediaGallery($this->getSubject(), $data);

        $this->assertSame('/media/g-large.webp', $result['gallery'][5]['large_webp']);
        $this->assertSame('/media/g-small.webp', $result['gallery'][5]['small_webp']);
        $this->assertArrayNotHasKey('medium_webp', $result['gallery'][5]);
        $this->assertSame('/media/g2-medium.webp', $result['gallery'][6]['medium_webp']);
    }

    public function testKeepsOriginalImagesWithoutNextGenImages(): void
    {
        $data = [
            'medium' => '/media/medium.gif',
            'gallery' => [1 => ['medium' => '/media/g-medium.gif']],
        ];

        $result = $this->getPlugin(true, false)->afterGetProductMediaGallery($this->getSubject(), $data);

        $this->assertSame($data, $result);
        $this->assertArrayNotHasKey('medium_webp', $result);
    }

    private function getPlugin(bool $enabled, bool $convertible = true): CorrectImagesInAjaxResponse
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('enabled')->willReturn($enabled);

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collect')->willReturnCallback(fn (string $url) => $convertible ? [
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.webp', $url), preg_replace('/\.(jpg|png)$/', '.webp', $url)),
        ] : []);

        return new CorrectImagesInAjaxResponse($config, $imageCollector);
    }

    private function getSubject(): SwatchesDataHelper
    {
        return $this->getMagentoMock(SwatchesDataHelper::class);
    }
}
