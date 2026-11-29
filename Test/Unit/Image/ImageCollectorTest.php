<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Image;

use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\View\Asset\File\NotFoundException;
use Yireo\NextGenImages\Convertor\ConvertorInterface;
use Yireo\NextGenImages\Convertor\ConvertorListing;
use Yireo\NextGenImages\Exception\ConvertorException;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Logger\Debugger;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class ImageCollectorTest extends AbstractTestCase
{
    public function testCollectFromImageReturnsImagePerConvertor(): void
    {
        $image = new Image('/tmp/pub/media/a.jpg', '/media/a.jpg');
        $webpImage = new Image('/tmp/pub/media/a.webp', '/media/a.webp');
        $avifImage = new Image('/tmp/pub/media/a.avif', '/media/a.avif');

        $collector = $this->getCollector([$this->getConvertor($image, $webpImage), $this->getConvertor($image, $avifImage)]);

        $this->assertSame([$webpImage, $avifImage], $collector->collectFromImage($image));
    }

    public function testCollectFromImageSkipsFailingConvertors(): void
    {
        $image = new Image('/tmp/pub/media/a.jpg', '/media/a.jpg');
        $webpImage = new Image('/tmp/pub/media/a.webp', '/media/a.webp');

        $debugger = $this->getMagentoMock(Debugger::class);
        $debugger->expects($this->exactly(3))->method('debug')->with($this->anything(), ['path' => '/tmp/pub/media/a.jpg']);

        $collector = $this->getCollector([
            $this->getFailingConvertor(new ConvertorException('foo')),
            $this->getFailingConvertor(new NotFoundException('bar')),
            $this->getFailingConvertor(new FileSystemException(__('baz'))),
            $this->getConvertor($image, $webpImage),
        ], null, $debugger);

        $this->assertSame([$webpImage], $collector->collectFromImage($image));
    }

    public function testCollectCreatesImageFromUrl(): void
    {
        $image = new Image('/tmp/pub/media/a.jpg', '/media/a.jpg');
        $webpImage = new Image('/tmp/pub/media/a.webp', '/media/a.webp');

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromUrl')->with('/media/a.jpg')->willReturn($image);

        $collector = $this->getCollector([$this->getConvertor($image, $webpImage)], $imageFactory);

        $this->assertSame([$webpImage], $collector->collect('/media/a.jpg'));
    }

    public function testCollectReturnsNothingForUnknownUrl(): void
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromUrl')->willThrowException(new NotFoundException('Not found'));

        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->expects($this->never())->method('convertImage');

        $this->assertSame([], $this->getCollector([$convertor], $imageFactory)->collect('https://example.org/a.jpg'));
    }

    private function getCollector(
        array $convertors,
        ?ImageFactory $imageFactory = null,
        ?Debugger $debugger = null
    ): ImageCollector {
        return new ImageCollector(
            $imageFactory ?? $this->getMagentoMock(ImageFactory::class),
            new ConvertorListing($convertors),
            $debugger ?? $this->getMagentoMock(Debugger::class)
        );
    }

    private function getConvertor(Image $image, Image $result): ConvertorInterface
    {
        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->method('convertImage')->with($image)->willReturn($result);

        return $convertor;
    }

    private function getFailingConvertor(\Exception $exception): ConvertorInterface
    {
        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->method('convertImage')->willThrowException($exception);

        return $convertor;
    }
}
