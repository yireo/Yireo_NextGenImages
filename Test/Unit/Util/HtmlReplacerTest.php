<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use Magento\Framework\View\Asset\File\NotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Yireo\NextGenImages\Block\Picture;
use Yireo\NextGenImages\Block\PictureFactory;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Convertor\ConvertorListing;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\DomUtils;
use Yireo\NextGenImages\Util\HtmlReplacer;
use Yireo\NextGenImages\Util\UrlConvertor;

class HtmlReplacerTest extends AbstractTestCase
{
    private array $collectedUrls = [];

    private array $picturedUrls = [];

    public function testReplaceWithNoImages()
    {
        $htmlReplacer = new HtmlReplacer(
            $this->getMagentoMock(UrlConvertor::class),
            $this->getMagentoMock(ImageCollector::class),
            $this->getMagentoMock(PictureFactory::class),
            $this->getMagentoMock(ImageFactory::class),
            $this->getMagentoMock(Config::class),
            $this->getMagentoMock(DomUtils::class)
        );

        $html = '<div><img src="/img/test.png"/></div>';
        $result = $htmlReplacer->replace($html);
        $this->assertEquals($html, $result);
    }

    /**
     * @param string $originalHtml
     * @param string $expectedHtml
     * @return void
     * @dataProvider getTestReplaceWithTestImageArguments
     */
    public function testReplaceWithTestImage(string $originalHtml, string $expectedHtml)
    {
        $urlConvertor = $this->getMagentoMock(UrlConvertor::class);
        $urlConvertor->method('isLocal')->willReturn(true);

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $images = [
            new Image('/tmp/pub/test.png', '/test.png'),
            new Image('/tmp/pub/test.webp', '/test.webp'),
        ];

        $imageCollector->method('collect')->willReturn($images);
        $imageCollector->method('collectFromImage')->willReturn($images);

        $block = $this->getMagentoMock(Picture::class);
        $block->method('toHtml')->willReturn('<DUMMYPICTURE/>');

        $pictureFactory = $this->getMagentoMock(PictureFactory::class);
        $pictureFactory->method('create')->willReturn($block);

        $imageFactory = $this->getMagentoMock(ImageFactory::class);

        $config = $this->getMagentoMock(Config::class);
        $config->method('convertCssBackgrounds')->willReturn(true);

        $htmlReplacer = new HtmlReplacer(
            $urlConvertor,
            $imageCollector,
            $pictureFactory,
            $imageFactory,
            $config,
            $this->getMagentoMock(DomUtils::class)
        );

        $actualHtml = $htmlReplacer->replace($originalHtml);
        $this->assertEquals($expectedHtml, $actualHtml);
    }

    public function getTestReplaceWithTestImageArguments(): array
    {
        return [
            [
                'foobar',
                'foobar',
            ],
            [
                '<p>foobar</p><p>foobar</p>',
                '<p>foobar</p><p>foobar</p>',
            ],
            [
                '<div><img src="/img/test.png"/></div>',
                '<div><img src="/img/test.png"/></div>'
            ],
            [
                '<div><img src="/img/test.png"/>FOOBAR</div>',
                '<div><img src="/img/test.png"/>FOOBAR</div>'
            ],
            [
                '<div><img :src="/img/test.png"/>FOOBAR</div>',
                '<div><img :src="/img/test.png"/>FOOBAR</div>'
            ],
            [
                '<div><img :data-src="/img/test.png"/>FOOBAR</div>',
                '<div><img :data-src="/img/test.png"/>FOOBAR</div>'
            ],
            [
                '<div><img src="data:image/gif;base64,foobar"/></div>',
                '<div><img src="data:image/gif;base64,foobar"/></div>'
            ],
            [
                '<div><img src="/img/test.png"/><img src="/img/test.png"/><img src="/img/test.png"/></div>',
                '<div><img src="/img/test.png"/><img src="/img/test.png"/><img src="/img/test.png"/></div>'
            ],
            [
                "<div><script>var imgElement = '<img src=\"...\" />';</script></div>",
                "<div><script>var imgElement = '<img src=\"...\" />';</script></div>",
            ],
            [
                '<div><div @click="fullscreen = false; $nextTick(() => calcPageSize())"><img src="/img/test.png"/></div></div>',
                '<div><div @click="fullscreen = false; $nextTick(() => calcPageSize())"><img src="/img/test.png"/></div></div>'
            ],
            [
                '<img src="test1.jpg">test<span>test</span><img src="test2.jpg">',
                '<img src="test1.jpg">test<span>test</span><img src="test2.jpg">',
            ],
        ];
    }

    /**
     * @dataProvider getTestReplaceMultipleImagesArguments
     */
    public function testReplaceMultipleImages(string $originalHtml, string $expectedHtml)
    {
        $this->assertEquals($expectedHtml, $this->getHtmlReplacerWithRealDom()->replace($originalHtml));
    }

    public function getTestReplaceMultipleImagesArguments(): array
    {
        return [
            'different images' => [
                '<div><img src="/a.jpg"><img src="/b.png"/><img src="/c.jpeg" alt="c"></div>',
                '<div><picture><img src="/a.jpg"></picture><picture><img src="/b.png"/></picture>'
                .'<picture><img src="/c.jpeg" alt="c"></picture></div>',
            ],
            'identical images' => [
                '<p><img src="/a.jpg"></p><p><img src="/a.jpg"></p><p><img src="/a.jpg"></p>',
                '<p><picture><img src="/a.jpg"></picture></p><p><picture><img src="/a.jpg"></picture></p>'
                .'<p><picture><img src="/a.jpg"></picture></p>',
            ],
            'ineligible images in between' => [
                '<img src="/a.jpg"><img src="data:image/png;base64,foo"><img src="http://remote/b.jpg">'
                .'<img src="/c.gif"><img src="/media/captcha/d.png"><img src="/skip.jpg"><img src="/e.jpg">',
                '<picture><img src="/a.jpg"></picture><img src="data:image/png;base64,foo">'
                .'<img src="http://remote/b.jpg"><img src="/c.gif"><img src="/media/captcha/d.png">'
                .'<img src="/skip.jpg"><picture><img src="/e.jpg"></picture>',
            ],
            'existing picture is left alone' => [
                '<picture><source srcset="/a.webp"><img src="/a.jpg"></picture><img src="/a.jpg">',
                '<picture><source srcset="/a.webp"><img src="/a.jpg"></picture><picture><img src="/a.jpg"></picture>',
            ],
            'srcset and src images' => [
                '<img srcset="/a.jpg 1x, /a2.jpg 2x" src="/a.jpg"><img src="/b.jpg">',
                '<picture><img srcset="/a.jpg 1x, /a2.jpg 2x" src="/a.jpg"></picture><picture><img src="/b.jpg"></picture>',
            ],
            'quoted greater-than characters' => [
                '<img src="/a.jpg" @click="() => a > b"><img src="/b.jpg" x-on:load=\'() => c\'>',
                '<picture><img src="/a.jpg" @click="() => a > b"></picture>'
                .'<picture><img src="/b.jpg" x-on:load=\'() => c\'></picture>',
            ],
            'image html inside script is left alone' => [
                "<img src=\"/a.jpg\"><script>var a = '<img src=\"/a.jpg\">';</script>",
                "<picture><img src=\"/a.jpg\"></picture><script>var a = '<img src=\"/a.jpg\">';</script>",
            ],
            'image html with closing tag inside script is left alone' => [
                "<script>var a = '<div></div><img src=\"/a.jpg\">';</script><img src=\"/b.jpg\">",
                "<script>var a = '<div></div><img src=\"/a.jpg\">';</script><picture><img src=\"/b.jpg\"></picture>",
            ],
            'image html inside textarea is left alone' => [
                '<textarea><img src="/a.jpg"></textarea><img src="/b.jpg">',
                '<textarea><img src="/a.jpg"></textarea><picture><img src="/b.jpg"></picture>',
            ],
            'image with skip attribute is left alone' => [
                '<img src="/a.jpg" data-nextgenimages-skip><img src="/b.jpg">',
                '<img src="/a.jpg" data-nextgenimages-skip><picture><img src="/b.jpg"></picture>',
            ],
            'identical image with skip attribute is left alone' => [
                '<img src="/a.jpg" data-nextgenimages-skip="1"><img src="/a.jpg">',
                '<img src="/a.jpg" data-nextgenimages-skip="1"><picture><img src="/a.jpg"></picture>',
            ],
            'srcset image with skip attribute is left alone' => [
                '<img srcset="/a.jpg 1x, /a2.jpg 2x" src="/a.jpg" DATA-NEXTGENIMAGES-SKIP>',
                '<img srcset="/a.jpg 1x, /a2.jpg 2x" src="/a.jpg" DATA-NEXTGENIMAGES-SKIP>',
            ],
            'alpine image with skip attribute is left alone' => [
                '<img :src="\'/a.jpg\'" data-nextgenimages-skip>',
                '<img :src="\'/a.jpg\'" data-nextgenimages-skip>',
            ],
            'skip attribute on other element is ignored' => [
                '<div data-nextgenimages-skip><img src="/a.jpg"></div>',
                '<div data-nextgenimages-skip><picture><img src="/a.jpg"></picture></div>',
            ],
            'skip attribute name inside other attribute value is ignored' => [
                '<img src="/a.jpg" alt="data-nextgenimages-skip">',
                '<picture><img src="/a.jpg" alt="data-nextgenimages-skip"></picture>',
            ],
        ];
    }

    public function testReplaceManyImagesInLargeHtml()
    {
        $imageCount = 500;
        $filler = str_repeat('<span class="filler">Lorem ipsum dolor sit amet</span>', 20);
        $originalHtml = '';
        $expectedHtml = '';
        for ($i = 0; $i < $imageCount; $i++) {
            $imageTag = '<img src="/media/catalog/product/'.($i % 50).'.jpg" alt="'.$i.'">';
            $originalHtml .= '<div>'.$imageTag.$filler.'</div>';
            $expectedHtml .= '<div><picture>'.$imageTag.'</picture>'.$filler.'</div>';
        }

        $start = microtime(true);
        $actualHtml = $this->getHtmlReplacerWithRealDom()->replace($originalHtml);
        $duration = microtime(true) - $start;

        $this->assertSame($imageCount, substr_count($actualHtml, '<picture>'));
        $this->assertStringNotContainsString('data-yireo-ngi-marker', $actualHtml);
        $this->assertStringNotContainsString('yireo_nextgenimages', $actualHtml);
        $this->assertEquals($expectedHtml, $actualHtml);
        $this->assertLessThan(5, $duration, 'Replacing many images in a large HTML document is too slow');
    }

    /**
     * @dataProvider providePageBuilderBackgroundImages
     */
    #[DataProvider('providePageBuilderBackgroundImages')]
    public function testPageBuilderMobileBackgroundImage(bool $convertCssBackgrounds, array $expectedUrls)
    {
        $html = self::getPageBuilderBannerHtml('', '');
        $expectedHtml = $html;
        if ($convertCssBackgrounds) {
            $expectedHtml = self::getPageBuilderBannerHtml(
                self::getPageBuilderImageSet('desktop'),
                self::getPageBuilderImageSet('mobile')
            );
        }

        $htmlReplacer = $this->getHtmlReplacerForCssBackgrounds($convertCssBackgrounds);

        $this->assertSame($expectedHtml, $htmlReplacer->replace($html));
        $this->assertSame($expectedUrls, $this->collectedUrls);
    }

    public static function providePageBuilderBackgroundImages(): array
    {
        return [
            'css backgrounds enabled' => [
                true,
                ['http://localhost/media/wysiwyg/desktop.jpg', 'http://localhost/media/wysiwyg/mobile.jpg'],
            ],
            'css backgrounds disabled' => [false, []],
        ];
    }

    public function testPageBuilderStyleElementWithoutBackgroundClassIsNotReplaced()
    {
        $html = '<style type="text/css">.background-image {background-image: url(/media/a.jpg);}'
            .'.banner-6750a1b2c3d4e {background-image: url(/media/a.jpg);}</style>';

        $this->assertSame($html, $this->getHtmlReplacerForCssBackgrounds()->replace($html));
    }

    private static function getPageBuilderImageSet(string $name): string
    {
        $url = 'http://localhost/media/wysiwyg/'.$name;

        return "; background-image: image-set(url('".$url.".avif') type('image/avif'), "
            ."url('".$url.".webp') type('image/webp'), url('".$url.".jpg') type('image/jpeg'))";
    }

    private static function getPageBuilderBannerHtml(string $desktopImageSet, string $mobileImageSet): string
    {
        $desktop = 'http://localhost/media/wysiwyg/desktop.jpg';
        $mobile = 'http://localhost/media/wysiwyg/mobile.jpg';

        return '<div data-content-type="banner" data-appearance="poster" data-element="main">'
            .'<div class="pagebuilder-banner-wrapper background-image-6750a1b2c3d4e" data-background-images="'
            .'{\&quot;desktop_image\&quot;:\&quot;'.$desktop.'\&quot;,\&quot;mobile_image\&quot;:\&quot;'.$mobile.'\&quot;}"'
            .' data-background-type="image" data-element="wrapper"></div>'
            .'<style type="text/css">.background-image-6750a1b2c3d4e {background-image: url('.$desktop.')'
            .$desktopImageSet.';}'
            .'@media only screen and (max-width: 768px) {.background-image-6750a1b2c3d4e '
            .'{background-image: url('.$mobile.')'.$mobileImageSet.';}}</style>'
            .'</div>';
    }

    /**
     * @dataProvider provideMalformedImageTags
     */
    #[DataProvider('provideMalformedImageTags')]
    public function testMalformedImageTagDoesNotSwallowFollowingHtml(string $imageTag, string $expectedHtml)
    {
        $script = '<script>var o = {"urlTemplate":"?price=<%- from %>-<%- to %>",\'a\':\'<%- count %>\'};</script>';
        $html = '<div class="category-image">'.$imageTag.'</div><div class="category-description">x</div>'.$script;

        $this->assertSame(
            '<div class="category-image">'.$expectedHtml.'</div><div class="category-description">x</div>'.$script,
            $this->getHtmlReplacerWithRealDom()->replace($html)
        );
    }

    public static function provideMalformedImageTags(): array
    {
        return [
            'issue 86 stray double quote' => [
                '<img src="/media/a.png" alt="Variety&#x20;Boxes" class="image" "/>',
                '<picture><img src="/media/a.png" alt="Variety&#x20;Boxes" class="image" "/></picture>',
            ],
            'stray single quote' => [
                '<img src=\'/media/a.png\' class=\'image\' \'/>',
                '<picture><img src=\'/media/a.png\' class=\'image\' \'/></picture>',
            ],
            'unquoted value with apostrophe' => [
                '<img src=/media/a.png alt=O\'Reilly>',
                '<picture><img src=/media/a.png alt=O\'Reilly></picture>',
            ],
            'spaces around equals sign' => [
                '<img src = "/media/a.png" alt = \'a > b\' />',
                '<picture><img src = "/media/a.png" alt = \'a > b\' /></picture>',
            ],
            'quoted less-than and greater-than characters' => [
                '<img src="/media/a.png" :class="{ \'a\': b < c }" @click="() => d > e">',
                '<picture><img src="/media/a.png" :class="{ \'a\': b < c }" @click="() => d > e"></picture>',
            ],
            'unclosed image tag is left alone' => [
                '<img src="/media/a.png" <b>bold</b>',
                '<img src="/media/a.png" <b>bold</b>',
            ],
        ];
    }

    /**
     * @dataProvider provideSafeImageTags
     */
    #[DataProvider('provideSafeImageTags')]
    public function testIsSafeImageTag(string $imageTag, bool $expected)
    {
        $method = new \ReflectionMethod(HtmlReplacer::class, 'isSafeImageTag');

        $this->assertSame($expected, $method->invoke($this->getHtmlReplacerWithRealDom(), $imageTag));
    }

    public static function provideSafeImageTags(): array
    {
        return [
            'plain tag' => ['<img src="/a.jpg">', true],
            'quoted less-than' => ['<img src="/a.jpg" alt="<3" x-show=\'a < b\'>', true],
            'markup outside quotes' => ['<img src="/a.jpg" "/></div><script>a = "<%- from %>', false],
            'nested tag' => ['<img src="/a.jpg" <b>', false],
        ];
    }

    public function testSrcSetWithInjectedDescriptorIsSkipped()
    {
        $html = '<div><img srcset="/media/a.jpg 1x&quot;&gt;&lt;svg onload=alert(1)&gt;" alt="a"></div>';

        $actualHtml = $this->getHtmlReplacerWithRealDom()->replace($html);

        $this->assertSame($html, $actualHtml);
        $this->assertSame([], $this->collectedUrls);
    }

    /**
     * @dataProvider provideAlreadyConvertedImageUrls
     */
    #[DataProvider('provideAlreadyConvertedImageUrls')]
    public function testAlreadyConvertedImageIsSkipped(string $url)
    {
        $html = '<div><img src="'.$url.'" alt="a"></div>';

        $this->assertSame($html, $this->getHtmlReplacerWithRealDom()->replace($html));
        $this->assertSame([], $this->collectedUrls);
    }

    public static function provideAlreadyConvertedImageUrls(): array
    {
        return [
            'webp target without hash' => ['/media/photo.jpg.webp'],
            'avif target without hash' => ['/media/photo.png.avif'],
            'webp target with query' => ['/media/photo.jpeg.webp?width=320'],
            'folder with jpg in its name' => ['/media/photo.jpg/image.webp'],
        ];
    }

    /**
     * @dataProvider provideConvertibleImageUrls
     */
    #[DataProvider('provideConvertibleImageUrls')]
    public function testConvertibleImageIsReplaced(string $url)
    {
        $html = '<img src="'.$url.'" alt="a">';

        $this->assertSame('<picture>'.$html.'</picture>', $this->getHtmlReplacerWithRealDom()->replace($html));
    }

    public static function provideConvertibleImageUrls(): array
    {
        return [
            'jpg' => ['/media/photo.jpg'],
            'uppercase png' => ['/media/photo.PNG'],
            'jpeg with query' => ['/media/photo.jpeg?width=320&amp;height=320'],
            'jpg with fragment' => ['/media/photo.jpg#main'],
            'alpine string expression' => ["'/media/photo.jpg'"],
        ];
    }

    /**
     * @dataProvider provideSrcSets
     */
    #[DataProvider('provideSrcSets')]
    public function testSrcSetDescriptors(string $srcSet, array $expectedUrls)
    {
        $html = '<img srcset="'.$srcSet.'" alt="a">';

        $actualHtml = $this->getHtmlReplacerWithRealDom()->replace($html);

        $this->assertSame('<picture>'.$html.'</picture>', $actualHtml);
        $this->assertSame([$expectedUrls], $this->collectedUrls);
    }

    public static function provideSrcSets(): array
    {
        return [
            'valid descriptors' => [
                '/a.jpg 1x, /b.jpg 1.5x, /c.jpg 480w',
                ['1x' => '/a.jpg', '1.5x' => '/b.jpg', '480w' => '/c.jpg'],
            ],
            'without descriptor' => [
                '/a.jpg, /b.jpg 2x',
                [0 => '/a.jpg', '2x' => '/b.jpg'],
            ],
            'other whitespace' => [
                "  /a.jpg\t1x ,\n/b.jpg   2x  ",
                ['1x' => '/a.jpg', '2x' => '/b.jpg'],
            ],
            'invalid descriptors are dropped' => [
                '/a.jpg 1x, /b.jpg 2x&quot;&gt;&lt;svg onload=alert(1)&gt;, /c.jpg 3y, /d.jpg x, /e.jpg 4x',
                ['1x' => '/a.jpg', '4x' => '/e.jpg'],
            ],
            'decimal densities' => [
                '/a.jpg 480w, /b.jpg 1.5x, /c.jpg .75x',
                ['480w' => '/a.jpg', '1.5x' => '/b.jpg', '.75x' => '/c.jpg'],
            ],
            'invalid decimal and exponent descriptors are dropped' => [
                '/a.jpg 1x, /b.jpg 1.5w, /c.jpg 2e0x, /d.jpg 1x&quot;, /e.jpg 1.x',
                ['1x' => '/a.jpg'],
            ],
        ];
    }

    public function testSrcSetUsesSameBaseImageForCollectionAndPicture()
    {
        $html = '<img srcset="/a.jpg 2x, /b.jpg" alt="a">';

        $actualHtml = $this->getHtmlReplacerWithRealDom()->replace($html);

        $this->assertSame('<picture>'.$html.'</picture>', $actualHtml);
        $this->assertSame([['2x' => '/a.jpg', 0 => '/b.jpg']], $this->collectedUrls);
        $this->assertSame(['/a.jpg'], $this->picturedUrls);
    }

    public function testImageIsKeptWhenBaseImageLookupFails()
    {
        $html = '<img srcset="/missing.jpg 1x, /b.jpg 2x" alt="a"><img src="/missing.jpg"><img src="/c.jpg">';

        $this->assertSame(
            '<img srcset="/missing.jpg 1x, /b.jpg 2x" alt="a"><img src="/missing.jpg"><picture><img src="/c.jpg"></picture>',
            $this->getHtmlReplacerWithRealDom()->replace($html)
        );
        $this->assertSame(['/c.jpg'], $this->picturedUrls);
    }

    public function testUppercaseImageTagIsReplaced()
    {
        $html = '<div><IMG SRC="/a.jpg" ALT="a"><Img src="/b.jpg"></div>';

        $this->assertSame(
            '<div><picture><IMG SRC="/a.jpg" ALT="a"></picture><picture><Img src="/b.jpg"></picture></div>',
            $this->getHtmlReplacerWithRealDom()->replace($html)
        );
    }

    public function testUppercaseImageTagWithoutAttributeSpacingIsReplaced()
    {
        $html = "<div><IMG\tSRC=\"/a.jpg\"><IMG\nsrc=\"/b.jpg\"/></div>";

        $this->assertSame(
            "<div><picture><IMG\tSRC=\"/a.jpg\"></picture><picture><IMG\nsrc=\"/b.jpg\"/></picture></div>",
            $this->getHtmlReplacerWithRealDom()->replace($html)
        );
    }

    /**
     * @dataProvider provideImageTagLookalikes
     */
    #[DataProvider('provideImageTagLookalikes')]
    public function testImageTagLookalikesAreNotMarked(string $html)
    {
        $htmlReplacer = $this->getHtmlReplacerWithRealDom();
        $method = new \ReflectionMethod(HtmlReplacer::class, 'addImageMarkersToHtml');

        $this->assertSame($html, $method->invoke($htmlReplacer, $html));
        $this->assertSame($html, $htmlReplacer->replace($html));
        $this->assertSame([], $this->collectedUrls);
    }

    public static function provideImageTagLookalikes(): array
    {
        return [
            'custom element with img prefix' => ['<img-preview src="/a.jpg"></img-preview>'],
            'uppercase custom element' => ['<IMG-PREVIEW src="/a.jpg"></IMG-PREVIEW>'],
            'uppercase tag with img prefix' => ['<IMGX src="/a.jpg">'],
            'lowercase tag with img prefix' => ['<imgfoo src="/a.jpg">'],
        ];
    }

    public function testExistingMarkerAttributesArePreserved()
    {
        $html = '<img data-marker="1" src="/a.jpg"><img src="/b.jpg" data-yireo-ngi-marker="foo-1">';

        $this->assertSame(
            '<picture><img data-marker="1" src="/a.jpg"></picture>'
            .'<picture><img src="/b.jpg" data-yireo-ngi-marker="foo-1"></picture>',
            $this->getHtmlReplacerWithRealDom()->replace($html)
        );
    }

    public function testMarkerWithRegexCharacters()
    {
        $htmlReplacer = $this->getHtmlReplacerWithRealDom();
        $markerPrefix = new ReflectionProperty(HtmlReplacer::class, 'markerPrefix');
        $markerPrefix->setValue($htmlReplacer, 'a.b+(c)/[d]');

        $html = '<img src="/a.jpg"><img src="/b.jpg">';

        $this->assertSame(
            '<picture><img src="/a.jpg"></picture><picture><img src="/b.jpg"></picture>',
            $htmlReplacer->replace($html)
        );
    }

    public function testMarkerPrefixIsRandom()
    {
        $markerPrefix = new ReflectionProperty(HtmlReplacer::class, 'markerPrefix');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}$/', $markerPrefix->getValue($this->getHtmlReplacerWithRealDom()));
        $this->assertNotSame(
            $markerPrefix->getValue($this->getHtmlReplacerWithRealDom()),
            $markerPrefix->getValue($this->getHtmlReplacerWithRealDom())
        );
    }

    public function testOriginalHtmlIsReturnedOnRegexFailure()
    {
        $backtrackLimit = ini_get('pcre.backtrack_limit');
        $jit = ini_get('pcre.jit');
        ini_set('pcre.jit', '0');
        ini_set('pcre.backtrack_limit', '1');

        try {
            $html = '<div><img src="/a.jpg" alt="'.str_repeat('a', 1000).'"></div>';
            $actualHtml = $this->getHtmlReplacerWithRealDom()->replace($html);
        } finally {
            ini_set('pcre.backtrack_limit', (string)$backtrackLimit);
            ini_set('pcre.jit', (string)$jit);
        }

        $this->assertSame($html, $actualHtml);
    }

    /**
     * @dataProvider provideCssBackgroundReplacements
     */
    #[DataProvider('provideCssBackgroundReplacements')]
    public function testCssBackgroundIsReplacedWithImageSet(string $html, string $expectedHtml)
    {
        $this->assertSame($expectedHtml, $this->getHtmlReplacerForCssBackgrounds()->replace($html));
    }

    public static function provideCssBackgroundReplacements(): array
    {
        $jpgImageSet = "image-set(url('/media/a.avif') type('image/avif'), "
            ."url('/media/a.webp') type('image/webp'), url('/media/a.jpg') type('image/jpeg'))";

        return [
            'relative url' => [
                '<div style="background-image: url(/media/a.jpg);"></div>',
                '<div style="background-image: url(/media/a.jpg); background-image: '.$jpgImageSet.';"></div>',
            ],
            'commas in a single-layer shorthand color' => [
                '<div style="background: rgb(0, 0, 0) url(/media/a.jpg)"></div>',
                '<div style="background: rgb(0, 0, 0) url(/media/a.jpg); background-image: '.$jpgImageSet.'"></div>',
            ],
            'quoted url without trailing semicolon' => [
                '<div class="x" style="background-image:url(\'/media/a.jpg\')">x</div>',
                '<div class="x" style="background-image:url(\'/media/a.jpg\'); background-image: '.$jpgImageSet.'">x</div>',
            ],
            'shorthand in single quoted attribute' => [
                '<div style=\'color: red; background: #fff url("http://localhost/media/b.png") no-repeat;\'></div>',
                '<div style=\'color: red; background: #fff url("http://localhost/media/b.png") no-repeat; '
                .'background-image: image-set(url("http://localhost/media/b.avif") type("image/avif"), '
                .'url("http://localhost/media/b.webp") type("image/webp"), '
                .'url("http://localhost/media/b.png") type("image/png"));\'></div>',
            ],
            'important' => [
                '<div style="background-image: url(/media/a.jpg) !important"></div>',
                '<div style="background-image: url(/media/a.jpg) !important; background-image: '.$jpgImageSet
                .' !important"></div>',
            ],
            'uppercase' => [
                '<DIV STYLE="BACKGROUND-IMAGE: URL(/media/a.jpg)"></DIV>',
                '<DIV STYLE="BACKGROUND-IMAGE: URL(/media/a.jpg); background-image: '.$jpgImageSet.'"></DIV>',
            ],
            'style after attribute containing a style lookalike' => [
                '<div title="style=\'background: url(/media/a.jpg)\'" hidden style="background: url(/media/a.jpg)"></div>',
                '<div title="style=\'background: url(/media/a.jpg)\'" hidden style="background: url(/media/a.jpg); '
                .'background-image: '.$jpgImageSet.'"></div>',
            ],
        ];
    }

    /**
     * @dataProvider provideUnchangedCssBackgrounds
     */
    #[DataProvider('provideUnchangedCssBackgrounds')]
    public function testCssBackgroundIsNotReplaced(string $html)
    {
        $this->assertSame($html, $this->getHtmlReplacerForCssBackgrounds()->replace($html));
    }

    public static function provideUnchangedCssBackgrounds(): array
    {
        return [
            'script' => ['<script>var s = \'<div style="background: url(/media/a.jpg)">\';</script>'],
            'style element' => ['<style>.a { background: url(/media/a.jpg); }</style>'],
            'comment' => ['<!-- <div style="background: url(/media/a.jpg)"></div> -->'],
            'textarea' => ['<textarea><div style="background: url(/media/a.jpg)"></div></textarea>'],
            'text' => ['<p>background: url(/media/a.jpg)</p>'],
            'other attribute' => ['<div data-style="background: url(/media/a.jpg)"></div>'],
            'alpine binding' => ['<div :style="\'background: url(/media/a.jpg)\'"></div>'],
            'unquoted style' => ['<div style=background:url(/media/a.jpg)></div>'],
            'remote url' => ['<div style="background: url(http://remote/a.jpg)"></div>'],
            'scheme' => ['<div style="background: url(javascript:a.jpg)"></div>'],
            'query string' => ['<div style="background: url(/media/a.jpg?x=1)"></div>'],
            'quote in url' => ['<div style="background: url(\'/media/a\\\'.jpg\')"></div>'],
            'entity in url' => ['<div style="background: url(&quot;/media/a.jpg&quot;)"></div>'],
            'missing file' => ['<div style="background: url(/media/missing.jpg)"></div>'],
            'no converted images' => ['<div style="background: url(/media/skip.jpg)"></div>'],
            'unsupported extension' => ['<div style="background: url(/media/a.gif)"></div>'],
            'multiple backgrounds' => ['<div style="background: url(/media/a.jpg), url(/media/b.jpg)"></div>'],
            'existing image-set' => [
                '<div style="background: url(/media/a.jpg); background-image: image-set(url(/media/a.jpg) 1x)"></div>',
            ],
            'background color' => ['<div style="background-color: red"></div>'],
            'vendor prefixed property' => ['<div style="-x-background: url(/media/a.jpg)"></div>'],
            'unsafe converted url' => ['<div style="background: url(/media/unsafe.jpg)"></div>'],
            'already converted url' => ['<div style="background: url(/media/a.jpg.webp)"></div>'],
        ];
    }

    public function testGradientBackgroundKeepsBothLayersWithoutCollectingImages(): void
    {
        $html = '<div style="background-image: linear-gradient(transparent, black), url(/media/a.jpg)"></div>';

        $this->assertSame($html, $this->getHtmlReplacerForCssBackgrounds()->replace($html));
        $this->assertSame([], $this->collectedUrls);
    }

    public function testCssBackgroundReplacementIsIdempotent()
    {
        $htmlReplacer = $this->getHtmlReplacerForCssBackgrounds();
        $html = $htmlReplacer->replace('<div style="background: url(/media/a.jpg)"></div>');

        $this->assertSame($html, $htmlReplacer->replace($html));
    }

    public function testCssBackgroundImageIsConvertedOncePerUrl()
    {
        $htmlReplacer = $this->getHtmlReplacerForCssBackgrounds();
        $htmlReplacer->replace(str_repeat('<div style="background: url(/media/a.jpg)"></div>', 3));
        $htmlReplacer->replace('<span style="background: url(/media/a.jpg)"></span>');

        $this->assertSame(['/media/a.jpg'], $this->collectedUrls);
    }

    public function testCssBackgroundDoesNotTouchSameUrlElsewhere()
    {
        $html = '<div style="background: url(/media/a.jpg)">'
            .'<img src="/media/a.jpg"/>'
            .'<a data-image="/media/a.jpg" href="/media/a.jpg">x</a>'
            .'</div>';

        $actualHtml = $this->getHtmlReplacerForCssBackgrounds()->replace($html);

        $this->assertStringContainsString('<picture><img src="/media/a.jpg"/></picture>', $actualHtml);
        $this->assertStringContainsString('<a data-image="/media/a.jpg" href="/media/a.jpg">x</a>', $actualHtml);
        $this->assertStringContainsString("url('/media/a.webp') type('image/webp')", $actualHtml);
    }

    public function testCssBackgroundIsSkippedWhenDisabled()
    {
        $html = '<div style="background: url(/media/a.jpg)"></div>';

        $this->assertSame($html, $this->getHtmlReplacerForCssBackgrounds(false)->replace($html));
        $this->assertSame([], $this->collectedUrls);
    }

    private function getHtmlReplacerForCssBackgrounds(bool $enabled = true): HtmlReplacer
    {
        $urlConvertor = $this->getMagentoMock(UrlConvertor::class);
        $urlConvertor->method('isLocal')->willReturnCallback(function (string $url) {
            return str_starts_with($url, '/') || str_starts_with($url, 'http://localhost/');
        });

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromUrl')->willReturnCallback(function ($url) {
            $url = is_array($url) ? (string)reset($url) : $url;
            $this->collectedUrls[] = $url;
            if (str_contains($url, 'missing')) {
                throw new NotFoundException('missing');
            }

            return new Image('/tmp/pub'.$url, $url);
        });

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collectFromImage')->willReturnCallback(function (Image $image) {
            $url = $image->getUrl();
            if (str_contains($url, 'skip')) {
                return [];
            }

            if (str_contains($url, 'unsafe')) {
                return [new Image('/tmp/pub/x.webp', "/media/x'.webp")];
            }

            $images = [];
            foreach (['avif', 'webp'] as $extension) {
                $targetUrl = (string)preg_replace('/\.(jpg|png)$/', '.'.$extension, $url);
                $images[] = new Image('/tmp/pub/x.'.$extension, $targetUrl);
            }

            return $images;
        });

        $pictureFactory = $this->getMagentoMock(PictureFactory::class);
        $pictureFactory->method('create')->willReturnCallback(
            function (Image $image, $images, string $imageHtml) {
                $block = $this->getMagentoMock(Picture::class);
                $block->method('toHtml')->willReturn('<picture>'.$imageHtml.'</picture>');

                return $block;
            }
        );

        $config = $this->getMagentoMock(Config::class);
        $config->method('convertCssBackgrounds')->willReturn($enabled);

        return new HtmlReplacer(
            $urlConvertor,
            $imageCollector,
            $pictureFactory,
            $imageFactory,
            $config,
            new DomUtils()
        );
    }

    private function getHtmlReplacerWithRealDom(): HtmlReplacer
    {
        $urlConvertor = $this->getMagentoMock(UrlConvertor::class);
        $urlConvertor->method('isLocal')->willReturnCallback(function (string $url) {
            return !str_starts_with($url, 'http://remote');
        });

        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromUrl')->willReturnCallback(function ($urls) {
            $this->collectedUrls[] = $urls;
            $urls = is_array($urls) ? $urls : [$urls];
            foreach ($urls as $url) {
                if (str_contains($url, 'missing')) {
                    throw new NotFoundException('missing');
                }
            }

            return new Image('/tmp/pub'.reset($urls), (string)reset($urls), implode(',', $urls));
        });

        $imageCollector = $this->getMagentoMock(ImageCollector::class);
        $imageCollector->method('collectFromImage')->willReturnCallback(function (Image $image) {
            if (str_contains((string)$image->getSrcSet(), 'skip')) {
                return [];
            }

            return [new Image('/tmp/pub/test.webp', '/test.webp')];
        });

        $pictureFactory = $this->getMagentoMock(PictureFactory::class);
        $pictureFactory->method('create')->willReturnCallback(
            function (Image $image, $images, string $imageHtml) {
                $this->picturedUrls[] = $image->getUrl();
                $block = $this->getMagentoMock(Picture::class);
                $block->method('toHtml')->willReturn('<picture>'.$imageHtml.'</picture>');

                return $block;
            }
        );

        $config = $this->getMagentoMock(Config::class);
        $config->method('convertCssBackgrounds')->willReturn(false);

        return new HtmlReplacer(
            $urlConvertor,
            $imageCollector,
            $pictureFactory,
            $imageFactory,
            $config,
            new DomUtils()
        );
    }
}
