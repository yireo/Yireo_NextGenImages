<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\RemoteStorage;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Test\Integration\Stub\Convertor\FakeWebpConvertor;
use Yireo\NextGenImages\Util\File;
use Yireo\NextGenImages\Util\RemoteStoragePath;

/**
 * Magento's remote storage stores pub/media under "media/" and pub/static under "static/" (#100)
 *
 * @magentoAppArea frontend
 */
class RemoteStoragePubPathTest extends AbstractRemoteStorageTestCase
{
    private const PUB_MEDIA_SOURCE = 'pub/media/'.self::TEST_FOLDER.'/test1.jpg';
    private const PUB_STATIC_SOURCE = 'pub/static/'.self::TEST_FOLDER.'/test1.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableRemoteStorage();
        $this->addRemoteImage('test1.jpg');
    }

    public function testRemoteStoragePathMatchesUrlPathsOfMagentoDirectories(): void
    {
        $filesystem = $this->objectManager->get(Filesystem::class);
        $this->assertSame('', (string)$filesystem->getUri(DirectoryList::ROOT));

        foreach ([self::PUB_MEDIA_SOURCE => 'media/', self::PUB_STATIC_SOURCE => 'static/'] as $path => $prefix) {
            $directoryCode = RemoteStoragePath::getDirectoryCode($path);
            $remoteKey = $filesystem->getUri($directoryCode).'/'.RemoteStoragePath::getRelativePath($path);
            $this->assertSame($prefix.self::TEST_FOLDER.'/test1.jpg', $remoteKey);
        }
    }

    public function testCopiesPubMediaImageFromRemoteMediaFolder(): void
    {
        $tmpPath = $this->tmpFileCopier->copy(self::PUB_MEDIA_SOURCE);

        $this->assertSame($this->getTmpPath(self::PUB_MEDIA_SOURCE), $tmpPath);
        $this->assertFileEquals($this->getRemotePath('media/'.self::TEST_FOLDER.'/test1.jpg'), $tmpPath);
    }

    public function testCopiesPubStaticImageFromRemoteStaticFolder(): void
    {
        $remotePath = $this->getRemotePath('static/'.self::TEST_FOLDER.'/test1.jpg');
        mkdir(dirname($remotePath), 0777, true);
        copy($this->getRemotePath('media/'.self::TEST_FOLDER.'/test1.jpg'), $remotePath);

        $tmpPath = $this->tmpFileCopier->copy(self::PUB_STATIC_SOURCE);

        $this->assertSame($this->getTmpPath(self::PUB_STATIC_SOURCE), $tmpPath);
        $this->assertFileEquals($remotePath, $tmpPath);
    }

    public function testDoesNotCopyPubMediaPathOutsideOfRemoteMediaFolder(): void
    {
        file_put_contents($this->remoteRoot.'/secret.txt', 'secret');
        $path = 'pub/media/../secret.txt';

        $this->assertSame($path, $this->tmpFileCopier->copy($path));
        $this->assertFileDoesNotExist($this->tmpRoot.'/pub/secret.txt');
    }

    public function testFileUtilFindsPubMediaImageOnRemoteStorage(): void
    {
        $fileUtil = $this->objectManager->get(File::class);
        $tmpPath = $this->getTmpPath(self::PUB_MEDIA_SOURCE);

        $this->assertFileDoesNotExist($tmpPath);
        $this->assertTrue($fileUtil->fileExists($tmpPath));
        $this->assertSame(
            filemtime($this->getRemotePath('media/'.self::TEST_FOLDER.'/test1.jpg')),
            $fileUtil->getModificationTime($tmpPath)
        );
        $this->assertFalse($fileUtil->fileExists($this->getTmpPath('pub/media/'.self::TEST_FOLDER.'/missing.jpg')));
    }

    public function testConvertsPubMediaImageAndMovesTargetToRemoteMediaFolder(): void
    {
        $tmpPath = $this->getTmpPath(self::PUB_MEDIA_SOURCE);
        $image = new Image($tmpPath, 'http://localhost/media/'.self::TEST_FOLDER.'/test1.jpg');

        $convertor = $this->objectManager->create(FakeWebpConvertor::class);
        $targetImage = $convertor->convertImage($image);

        $this->assertSame(1, FakeWebpConvertor::$calls);
        $this->assertSame([true], FakeWebpConvertor::$sourceExistedLocally, 'Source should be copied locally');
        $this->assertSame($this->getTmpPath(self::PUB_MEDIA_SOURCE.'.webp'), $targetImage->getPath());
        $this->assertFileExists($this->getRemotePath('media/'.self::TEST_FOLDER.'/test1.jpg.webp'));
        $this->assertDirectoryDoesNotExist($this->remoteRoot.'/pub', 'Nothing should be stored under "pub/"');
        $this->assertFileDoesNotExist($targetImage->getPath(), 'Target should not stay in var/tmp');
    }
}
