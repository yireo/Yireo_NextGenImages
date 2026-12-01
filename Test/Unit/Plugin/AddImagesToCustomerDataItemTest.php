<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin;

use Magento\Checkout\CustomerData\ItemInterface;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Plugin\AddImagesToCustomerDataItem;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class AddImagesToCustomerDataItemTest extends AbstractTestCase
{
    public function testReturnsOriginalWhenDisabled(): void
    {
        $itemData = ['product_image' => ['src' => '/media/a.jpg']];
        $this->assertSame($itemData, $this->getPlugin(false)->afterGetItemData($this->getSubject(), $itemData));
    }

    public function testAddsNextGenImages(): void
    {
        $itemData = [
            'item_id' => 42,
            'product_image' => ['src' => '/media/a.jpg', 'alt' => 'Foo', 'width' => 75, 'height' => 75],
        ];

        $result = $this->getPlugin(true)->afterGetItemData($this->getSubject(), $itemData);

        $this->assertSame('/media/a.jpg', $result['product_image']['src']);
        $this->assertSame('/media/a.webp', $result['product_image']['src_webp']);
        $this->assertSame('/media/a.avif', $result['product_image']['src_avif']);
        $this->assertSame('Foo', $result['product_image']['alt']);
        $this->assertSame(75, $result['product_image']['width']);
        $this->assertSame(42, $result['item_id']);
    }

    public function testReturnsOriginalWithoutProductImageSource(): void
    {
        $plugin = $this->getPlugin(true);
        foreach ([[], ['product_image' => []], ['product_image' => ['src' => '']], ['product_image' => 'foo']] as $itemData) {
            $this->assertSame($itemData, $plugin->afterGetItemData($this->getSubject(), $itemData));
        }
    }

    public function testReturnsOriginalWithoutConvertedImages(): void
    {
        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collect')->willReturn([]);
        $plugin = new AddImagesToCustomerDataItem($imageCollector, $this->getConfig(true));

        $itemData = ['product_image' => ['src' => 'https://cdn.example.com/a.jpg']];
        $this->assertSame($itemData, $plugin->afterGetItemData($this->getSubject(), $itemData));
    }

    private function getPlugin(bool $enabled): AddImagesToCustomerDataItem
    {
        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collect')->willReturnCallback(fn (string $url) => [
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.webp', $url), preg_replace('/\.(jpg|png)$/', '.webp', $url)),
            new Image('/tmp'.preg_replace('/\.(jpg|png)$/', '.avif', $url), preg_replace('/\.(jpg|png)$/', '.avif', $url)),
        ]);

        return new AddImagesToCustomerDataItem($imageCollector, $this->getConfig($enabled));
    }

    private function getConfig(bool $enabled): Config
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('enabled')->willReturn($enabled);
        return $config;
    }

    private function getSubject(): ItemInterface
    {
        return $this->getMagentoMock(ItemInterface::class);
    }
}
