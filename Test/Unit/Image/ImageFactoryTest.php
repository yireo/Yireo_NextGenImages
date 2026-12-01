<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Image;

use Magento\Framework\ObjectManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Util\UrlConvertor;

class ImageFactoryTest extends TestCase
{
    public function testCreateFromPath()
    {
        $urlConvertor = $this->getUrlConvertor();
        $objectManager = $this->getObjectManager();
        $objectManager->method('create')->willReturn(new Image('/tmp/pub/foo/bar.jpg', '/foo/bar.jpg'));

        $imageFactory = new ImageFactory($objectManager, $urlConvertor);
        $image = $imageFactory->createFromPath('/tmp/pub/foo/bar.jpg');

        $this->assertInstanceOf(Image::class, $image);
        $this->assertEquals('/tmp/pub/foo/bar.jpg', $image->getPath());
    }

    public function testCreateFromUrl()
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->method('getFilenameFromUrl')->willReturn('/tmp/pub/foo/bar.jpg');
        $urlConvertor->method('getUrlFromFilename')->willReturn('/foo/bar.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->method('create')->willReturn(new Image('/tmp/pub/foo/bar.jpg', '/foo/bar.jpg'));

        $imageFactory = new ImageFactory($objectManager, $urlConvertor);
        $image = $imageFactory->createFromUrl('/foo/bar.jpg');

        $this->assertInstanceOf(Image::class, $image);
        $this->assertEquals('/tmp/pub/foo/bar.jpg', $image->getPath());
        $this->assertEquals('/foo/bar.jpg', $image->getUrl());
    }

    public function testCreateFromUrlWithMultipleUrls()
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->method('getFilenameFromUrl')->willReturn('/tmp/pub/foo/bar.jpg');
        $urlConvertor->method('getUrlFromFilename')->willReturn('/foo/bar.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->method('create')->willReturn(
            new Image('/tmp/pub/foo/bar.jpg', '/foo/bar.jpg', '/foo/bar.jpg,/baz/qux.jpg 500w')
        );

        $imageFactory = new ImageFactory($objectManager, $urlConvertor);
        $image = $imageFactory->createFromUrl(['/foo/bar.jpg', '500w' => '/baz/qux.jpg']);

        $this->assertInstanceOf(Image::class, $image);
        $this->assertEquals('/tmp/pub/foo/bar.jpg', $image->getPath());
        $this->assertEquals('/foo/bar.jpg', $image->getUrl());
        $this->assertEquals('/foo/bar.jpg,/baz/qux.jpg 500w', $image->getSrcSet());
    }

    public function testCreateFromUrlWithStringKeys()
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->method('getFilenameFromUrl')->willReturn('/tmp/pub/img1.png');
        $urlConvertor->method('getUrlFromFilename')->willReturn('http://cdn.site.com/img1.png');
        $objectManager = $this->getObjectManager();
        $objectManager->method('create')->willReturn(
            new Image('/tmp/pub/img1.png', 'http://cdn.site.com/img1.png', 'http://cdn.site.com/img1.png 480w,http://cdn.site.com/img2.png 768w')
        );

        $imageFactory = new ImageFactory($objectManager, $urlConvertor);
        $image = $imageFactory->createFromUrl([
            '480w' => 'http://cdn.site.com/img1.png',
            '768w' => 'http://cdn.site.com/img2.png'
        ]);

        $this->assertInstanceOf(Image::class, $image);
        $this->assertEquals('/tmp/pub/img1.png', $image->getPath());
        $this->assertEquals('http://cdn.site.com/img1.png', $image->getUrl());
        $this->assertEquals('http://cdn.site.com/img1.png 480w,http://cdn.site.com/img2.png 768w', $image->getSrcSet());
    }

    /**
     * @dataProvider provideSrcSetUrls
     */
    #[DataProvider('provideSrcSetUrls')]
    public function testSrcSetKeysAreFiltered(array $urls, string $expectedSrcSet)
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->method('getFilenameFromUrl')->willReturn('/tmp/pub/a.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->expects($this->once())
            ->method('create')
            ->with(Image::class, $this->callback(function (array $arguments) use ($expectedSrcSet) {
                $this->assertSame($expectedSrcSet, $arguments['srcSet']);
                return true;
            }))
            ->willReturn(new Image('/tmp/pub/a.jpg', '/a.jpg'));

        (new ImageFactory($objectManager, $urlConvertor))->createFromUrl($urls);
    }

    public static function provideSrcSetUrls(): array
    {
        return [
            'valid keys' => [
                ['/a.jpg', '1.5x' => '/b.jpg', '480w' => '/c.jpg'],
                '/a.jpg,/b.jpg 1.5x,/c.jpg 480w',
            ],
            'invalid keys' => [
                [
                    '1x' => '/a.jpg',
                    '2x"><svg onload=alert(1)>' => '/b.jpg',
                    '3y' => '/c.jpg',
                    'x' => '/d.jpg',
                    '1x 2x' => '/e.jpg',
                    '4x' => '/f.jpg',
                ],
                '/a.jpg 1x,/f.jpg 4x',
            ],
            'decimal densities' => [
                ['480w' => '/a.jpg', '1.5x' => '/b.jpg', '.75x' => '/c.jpg'],
                '/a.jpg 480w,/b.jpg 1.5x,/c.jpg .75x',
            ],
            'invalid decimal and exponent descriptors' => [
                [
                    '1x' => '/a.jpg',
                    '1.5w' => '/b.jpg',
                    '2e0x' => '/c.jpg',
                    '1x"' => '/d.jpg',
                    "2x\n" => '/e.jpg',
                    '1.x' => '/f.jpg',
                ],
                '/a.jpg 1x',
            ],
        ];
    }

    public function testCreateFromUrlPreservesQuery()
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->expects($this->once())
            ->method('getFilenameFromUrl')
            ->with('http://example.com/media/catalog/product/a.jpg')
            ->willReturn('/tmp/pub/media/catalog/product/a.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->expects($this->once())
            ->method('create')
            ->with(Image::class, $this->callback(function (array $arguments) {
                $this->assertSame('/tmp/pub/media/catalog/product/a.jpg', $arguments['path']);
                $this->assertSame('http://example.com/media/catalog/product/a.jpg', $arguments['url']);
                $this->assertSame('width=320&height=320&store=default&image-type=small_image', $arguments['query']);
                return true;
            }))
            ->willReturnCallback(fn (string $class, array $arguments) => new Image(...$arguments));

        $image = (new ImageFactory($objectManager, $urlConvertor))->createFromUrl(
            'http://example.com/media/catalog/product/a.jpg?width=320&height=320&store=default&image-type=small_image'
        );

        $this->assertSame(
            'http://example.com/media/catalog/product/a.jpg?width=320&height=320&store=default&image-type=small_image',
            $image->getUrl()
        );
    }

    /**
     * @dataProvider provideQueryUrls
     */
    #[DataProvider('provideQueryUrls')]
    public function testQueryIsValidated(string $url, string $expectedQuery, string $expectedSrcSet)
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->expects($this->once())
            ->method('getFilenameFromUrl')
            ->with('/a.jpg')
            ->willReturn('/tmp/pub/a.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->expects($this->once())
            ->method('create')
            ->with(Image::class, $this->callback(function (array $arguments) use ($expectedQuery, $expectedSrcSet) {
                $this->assertSame('/a.jpg', $arguments['url']);
                $this->assertSame($expectedQuery, $arguments['query']);
                $this->assertSame($expectedSrcSet, $arguments['srcSet']);
                return true;
            }))
            ->willReturn(new Image('/tmp/pub/a.jpg', '/a.jpg'));

        (new ImageFactory($objectManager, $urlConvertor))->createFromUrl([$url]);
    }

    public static function provideQueryUrls(): array
    {
        return [
            'no query' => ['/a.jpg', '', '/a.jpg'],
            'empty query' => ['/a.jpg?', '', '/a.jpg'],
            'resize query' => ['/a.jpg?width=320&height=320', 'width=320&height=320', '/a.jpg?width=320&height=320'],
            'fragment is dropped' => ['/a.jpg?v=1#foo', 'v=1', '/a.jpg?v=1'],
            'comma is rejected' => ['/a.jpg?w=1,2', '', '/a.jpg'],
            'quote is rejected' => ['/a.jpg?w="><svg>', '', '/a.jpg'],
            'space is rejected' => ['/a.jpg?w=1 2x', '', '/a.jpg'],
        ];
    }

    public function testSrcSetPreservesQueryPerEntry()
    {
        $urlConvertor = $this->getUrlConvertor();
        $urlConvertor->method('getFilenameFromUrl')->willReturn('/tmp/pub/a.jpg');
        $objectManager = $this->getObjectManager();
        $objectManager->expects($this->once())
            ->method('create')
            ->with(Image::class, $this->callback(function (array $arguments) {
                $this->assertSame('/a.jpg?width=320 1x,/a.jpg?width=640 2x', $arguments['srcSet']);
                $this->assertSame('width=320', $arguments['query']);
                return true;
            }))
            ->willReturn(new Image('/tmp/pub/a.jpg', '/a.jpg'));

        (new ImageFactory($objectManager, $urlConvertor))->createFromUrl([
            '1x' => '/a.jpg?width=320',
            '2x' => '/a.jpg?width=640',
        ]);
    }

    private function getObjectManager(): MockObject
    {
        return $this->getMockBuilder(ObjectManagerInterface::class)
            ->disableOriginalConstructor()
            ->getMock();
    }

    private function getUrlConvertor(): MockObject
    {
        return $this->getMockBuilder(UrlConvertor::class)
            ->disableOriginalConstructor()
            ->getMock();
    }
}
