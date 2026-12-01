<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Image;

use GdImage;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Test\Util\ImageGenerator;
use Yireo\NextGenImages\Util\UrlConvertor;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class ImageTest extends AbstractTestCase
{
    public function testGetPath()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg');
        $this->assertEquals('/tmp/pub/foobar.jpg', $image->getPath());
    }

    public function testGetUrl()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg');
        $this->assertEquals('/media/foobar.jpg', $image->getUrl());
    }

    public function testGetSrcSet()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg', '/foo/bar.jpg,/baz/qux.jpg 500w');
        $this->assertEquals('/foo/bar.jpg,/baz/qux.jpg 500w', $image->getSrcSet());
    }

    public function testGetMimetype()
    {
        $image = new Image('/tmp/pub/foobar.gif', 'foobar.gif');
        $this->assertEquals('image/gif', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.GIF', 'foobar.GIF');
        $this->assertEquals('image/gif', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.GIF', 'foobar.GIF');
        $this->assertEquals('image/gif', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.jpg', 'foobar.jpg');
        $this->assertEquals('image/jpeg', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.jpeg', 'foobar.jpeg');
        $this->assertEquals('image/jpeg', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.JPEG', 'foobar.JPEG');
        $this->assertEquals('image/jpeg', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.webp', 'foobar.webp');
        $this->assertEquals('image/webp', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.WEBP', 'foobar.WEBP');
        $this->assertEquals('image/webp', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.avif', 'foobar.avif');
        $this->assertEquals('image/avif', $image->getMimetype());
        $this->assertEquals('avif', $image->getCode());

        $image = new Image('/tmp/pub/foobar.AVIF', 'foobar.AVIF');
        $this->assertEquals('image/avif', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.v', 'foobar.v');
        $this->assertEquals('image/png', $image->getMimetype());

        $image = new Image('/tmp/pub/foobar.PNG', 'foobar.PNG');
        $this->assertEquals('image/png', $image->getMimetype());
    }

    public function testToStringReturnsUrl()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg');
        $this->assertSame('/media/foobar.jpg', (string)$image);
    }

    public function testGetUrlWithQuery()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg', null, 'width=320&height=320');
        $this->assertSame('/media/foobar.jpg?width=320&height=320', $image->getUrl());
        $this->assertSame('width=320&height=320', $image->getQuery());
        $this->assertSame('/tmp/pub/foobar.jpg', $image->getPath());

        $image->setQuery('');
        $this->assertSame('/media/foobar.jpg', $image->getUrl());
    }

    public function testSetSrcSet()
    {
        $image = new Image('/tmp/pub/foobar.jpg', '/media/foobar.jpg');
        $this->assertNull($image->getSrcSet());

        $image->setSrcSet('/media/foobar.jpg 1x');
        $this->assertSame('/media/foobar.jpg 1x', $image->getSrcSet());
    }

    public function testGetCodeOnlyMatchesExtension()
    {
        $this->assertSame('png', (new Image('/tmp/pub/jpg/foobar', 'foobar'))->getCode());
        $this->assertSame('jpeg', (new Image('/tmp/pub/foobar.png.jpg', 'foobar.png.jpg'))->getCode());
        $this->assertSame('png', (new Image('/tmp/pub/foobar.webp.png', 'foobar.webp.png'))->getCode());
    }

    public function testGetGdImageWithMissingFile()
    {
        $image = new Image('/tmp/does-not-exist-'.uniqid().'.jpg', '/media/foobar.jpg');
        $this->assertNull($image->getGdImage());
    }

    public function testGetGdImageWithPng()
    {
        $path = sys_get_temp_dir().'/ngi-image-test-'.uniqid().'.png';
        file_put_contents($path, (new ImageGenerator())->getWhiteOnePixelImage());

        try {
            $this->assertInstanceOf(GdImage::class, (new Image($path, '/media/foobar.png'))->getGdImage());
        } finally {
            unlink($path);
        }
    }

    public function testGetGdImageWithJpeg()
    {
        $path = sys_get_temp_dir().'/ngi-image-test-'.uniqid().'.jpg';
        imagejpeg(imagecreatetruecolor(1, 1), $path);

        try {
            $this->assertInstanceOf(GdImage::class, (new Image($path, '/media/foobar.jpg'))->getGdImage());
        } finally {
            unlink($path);
        }
    }

    public function testGetGdImageWithUnsupportedExtension()
    {
        $path = sys_get_temp_dir().'/ngi-image-test-'.uniqid().'.gif';
        file_put_contents($path, 'GIF89a');

        try {
            $this->assertNull((new Image($path, '/media/foobar.gif'))->getGdImage());
        } finally {
            unlink($path);
        }
    }
}
