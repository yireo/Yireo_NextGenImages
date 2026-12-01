<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Image;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Filesystem\DriverInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Config\Source\TargetDirectory;
use Yireo\NextGenImages\Image\TargetImageFactory;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class TargetImageFactoryTest extends AbstractTestCase
{
    public function testGetWithSameTargetDirectory()
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')
            ->with($this->equalTo('/tmp/pub/example.jpg.webp'))
            ->willReturn(new Image('/tmp/pub/example.jpg.webp', '/example.jpg.webp'));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn('/tmp');
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory(
            $this->getMagentoMock(DirectoryList::class),
            $this->getMagentoMock(Config::class),
            $imageFactory,
            $filesystem
        );

        $jpgImage = new Image('/tmp/pub/example.jpg', '/example.jpg');
        $webpImage = $targetImageFactory->create($jpgImage, 'webp');
        $this->assertInstanceOf(Image::class, $webpImage);
        $this->assertEquals('/tmp/pub/example.jpg.webp', $webpImage->getPath());
    }

    public function testQueryIsCarriedOverToTargetImage()
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')
            ->willReturnCallback(fn (string $path) => new Image($path, '/example.webp'));

        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($this->getMagentoMock(DriverInterface::class));
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory(
            $this->getMagentoMock(DirectoryList::class),
            $this->getMagentoMock(Config::class),
            $imageFactory,
            $filesystem
        );

        $jpgImage = new Image('/tmp/pub/example.jpg', '/example.jpg', null, 'width=320&height=320');
        $webpImage = $targetImageFactory->create($jpgImage, 'webp');
        $this->assertSame('/tmp/pub/example.jpg.webp', $webpImage->getPath());
        $this->assertSame('width=320&height=320', $webpImage->getQuery());
        $this->assertSame('/example.webp?width=320&height=320', $webpImage->getUrl());
    }

    /**
     * @dataProvider provideSourceFilenames
     */
    #[DataProvider('provideSourceFilenames')]
    public function testTargetFilenameMatchesSourceExtensionCaseInsensitive(string $filename, bool $addHash, string $expected)
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('addHash')->willReturn($addHash);

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')
            ->willReturnCallback(fn (string $path) => new Image($path, '/example.webp'));

        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($this->getMagentoMock(DriverInterface::class));
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory(
            $this->getMagentoMock(DirectoryList::class),
            $config,
            $imageFactory,
            $filesystem
        );

        $webpImage = $targetImageFactory->create(new Image('/tmp/pub/'.$filename, '/'.$filename), 'webp');
        $expected = str_replace('{hash}', '-'.hash('crc32', '/tmp/pub/'.$filename), $expected);
        $this->assertSame('/tmp/pub/'.$expected, $webpImage->getPath());
    }

    public static function provideSourceFilenames(): array
    {
        return [
            ['photo.jpg', false, 'photo.jpg.webp'],
            ['photo.JPG', false, 'photo.JPG.webp'],
            ['photo.Jpeg', false, 'photo.Jpeg.webp'],
            ['photo.PNG', false, 'photo.PNG.webp'],
            ['photo.JPG', true, 'photo{hash}.webp'],
            ['photo.jpeg', true, 'photo{hash}.webp'],
            ['photo.png', true, 'photo{hash}.webp'],
            ['photo.jpg.png', false, 'photo.jpg.png.webp'],
            ['photo.jpg.png', true, 'photo.jpg{hash}.webp'],
            ['photo.gif', false, 'photo.gif.webp'],
        ];
    }

    public function testGetWithCacheTargetDirectory()
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('getTargetDirectory')->willReturn(TargetDirectory::CACHE);

        $directoryList = $this->getMagentoMock(DirectoryList::class);
        $directoryList->method('getPath')->with($this->equalTo(DirectoryList::MEDIA))->willReturn('/tmp/pub/media');
        $directoryList->method('getRoot')->willReturn('/tmp');

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')->willReturn(new Image('/tmp/pub/example.jpg.webp', '/example.jpg.webp'));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn('/tmp');
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory(
            $directoryList,
            $config,
            $imageFactory,
            $filesystem
        );

        $jpgImage = new Image('/tmp/pub/example.jpg', '/example.jpg');
        $webpImage = $targetImageFactory->create($jpgImage, 'webp');
        $this->assertInstanceOf(Image::class, $webpImage);
        $this->assertEquals('/tmp/pub/example.jpg.webp', $webpImage->getPath());
    }

    public function testGetWithCustomCacheTargetDirectory()
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('getTargetDirectory')->willReturn(TargetDirectory::CACHE);
        $config->method('getCacheDirectoryPath')->willReturn('/tmp/pub/media/custom/');

        $directoryList = $this->getMagentoMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn('/tmp');

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->expects($this->once())
            ->method('createFromPath')
            ->with($this->equalTo('/tmp/pub/media/custom/media/catalog/example.jpg.webp'))
            ->willReturnCallback(fn (string $path) => new Image($path, '/example.webp'));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn('/tmp/pub/media/catalog');
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory($directoryList, $config, $imageFactory, $filesystem);

        $webpImage = $targetImageFactory->create(new Image('/tmp/pub/media/catalog/example.jpg', '/example.jpg'), 'webp');
        $this->assertSame('/tmp/pub/media/custom/media/catalog/example.jpg.webp', $webpImage->getPath());
    }

    public function testSourcesWithSameBasenameGetDistinctTargetsWithoutHash()
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('addHash')->willReturn(false);

        $targetImageFactory = $this->createTargetImageFactory($config);

        $jpgTarget = $targetImageFactory->create(new Image('/tmp/pub/example.jpg', '/example.jpg'), 'webp');
        $pngTarget = $targetImageFactory->create(new Image('/tmp/pub/example.png', '/example.png'), 'webp');

        $this->assertSame('/tmp/pub/example.jpg.webp', $jpgTarget->getPath());
        $this->assertSame('/tmp/pub/example.png.webp', $pngTarget->getPath());
        $this->assertNotSame($jpgTarget->getPath(), $pngTarget->getPath());
    }

    public function testJpgAndJpegSourcesGetDistinctTargetsWithoutHash()
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('addHash')->willReturn(false);

        $targetImageFactory = $this->createTargetImageFactory($config);

        $jpgTarget = $targetImageFactory->create(new Image('/tmp/pub/example.jpg', '/example.jpg'), 'avif');
        $jpegTarget = $targetImageFactory->create(new Image('/tmp/pub/example.jpeg', '/example.jpeg'), 'avif');

        $this->assertSame('/tmp/pub/example.jpg.avif', $jpgTarget->getPath());
        $this->assertSame('/tmp/pub/example.jpeg.avif', $jpegTarget->getPath());
    }

    public function testSourcesWithSameBasenameGetDistinctTargetsWithHash()
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('addHash')->willReturn(true);

        $targetImageFactory = $this->createTargetImageFactory($config);

        $jpgTarget = $targetImageFactory->create(new Image('/tmp/pub/example.jpg', '/example.jpg'), 'webp');
        $pngTarget = $targetImageFactory->create(new Image('/tmp/pub/example.png', '/example.png'), 'webp');

        $this->assertSame('/tmp/pub/example-'.hash('crc32', '/tmp/pub/example.jpg').'.webp', $jpgTarget->getPath());
        $this->assertSame('/tmp/pub/example-'.hash('crc32', '/tmp/pub/example.png').'.webp', $pngTarget->getPath());
        $this->assertNotSame($jpgTarget->getPath(), $pngTarget->getPath());
    }

    private function createTargetImageFactory(Config $config): TargetImageFactory
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')
            ->willReturnCallback(fn (string $path) => new Image($path, '/'.basename($path)));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn('/tmp/pub');
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        return new TargetImageFactory($this->getMagentoMock(DirectoryList::class), $config, $imageFactory, $filesystem);
    }

    /**
     * @dataProvider provideCacheTargetPaths
     */
    #[DataProvider('provideCacheTargetPaths')]
    public function testGetWithCacheTargetDirectoryKeepsPubInFolderNames(string $parentDirectory, string $expectedPath)
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('getTargetDirectory')->willReturn(TargetDirectory::CACHE);
        $config->method('getCacheDirectoryPath')->willReturn('/tmp/pub/media/nextgenimages/');

        $directoryList = $this->getMagentoMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn('/tmp');

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->expects($this->once())
            ->method('createFromPath')
            ->with($this->equalTo($expectedPath))
            ->willReturnCallback(fn (string $path) => new Image($path, '/example.webp'));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn($parentDirectory);
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        $targetImageFactory = new TargetImageFactory($directoryList, $config, $imageFactory, $filesystem);
        $webpImage = $targetImageFactory->create(new Image($parentDirectory.'/example.jpg', '/example.jpg'), 'webp');
        $this->assertSame($expectedPath, $webpImage->getPath());
    }

    public function testGetWithCacheTargetDirectoryNormalizesTargetPath()
    {
        $targetImageFactory = $this->getCacheTargetImageFactory('/tmp/pub/media/catalog/../product');
        $webpImage = $targetImageFactory->create(
            new Image('/tmp/pub/media/catalog/../product/example.jpg', '/example.jpg'),
            'webp'
        );

        $this->assertSame('/tmp/pub/media/nextgenimages/media/product/example.jpg.webp', $webpImage->getPath());
    }

    public function testGetWithCacheTargetDirectoryRejectsTraversalOutsideCacheDirectory()
    {
        $targetImageFactory = $this->getCacheTargetImageFactory('/tmp/pub/media/../../../../etc', false);

        $this->expectException(FileSystemException::class);
        $targetImageFactory->create(new Image('/tmp/pub/media/../../../../etc/example.jpg', '/example.jpg'), 'webp');
    }

    private function getCacheTargetImageFactory(
        string $parentDirectory,
        bool $expectCreate = true
    ): TargetImageFactory {
        $config = $this->getMagentoMock(Config::class);
        $config->method('getTargetDirectory')->willReturn(TargetDirectory::CACHE);
        $config->method('getCacheDirectoryPath')->willReturn('/tmp/pub/media/nextgenimages/');

        $directoryList = $this->getMagentoMock(DirectoryList::class);
        $directoryList->method('getRoot')->willReturn('/tmp');

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->expects($expectCreate ? $this->once() : $this->never())
            ->method('createFromPath')
            ->willReturnCallback(fn (string $path) => new Image($path, '/example.webp'));

        $driver = $this->getMagentoMock(DriverInterface::class);
        $driver->method('getParentDirectory')->willReturn($parentDirectory);
        $writer = $this->getMagentoMock(WriteInterface::class);
        $writer->method('getDriver')->willReturn($driver);
        $filesystem = $this->getMagentoMock(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($writer);

        return new TargetImageFactory($directoryList, $config, $imageFactory, $filesystem);
    }

    public static function provideCacheTargetPaths(): array
    {
        return [
            'publications folder' => [
                '/tmp/pub/media/publications',
                '/tmp/pub/media/nextgenimages/media/publications/example.jpg.webp',
            ],
            'pub inside folder name' => [
                '/tmp/pub/media/catalog/pub/x',
                '/tmp/pub/media/nextgenimages/media/catalog/pub/x/example.jpg.webp',
            ],
            'root name repeated in path' => [
                '/tmp/pub/media/tmp/catalog',
                '/tmp/pub/media/nextgenimages/media/tmp/catalog/example.jpg.webp',
            ],
            'root as prefix of other folder' => [
                '/tmpfoo/pub/media',
                '/tmp/pub/media/nextgenimages/tmpfoo/pub/media/example.jpg.webp',
            ],
        ];
    }
}
