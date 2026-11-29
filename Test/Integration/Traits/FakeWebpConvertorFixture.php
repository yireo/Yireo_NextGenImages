<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Traits;

use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\TestFramework\Helper\Bootstrap;
use Yireo\NextGenImages\Convertor\ConvertorListing;
use Yireo\NextGenImages\Image\ImageCollector;
use Yireo\NextGenImages\Test\Integration\Stub\Convertor\FakeWebpConvertor;
use Yireo\NextGenImages\Util\UrlConvertor;

trait FakeWebpConvertorFixture
{
    private string $fixtureMediaFolder = '';

    private function createMediaFixture(string $folder, array $images = ['test1.jpg']): string
    {
        FakeWebpConvertor::reset();
        $urlConvertor = Bootstrap::getObjectManager()->get(UrlConvertor::class);
        $this->fixtureMediaFolder = dirname($urlConvertor->getFilenameFromUrl($this->getMediaFixtureUrl($folder, 'x.jpg')));

        $this->removeMediaFixture();
        mkdir($this->fixtureMediaFolder, 0777, true);
        foreach ($images as $image) {
            copy(__DIR__.'/../fixtures/images/'.$image, $this->fixtureMediaFolder.'/'.$image);
        }

        return $this->fixtureMediaFolder;
    }

    private function getMediaFixtureUrl(string $folder, string $image): string
    {
        return 'http://localhost/media/'.$folder.'/'.$image;
    }

    private function removeMediaFixture(): void
    {
        if ($this->fixtureMediaFolder !== '' && is_dir($this->fixtureMediaFolder)) {
            (new FileDriver())->deleteDirectory($this->fixtureMediaFolder);
        }

        FakeWebpConvertor::reset();
    }

    private function getFakeConvertorListing(): ConvertorListing
    {
        $objectManager = Bootstrap::getObjectManager();

        return $objectManager->create(ConvertorListing::class, [
            'convertors' => [$objectManager->create(FakeWebpConvertor::class)],
        ]);
    }

    private function getFakeImageCollector(): ImageCollector
    {
        return Bootstrap::getObjectManager()->create(ImageCollector::class, [
            'convertorListing' => $this->getFakeConvertorListing(),
        ]);
    }
}
