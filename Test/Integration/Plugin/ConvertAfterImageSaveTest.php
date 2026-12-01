<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Plugin;

use Magento\Framework\Image;
use Magento\Framework\Image\Factory as ImageFactory;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertDatabaseQueryCount;
use Yireo\NextGenImages\Plugin\ConvertAfterImageSave;
use Yireo\NextGenImages\Test\Integration\Stub\Convertor\FakeWebpConvertor;
use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;

class ConvertAfterImageSaveTest extends AbstractTestCase
{
    use AssertDatabaseQueryCount;
    use FakeWebpConvertorFixture;

    private ?Image $savedImage = null;
    
    public function testIfPluginIsEnabled()
    {
        $queryCount = $this->getDatabaseQueryCount();
        
        $this->assertInterceptorPluginIsRegistered(
            Image::class,
            ConvertAfterImageSave::class,
            'Yireo_NextGenImages::convertAfterImageSave'
        );
        
        $this->assertDatabaseQueryCount($queryCount);
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/convert_on_save 1
     */
    public function testIfReturnValueIsKeptWithoutDestination()
    {
        $plugin = Bootstrap::getObjectManager()->get(ConvertAfterImageSave::class);
        $subject = $this->createMock(Image::class);

        $this->assertSame('original', $plugin->afterSave($subject, 'original'));
        $this->assertSame('original', $plugin->afterSave($subject, 'original', null));
        $this->assertSame('original', $plugin->afterSave($subject, 'original', ''));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/convert_on_save 1
     */
    public function testIfSavedImageIsConverted()
    {
        $destination = $this->saveImage();

        $this->assertSame('original', $this->getPlugin()->afterSave($this->savedImage, 'original', $destination));
        $this->assertFileExists($this->fixtureMediaFolder.'/saved.jpg.webp');
        $this->assertSame(1, FakeWebpConvertor::$calls);
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/enabled 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/convert_on_save 0
     */
    public function testIfSavedImageIsNotConvertedWhenDisabled()
    {
        $destination = $this->saveImage();

        $this->assertSame('original', $this->getPlugin()->afterSave($this->savedImage, 'original', $destination));
        $this->assertFileDoesNotExist($this->fixtureMediaFolder.'/saved.jpg.webp');
        $this->assertSame(0, FakeWebpConvertor::$calls);
    }

    protected function tearDown(): void
    {
        $this->removeMediaFixture();
        parent::tearDown();
    }

    private function saveImage(): string
    {
        $folder = $this->createMediaFixture('nextgenimages-save-test');
        $destination = $folder.'/saved.jpg';

        $this->savedImage = Bootstrap::getObjectManager()->get(ImageFactory::class)->create($folder.'/test1.jpg');
        $this->savedImage->save($destination);
        $this->assertFileExists($destination);
        FakeWebpConvertor::reset();

        return $destination;
    }

    private function getPlugin(): ConvertAfterImageSave
    {
        return Bootstrap::getObjectManager()->create(ConvertAfterImageSave::class, [
            'convertorListing' => $this->getFakeConvertorListing(),
        ]);
    }
}
