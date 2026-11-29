<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Block;

use Magento\Framework\View\LayoutInterface;
use ReflectionClass;
use Yireo\NextGenImages\Block\Picture;
use Yireo\NextGenImages\Block\PictureFactory;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class PictureFactoryTest extends AbstractTestCase
{
    public function testCreate()
    {
        $pictureBlock = $this->getMagentoMock(Picture::class);
        $pictureBlock->method('getUrl')->willReturn('/images/test.png');

        $layout = $this->getMagentoMock(LayoutInterface::class);
        $layout->method('createBlock')->willReturn($pictureBlock);

        $config = $this->getMagentoMock(Config::class);

        $pictureFactory = new PictureFactory($layout, $config);

        $image = $this->getMagentoMock(Image::class);
        $image->method('getUrl')->willReturn('/images/test.png');

        $pictureBlock = $pictureFactory->create($image, [], '<div></div>', 'src');
        $this->assertSame('/images/test.png', $pictureBlock->getUrl());
    }

    public function testCreateCopiesAttributesOfTag()
    {
        $image = new Image('/tmp/pub/media/a.jpg', '/media/a.jpg');
        $webpImage = new Image('/tmp/pub/media/a.webp', '/media/a.webp');
        $tag = '<img data-src="/media/a.jpg" title="Title" alt="Alt text" style="color:red" class="foo bar"'
            .' data-width="1" width="100" height="50">';

        $picture = $this->create($tag, [$webpImage], $image, false, true, 'data-src');

        $this->assertSame($image, $picture->getOriginalImage());
        $this->assertSame([$webpImage], $picture->getImages());
        $this->assertSame('Title', $picture->getTitle());
        $this->assertSame('Alt text', $picture->getAltText());
        $this->assertSame('color:red', $picture->getStyle());
        $this->assertSame('foo bar', $picture->getClass());
        $this->assertSame('100', $picture->getWidth());
        $this->assertSame('50', $picture->getHeight());
        $this->assertSame($tag, $picture->getOriginalTag());
        $this->assertSame('data-src', $picture->getSrcAttribute());
        $this->assertTrue($picture->isDebug());
        $this->assertFalse($picture->getLazyLoading());
    }

    public function testCreateWithMissingAttributes()
    {
        $picture = $this->create('<img src="/media/a.jpg">');

        $this->assertSame('', $picture->getTitle());
        $this->assertSame('', $picture->getAltText());
        $this->assertSame('', $picture->getWidth());
        $this->assertSame('src', $picture->getSrcAttribute());
        $this->assertFalse($picture->isDebug());
    }

    public function testLazyLoadingAttributeOverridesConfig()
    {
        $this->assertTrue($this->create('<img src="/media/a.jpg" loading="lazy">', [], null, false)->getLazyLoading());
        $this->assertTrue($this->create('<img src="/media/a.jpg">', [], null, true)->getLazyLoading());
        $this->assertFalse($this->create('<img src="/media/a.jpg">', [], null, false)->getLazyLoading());
    }

    private function create(
        string $tag,
        array $images = [],
        ?Image $image = null,
        bool $lazyLoading = false,
        bool $debug = false,
        string $srcAttribute = 'src'
    ): Picture {
        $picture = (new ReflectionClass(Picture::class))->newInstanceWithoutConstructor();

        $layout = $this->getMagentoMock(LayoutInterface::class);
        $layout->method('createBlock')->with(Picture::class)->willReturn($picture);

        $config = $this->getMagentoMock(Config::class);
        $config->method('addLazyLoading')->willReturn($lazyLoading);
        $config->method('isDebugging')->willReturn($debug);

        $image = $image ?? new Image('/tmp/pub/media/a.jpg', '/media/a.jpg');

        return (new PictureFactory($layout, $config))->create($image, $images, $tag, $srcAttribute);
    }
}
