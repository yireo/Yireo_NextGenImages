<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Util;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Asset\File\NotFoundException;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Util\UrlConvertor;

class UrlConvertorTest extends AbstractTestCase
{
    private ?string $tmpFolder = null;

    protected function tearDown(): void
    {
        if ($this->tmpFolder !== null) {
            @unlink($this->tmpFolder.'/release/pub/media');
            @rmdir($this->tmpFolder.'/release/pub');
            @rmdir($this->tmpFolder.'/release');
            @rmdir($this->tmpFolder.'/shared/media');
            @rmdir($this->tmpFolder.'/shared');
            @rmdir($this->tmpFolder);
            $this->tmpFolder = null;
        }

        parent::tearDown();
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store web/unsecure/base_url https://example.com/en/
     * @magentoConfigFixture current_store web/secure/base_url https://example.com/en/
     * @magentoConfigFixture current_store web/unsecure/base_media_url https://example.com/media/
     * @magentoConfigFixture current_store web/secure/base_media_url https://example.com/media/
     * @return void
     */
    public function testGetUrlFromFilenameWithSymlinkedMediaFolder()
    {
        $this->tmpFolder = sys_get_temp_dir().'/nextgenimages-'.uniqid();
        $realMediaFolder = $this->tmpFolder.'/shared/media';
        $symlinkedMediaFolder = $this->tmpFolder.'/release/pub/media';
        mkdir($realMediaFolder, 0777, true);
        mkdir(dirname($symlinkedMediaFolder), 0777, true);
        $this->assertTrue(symlink($realMediaFolder, $symlinkedMediaFolder));

        $root = $this->objectManager->get(DirectoryList::class)->getRoot();
        $directoryList = new DirectoryList($root, [
            DirectoryList::MEDIA => [DirectoryList::PATH => $symlinkedMediaFolder],
        ]);

        $urlConvertor = $this->objectManager->create(UrlConvertor::class, ['directoryList' => $directoryList]);
        $imageFactory = $this->objectManager->create(ImageFactory::class, ['urlConvertor' => $urlConvertor]);

        $paths = [
            $symlinkedMediaFolder.'/catalog/product/s/a/sample.webp',
            realpath($realMediaFolder).'/catalog/product/s/a/sample.webp',
        ];
        foreach ($paths as $path) {
            $this->assertSame(
                'https://example.com/media/catalog/product/s/a/sample.webp',
                $imageFactory->createFromPath($path)->getUrl()
            );
        }
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store web/unsecure/base_url https://example.com/
     * @magentoConfigFixture current_store web/secure/base_url https://example.com/
     * @return void
     */
    public function testGetUrlFromFilename()
    {
        $directoryList = $this->objectManager->get(DirectoryList::class);
        $root = $directoryList->getRoot();

        $urlConvertor = $this->objectManager->create(UrlConvertor::class);

        $filename = $urlConvertor->getFilenameFromUrl('https://example.com/static/foobar.jpg');
        $this->assertSame($root . '/pub/static/foobar.jpg', $filename);

        $filename = $urlConvertor->getFilenameFromUrl('https://example.com/static/version1234/foobar.jpg');
        $this->assertSame($root . '/pub/static/foobar.jpg', $filename);
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store web/unsecure/base_url https://example.com/
     * @magentoConfigFixture current_store web/secure/base_url https://example.com/
     * @return void
     */
    public function testGetFilenameFromUrl()
    {
        $directoryList = $this->objectManager->get(DirectoryList::class);
        $root = $directoryList->getRoot();

        $urlConvertor = $this->objectManager->create(UrlConvertor::class);
        $filename = $urlConvertor->getUrlFromFilename($root . '/pub/static/foobar.jpg');

        $this->assertSame('https://example.com/static/foobar.jpg', $filename);
    }

    public function testGetWrongFilenameFromUrl()
    {
        $directoryList = $this->objectManager->get(DirectoryList::class);
        $root = $directoryList->getRoot();
        $urlConvertor = $this->objectManager->create(UrlConvertor::class);

        $this->expectException(NotFoundException::class);
        $urlConvertor->getUrlFromFilename($root . '/../foobar.jpg');
    }
}
