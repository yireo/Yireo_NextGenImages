<?php

declare(strict_types=1);

namespace Yireo\NextGenImages\Plugin\Util;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\TargetDirectory;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\RemoteStorage\Model\Config as RemoteStorageConfig;
use Yireo\NextGenImages\Util\File as BaseFile;
use Yireo\NextGenImages\Util\RemoteStoragePath;

class File
{
    private ReadInterface $tmpDirectoryRead;

    private ReadInterface $remoteDirectoryRead;

    private RemoteStorageConfig $remoteStorageConfig;

    private TargetDirectory $targetDirectory;

    /**
     * @var array<string,bool>
     */
    private array $existingFiles = [];

    /**
     * @var array<string,array>
     */
    private array $stats = [];

    public function __construct(
        RemoteStorageConfig $remoteStorageConfig,
        TargetDirectory $targetDirectory,
        Filesystem $filesystem
    ) {
        $this->remoteStorageConfig = $remoteStorageConfig;
        $this->targetDirectory = $targetDirectory;
        $this->tmpDirectoryRead = $filesystem->getDirectoryRead(DirectoryList::TMP);
        $this->remoteDirectoryRead = $targetDirectory->getDirectoryRead(DirectoryList::ROOT);
    }

    public function aroundFileExists(
        BaseFile $subject,
        callable $proceed,
        string $filePath
    ): bool {
        if (!$this->remoteStorageConfig->isEnabled()) {
            return $proceed($filePath);
        }

        if (isset($this->existingFiles[$filePath])) {
            return true;
        }

        try {
            $relativePath = $this->tmpDirectoryRead->getRelativePath($filePath);
            $remoteDirectoryRead = $this->getRemoteDirectoryRead($relativePath);
            if ($remoteDirectoryRead->isExist(RemoteStoragePath::getRelativePath($relativePath))) {
                $this->existingFiles[$filePath] = true;
                return true;
            }
        } catch (FileSystemException|ValidatorException $exception) {
        }

        // A freshly converted image only exists locally until it is moved to the remote storage
        return $proceed($filePath);
    }

    public function aroundGetModificationTime(BaseFile $subject, callable $proceed, string $filePath): int
    {
        if (!$this->remoteStorageConfig->isEnabled()) {
            return $proceed($filePath);
        }

        $stat = $this->getRemoteStat($filePath);
        if ($stat === null) {
            return $proceed($filePath);
        }

        if (!empty($stat['mtime'])) {
            return (int)$stat['mtime'];
        }

        return (int)($stat['ctime'] ?? 0);
    }

    private function getRemoteStat(string $filePath): ?array
    {
        if (isset($this->stats[$filePath])) {
            return $this->stats[$filePath];
        }

        try {
            $tmpRelativePath = $this->tmpDirectoryRead->getRelativePath($filePath);
            $remoteDirectoryRead = $this->getRemoteDirectoryRead($tmpRelativePath);
            $stat = $remoteDirectoryRead->stat(RemoteStoragePath::getRelativePath($tmpRelativePath));
        } catch (FileSystemException|ValidatorException $exception) {
            return null;
        }

        if (!empty($stat)) {
            $this->stats[$filePath] = $stat;
        }

        return $stat;
    }

    /**
     * Get the remote storage directory that contains the path
     *
     * @param string $relativePath Path relative to the Magento root
     * @return ReadInterface
     */
    private function getRemoteDirectoryRead(string $relativePath): ReadInterface
    {
        $directoryCode = RemoteStoragePath::getDirectoryCode($relativePath);
        if ($directoryCode === DirectoryList::ROOT) {
            return $this->remoteDirectoryRead;
        }

        return $this->targetDirectory->getDirectoryRead($directoryCode);
    }
}
