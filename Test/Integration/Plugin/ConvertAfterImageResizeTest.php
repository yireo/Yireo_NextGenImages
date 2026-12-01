<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\MediaStorage\Service\ImageResize;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Plugin\ConvertAfterImageSave;
use Yireo\NextGenImages\Test\Integration\Stub\Convertor\FakeWebpConvertor;
use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;

class ConvertAfterImageResizeTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const IMAGE_NAME = '/n/g/nextgenimages-resize-test.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->addSharedInstance(
            $objectManager->create(ConvertAfterImageSave::class, [
                'convertorListing' => $this->getFakeConvertorListing(),
            ]),
            ConvertAfterImageSave::class
        );

        $this->removeResizedImages();
        $this->getMediaDirectory()->writeFile(
            'catalog/product'.self::IMAGE_NAME,
            file_get_contents(__DIR__.'/../fixtures/images/test1.jpg')
        );
        FakeWebpConvertor::reset();
    }

    protected function tearDown(): void
    {
        $this->removeResizedImages();
        $this->getMediaDirectory()->delete('catalog/product'.self::IMAGE_NAME);
        Bootstrap::getObjectManager()->removeSharedInstance(ConvertAfterImageSave::class);
        FakeWebpConvertor::reset();
        parent::tearDown();
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/convert_on_save 1
     */
    public function testIfResizedImagesAreConverted()
    {
        $this->resize();

        $resizedImages = $this->getResizedImages();
        $this->assertNotEmpty($resizedImages);
        $this->assertSame(count($resizedImages), FakeWebpConvertor::$calls);
        foreach ($resizedImages as $resizedImage) {
            $this->assertFileExists($resizedImage.'.webp');
        }
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/convert_on_save 0
     */
    public function testIfResizedImagesAreNotConvertedWhenDisabled()
    {
        $this->resize();

        $resizedImages = $this->getResizedImages();
        $this->assertNotEmpty($resizedImages);
        $this->assertSame(0, FakeWebpConvertor::$calls);
        foreach ($resizedImages as $resizedImage) {
            $this->assertFileDoesNotExist($resizedImage.'.webp');
        }
    }

    private function resize(): void
    {
        Bootstrap::getObjectManager()->create(ImageResize::class)->resizeFromImageName(self::IMAGE_NAME);
    }

    private function getResizedImages(): array
    {
        $pattern = $this->getMediaDirectory()->getAbsolutePath('catalog/product/cache').'/*'.self::IMAGE_NAME;

        return glob($pattern) ?: [];
    }

    private function removeResizedImages(): void
    {
        foreach ($this->getResizedImages() as $resizedImage) {
            foreach ([$resizedImage, $resizedImage.'.webp'] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    private function getMediaDirectory(): WriteInterface
    {
        return Bootstrap::getObjectManager()->get(Filesystem::class)->getDirectoryWrite(DirectoryList::MEDIA);
    }
}
