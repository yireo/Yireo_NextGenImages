<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin;

use Magento\ConfigurableProduct\Block\Product\View\Type\Configurable;
use Magento\Framework\Serialize\Serializer\Json;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Plugin\AddImagesToConfigurableJsonConfig;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class AddImagesToConfigurableJsonConfigTest extends AbstractTestCase
{
    public function testReturnsOriginalWhenDisabled(): void
    {
        $json = json_encode(['images' => [42 => [['img' => '/media/a.jpg']]]]);
        $this->assertSame($json, $this->getPlugin(false)->afterGetJsonConfig($this->getSubject(), $json));
    }

    public function testKeepsConfigWithoutImages(): void
    {
        $json = json_encode(['attributes' => ['93' => ['code' => 'color']]]);
        $result = $this->getPlugin(true)->afterGetJsonConfig($this->getSubject(), $json);
        $this->assertSame(['attributes' => ['93' => ['code' => 'color']]], json_decode($result, true));
    }

    public function testAddsNextGenImagesPerProduct(): void
    {
        $json = json_encode([
            'images' => [
                42 => [
                    ['thumb' => '/media/a-thumb.jpg', 'img' => '/media/a.jpg', 'full' => '/media/a-full.jpg'],
                    ['img' => '/media/b.jpg', 'isMain' => true],
                ],
                43 => [
                    ['img' => '/media/c.png'],
                ],
            ],
        ]);

        $result = json_decode($this->getPlugin(true)->afterGetJsonConfig($this->getSubject(), $json), true);

        $this->assertSame('/media/a-thumb.webp', $result['images'][42][0]['thumb_webp']);
        $this->assertSame('/media/a.webp', $result['images'][42][0]['img_webp']);
        $this->assertSame('/media/a-full.webp', $result['images'][42][0]['full_webp']);
        $this->assertSame('/media/b.webp', $result['images'][42][1]['img_webp']);
        $this->assertTrue($result['images'][42][1]['isMain']);
        $this->assertArrayNotHasKey('thumb_webp', $result['images'][42][1]);
        $this->assertSame('/media/c.webp', $result['images'][43][0]['img_webp']);
    }

    private function getPlugin(bool $enabled): AddImagesToConfigurableJsonConfig
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('enabled')->willReturn($enabled);

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collect')->willReturnCallback(fn (string $url) => [
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.webp', $url), preg_replace('/\.(jpg|png)$/', '.webp', $url)),
        ]);

        return new AddImagesToConfigurableJsonConfig($config, new Json(), $imageCollector);
    }

    private function getSubject(): Configurable
    {
        return $this->getMagentoMock(Configurable::class);
    }
}
