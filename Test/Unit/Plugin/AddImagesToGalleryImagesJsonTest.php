<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin;

use Magento\Catalog\Block\Product\View\Gallery;
use Magento\Framework\Serialize\Serializer\Json;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Plugin\AddImagesToGalleryImagesJson;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class AddImagesToGalleryImagesJsonTest extends AbstractTestCase
{
    public function testReturnsOriginalWhenDisabled(): void
    {
        $json = json_encode([['img' => '/media/a.jpg']]);
        $this->assertSame($json, $this->getPlugin(false)->afterGetGalleryImagesJson($this->getSubject(), $json));
    }

    public function testAddsNextGenImages(): void
    {
        $json = json_encode([
            ['thumb' => '/media/thumb.jpg', 'img' => '/media/img.jpg', 'full' => '/media/full.jpg', 'caption' => 'Foo'],
            ['thumb' => '', 'img' => '/media/img2.png'],
        ]);

        $result = json_decode($this->getPlugin(true)->afterGetGalleryImagesJson($this->getSubject(), $json), true);

        $this->assertSame('/media/thumb.webp', $result[0]['thumb_webp']);
        $this->assertSame('/media/img.webp', $result[0]['img_webp']);
        $this->assertSame('/media/full.webp', $result[0]['full_webp']);
        $this->assertSame('/media/img.avif', $result[0]['img_avif']);
        $this->assertSame('Foo', $result[0]['caption']);
        $this->assertArrayNotHasKey('thumb_webp', $result[1]);
        $this->assertSame('/media/img2.webp', $result[1]['img_webp']);
    }

    private function getPlugin(bool $enabled): AddImagesToGalleryImagesJson
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('enabled')->willReturn($enabled);

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collect')->willReturnCallback(fn (string $url) => [
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.webp', $url), preg_replace('/\.(jpg|png)$/', '.webp', $url)),
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.avif', $url), preg_replace('/\.(jpg|png)$/', '.avif', $url)),
        ]);

        return new AddImagesToGalleryImagesJson(new Json(), $imageCollector, $config);
    }

    private function getSubject(): Gallery
    {
        return $this->getMagentoMock(Gallery::class);
    }
}
