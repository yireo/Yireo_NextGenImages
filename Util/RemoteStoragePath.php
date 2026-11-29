<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Util;

use Magento\Framework\App\Filesystem\DirectoryList;

/**
 * Maps a path relative to the Magento root (like "pub/media/catalog/foobar.jpg") to the remote storage directory
 * that contains it. Magento's remote storage stores the media folder under the prefix "media/" and the static
 * folder under the prefix "static/", so paths starting with "pub/media/" or "pub/static/" can not be resolved via
 * the root directory. All other paths (like "media/catalog/foobar.jpg") are resolved via the root directory.
 */
class RemoteStoragePath
{
    private const DIRECTORY_CODES = [
        'pub/media/' => DirectoryList::MEDIA,
        'pub/static/' => DirectoryList::STATIC_VIEW,
    ];

    /**
     * Get the code of the remote storage directory that contains the path
     *
     * @param string $path Path relative to the Magento root
     * @return string
     */
    public static function getDirectoryCode(string $path): string
    {
        foreach (self::DIRECTORY_CODES as $prefix => $directoryCode) {
            if (str_starts_with($path, $prefix)) {
                return $directoryCode;
            }
        }

        return DirectoryList::ROOT;
    }

    /**
     * Get the path relative to the remote storage directory returned by getDirectoryCode()
     *
     * @param string $path Path relative to the Magento root
     * @return string
     */
    public static function getRelativePath(string $path): string
    {
        foreach (array_keys(self::DIRECTORY_CODES) as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return substr($path, strlen($prefix));
            }
        }

        return $path;
    }
}
