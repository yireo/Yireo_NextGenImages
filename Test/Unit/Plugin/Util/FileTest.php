<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Plugin\Util;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Framework\Filesystem\Directory\TargetDirectory;
use Magento\RemoteStorage\Model\Config as RemoteStorageConfig;
use PHPUnit\Framework\MockObject\MockObject;
use Yireo\NextGenImages\Plugin\Util\File as FilePlugin;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\File;

class FileTest extends AbstractTestCase
{
    private const TMP_PATH = '/var/www/html/var/tmp/media/catalog/product/a/b/test.jpg';
    private const RELATIVE_PATH = 'media/catalog/product/a/b/test.jpg';

    /** @var ReadInterface&MockObject */
    private $tmpDirectoryRead;

    /** @var ReadInterface&MockObject */
    private $remoteDirectoryRead;

    protected function setUp(): void
    {
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')
            ->with(self::TMP_PATH)
            ->willReturn(self::RELATIVE_PATH);

        $this->remoteDirectoryRead = $this->createMock(ReadInterface::class);
    }

    public function testFileExistsProceedsWhenRemoteStorageIsDisabled(): void
    {
        $this->remoteDirectoryRead->expects($this->never())->method('isExist');

        $plugin = $this->createPlugin(false);
        $proceed = $this->createProceed(true, self::TMP_PATH);

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testFileExistsChecksRemoteStorageWhenEnabled(): void
    {
        $this->remoteDirectoryRead->expects($this->once())
            ->method('isExist')
            ->with(self::RELATIVE_PATH)
            ->willReturn(true);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testFileExistsReturnsFalseWhenFileIsMissingOnRemoteStorageAndLocally(): void
    {
        $this->remoteDirectoryRead->method('isExist')->willReturn(false);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(false, self::TMP_PATH);

        $this->assertFalse($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    /**
     * Right after conversion, the target image only exists locally in var/tmp. Convertors like Yireo_Webp2
     * check the target image at that moment.
     */
    public function testFileExistsReturnsTrueWhenFileOnlyExistsLocally(): void
    {
        $this->remoteDirectoryRead->method('isExist')->willReturn(false);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(true, self::TMP_PATH);

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    /**
     * The original File::fileExists() never throws: it turns a FileSystemException into `false`.
     * The plugin should keep that contract, otherwise a broken remote connection breaks the page.
     */
    public function testFileExistsReturnsFalseWhenRemoteStorageThrowsException(): void
    {
        $this->remoteDirectoryRead->method('isExist')
            ->willThrowException(new FileSystemException(__('Remote storage unavailable')));

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(false, self::TMP_PATH);

        $this->assertFalse($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeProceedsWhenRemoteStorageIsDisabled(): void
    {
        $this->remoteDirectoryRead->expects($this->never())->method('stat');

        $plugin = $this->createPlugin(false);
        $proceed = $this->createProceed(1234, self::TMP_PATH);

        $this->assertSame(1234, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeUsesRemoteMtime(): void
    {
        $this->remoteDirectoryRead->expects($this->once())
            ->method('stat')
            ->with(self::RELATIVE_PATH)
            ->willReturn(['mtime' => 1111, 'ctime' => 2222]);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertSame(1111, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeFallsBackToRemoteCtime(): void
    {
        $this->remoteDirectoryRead->method('stat')->willReturn(['ctime' => 2222]);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertSame(2222, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeFallsBackToZero(): void
    {
        $this->remoteDirectoryRead->method('stat')->willReturn([]);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertSame(0, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    /**
     * Right after conversion, the target image only exists locally in var/tmp, so its local modification time
     * should be used. Otherwise the target would be converted again.
     */
    public function testGetModificationTimeFallsBackToLocalFileWhenRemoteStatThrowsException(): void
    {
        $this->remoteDirectoryRead->method('stat')
            ->willThrowException(new FileSystemException(__('File does not exist')));

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(3333, self::TMP_PATH);

        $this->assertSame(3333, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeFallsBackToLocalFileWhenPathIsOutsideTmpDirectory(): void
    {
        $tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $tmpDirectoryRead->method('getRelativePath')
            ->willThrowException(new ValidatorException(__('Path is outside of var/tmp')));
        $this->tmpDirectoryRead = $tmpDirectoryRead;
        $this->remoteDirectoryRead->expects($this->never())->method('stat');

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(3333, self::TMP_PATH);

        $this->assertSame(3333, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testFileExistsFallsBackToLocalFileWhenPathIsOutsideTmpDirectory(): void
    {
        $tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $tmpDirectoryRead->method('getRelativePath')
            ->willThrowException(new ValidatorException(__('Path is outside of var/tmp')));
        $this->tmpDirectoryRead = $tmpDirectoryRead;
        $this->remoteDirectoryRead->expects($this->never())->method('isExist');

        $plugin = $this->createPlugin(true);
        $proceed = $this->createProceed(true, self::TMP_PATH);

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testFileExistsRemembersExistingRemoteFile(): void
    {
        $this->remoteDirectoryRead->expects($this->once())
            ->method('isExist')
            ->with(self::RELATIVE_PATH)
            ->willReturn(true);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    /**
     * A target image that is missing now, might be moved to remote storage later during the same request
     */
    public function testFileExistsDoesNotRememberMissingRemoteFile(): void
    {
        $this->remoteDirectoryRead->expects($this->exactly(2))
            ->method('isExist')
            ->with(self::RELATIVE_PATH)
            ->willReturnOnConsecutiveCalls(false, true);

        $plugin = $this->createPlugin(true);

        $this->assertFalse($plugin->aroundFileExists($this->getFileSubject(), fn () => false, self::TMP_PATH));
        $this->assertTrue(
            $plugin->aroundFileExists($this->getFileSubject(), $this->createNeverCalledProceed(), self::TMP_PATH)
        );
    }

    public function testGetModificationTimeRemembersStatOfExistingRemoteFile(): void
    {
        $this->remoteDirectoryRead->expects($this->once())
            ->method('stat')
            ->with(self::RELATIVE_PATH)
            ->willReturn(['mtime' => 1111]);

        $plugin = $this->createPlugin(true);
        $proceed = $this->createNeverCalledProceed();

        $this->assertSame(1111, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
        $this->assertSame(1111, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, self::TMP_PATH));
    }

    public function testGetModificationTimeDoesNotRememberMissingRemoteFile(): void
    {
        $calls = 0;
        $this->remoteDirectoryRead->expects($this->exactly(2))
            ->method('stat')
            ->with(self::RELATIVE_PATH)
            ->willReturnCallback(function () use (&$calls) {
                if ($calls++ === 0) {
                    throw new FileSystemException(__('File does not exist'));
                }

                return ['mtime' => 1111];
            });

        $plugin = $this->createPlugin(true);
        $subject = $this->getFileSubject();

        $this->assertSame(0, $plugin->aroundGetModificationTime($subject, fn () => 0, self::TMP_PATH));
        $this->assertSame(
            1111,
            $plugin->aroundGetModificationTime($subject, $this->createNeverCalledProceed(), self::TMP_PATH)
        );
    }

    /**
     * Magento's remote storage stores the media folder under "media/", so a tmp copy of "pub/media/..."
     * needs to be checked in the remote media directory, not in the remote root directory
     */
    public function testFileExistsChecksRemoteMediaDirectoryForPubMediaPath(): void
    {
        $tmpPath = '/var/www/html/var/tmp/pub/media/catalog/product/a/b/test.jpg';
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')
            ->with($tmpPath)
            ->willReturn('pub/media/catalog/product/a/b/test.jpg');

        $this->remoteDirectoryRead->expects($this->never())->method('isExist');
        $remoteMediaDirectoryRead = $this->createMock(ReadInterface::class);
        $remoteMediaDirectoryRead->expects($this->once())
            ->method('isExist')
            ->with('catalog/product/a/b/test.jpg')
            ->willReturn(true);

        $plugin = $this->createPlugin(true, [DirectoryList::MEDIA => $remoteMediaDirectoryRead]);
        $proceed = $this->createNeverCalledProceed();

        $this->assertTrue($plugin->aroundFileExists($this->getFileSubject(), $proceed, $tmpPath));
    }

    public function testGetModificationTimeUsesRemoteStaticDirectoryForPubStaticPath(): void
    {
        $tmpPath = '/var/www/html/var/tmp/pub/static/frontend/Magento/luma/en_US/test.png';
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')
            ->with($tmpPath)
            ->willReturn('pub/static/frontend/Magento/luma/en_US/test.png');

        $this->remoteDirectoryRead->expects($this->never())->method('stat');
        $remoteStaticDirectoryRead = $this->createMock(ReadInterface::class);
        $remoteStaticDirectoryRead->expects($this->once())
            ->method('stat')
            ->with('frontend/Magento/luma/en_US/test.png')
            ->willReturn(['mtime' => 3333]);

        $plugin = $this->createPlugin(true, [DirectoryList::STATIC_VIEW => $remoteStaticDirectoryRead]);

        $this->assertSame(
            3333,
            $plugin->aroundGetModificationTime($this->getFileSubject(), $this->createNeverCalledProceed(), $tmpPath)
        );
    }

    public function testFileExistsFallsBackToLocalFileWhenPubMediaPathIsOutsideRemoteMediaDirectory(): void
    {
        $tmpPath = '/var/www/html/var/tmp/pub/media/../secret.jpg';
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')->willReturn('pub/media/../secret.jpg');

        $this->remoteDirectoryRead->expects($this->never())->method('isExist');
        $remoteMediaDirectoryRead = $this->createMock(ReadInterface::class);
        $remoteMediaDirectoryRead->method('isExist')
            ->with('../secret.jpg')
            ->willThrowException(new ValidatorException(__('Path is outside of the directory')));

        $plugin = $this->createPlugin(true, [DirectoryList::MEDIA => $remoteMediaDirectoryRead]);
        $proceed = $this->createProceed(false, $tmpPath);

        $this->assertFalse($plugin->aroundFileExists($this->getFileSubject(), $proceed, $tmpPath));
    }

    public function testGetModificationTimeUsesRemoteMediaDirectoryForPubMediaPath(): void
    {
        $tmpPath = '/var/www/html/var/tmp/pub/media/catalog/product/a/b/test.jpg';
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')->willReturn('pub/media/catalog/product/a/b/test.jpg');

        $this->remoteDirectoryRead->expects($this->never())->method('stat');
        $remoteMediaDirectoryRead = $this->createMock(ReadInterface::class);
        $remoteMediaDirectoryRead->expects($this->once())
            ->method('stat')
            ->with('catalog/product/a/b/test.jpg')
            ->willReturn(['mtime' => 4444]);

        $plugin = $this->createPlugin(true, [DirectoryList::MEDIA => $remoteMediaDirectoryRead]);

        $this->assertSame(
            4444,
            $plugin->aroundGetModificationTime($this->getFileSubject(), $this->createNeverCalledProceed(), $tmpPath)
        );
    }

    public function testGetModificationTimeFallsBackToLocalFileWhenRemoteStaticStatThrowsException(): void
    {
        $tmpPath = '/var/www/html/var/tmp/pub/static/frontend/Magento/luma/en_US/test.png';
        $this->tmpDirectoryRead = $this->createMock(ReadInterface::class);
        $this->tmpDirectoryRead->method('getRelativePath')->willReturn('pub/static/frontend/Magento/luma/en_US/test.png');

        $remoteStaticDirectoryRead = $this->createMock(ReadInterface::class);
        $remoteStaticDirectoryRead->method('stat')
            ->willThrowException(new FileSystemException(__('File does not exist')));

        $plugin = $this->createPlugin(true, [DirectoryList::STATIC_VIEW => $remoteStaticDirectoryRead]);
        $proceed = $this->createProceed(5555, $tmpPath);

        $this->assertSame(5555, $plugin->aroundGetModificationTime($this->getFileSubject(), $proceed, $tmpPath));
    }

    /**
     * @param bool $remoteStorageEnabled
     * @param array<string,ReadInterface> $remoteDirectoryReads Additional remote directories by directory code
     * @return FilePlugin
     */
    private function createPlugin(bool $remoteStorageEnabled, array $remoteDirectoryReads = []): FilePlugin
    {
        $remoteStorageConfig = $this->createMock(RemoteStorageConfig::class);
        $remoteStorageConfig->method('isEnabled')->willReturn($remoteStorageEnabled);

        $filesystem = $this->createMock(Filesystem::class);
        $filesystem->method('getDirectoryRead')
            ->with(DirectoryList::TMP)
            ->willReturn($this->tmpDirectoryRead);

        $targetDirectory = $this->createMock(TargetDirectory::class);
        if (empty($remoteDirectoryReads)) {
            $targetDirectory->method('getDirectoryRead')
                ->with(DirectoryList::ROOT)
                ->willReturn($this->remoteDirectoryRead);
        } else {
            $remoteDirectoryReads[DirectoryList::ROOT] = $this->remoteDirectoryRead;
            $targetDirectory->method('getDirectoryRead')->willReturnCallback(
                fn (string $directoryCode) => $remoteDirectoryReads[$directoryCode]
            );
        }

        return new FilePlugin($remoteStorageConfig, $targetDirectory, $filesystem);
    }

    private function getFileSubject(): File
    {
        return $this->createMock(File::class);
    }

    private function createProceed($returnValue, string $expectedArgument): callable
    {
        return function (string $filePath) use ($returnValue, $expectedArgument) {
            $this->assertSame($expectedArgument, $filePath);
            return $returnValue;
        };
    }

    private function createNeverCalledProceed(): callable
    {
        return function () {
            $this->fail('$proceed should not be called when remote storage is enabled');
        };
    }
}
