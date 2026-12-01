<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use Magento\Framework\App\Filesystem\DirectoryList;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\RemoteStoragePath;

class RemoteStoragePathTest extends AbstractTestCase
{
    /**
     * @dataProvider getPaths
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('getPaths')]
    public function testResolvesDirectoryCodeAndRelativePath(
        string $path,
        string $expectedDirectoryCode,
        string $expectedRelativePath
    ): void {
        $this->assertSame($expectedDirectoryCode, RemoteStoragePath::getDirectoryCode($path));
        $this->assertSame($expectedRelativePath, RemoteStoragePath::getRelativePath($path));
    }

    public static function getPaths(): array
    {
        return [
            'pub media' => [
                'pub/media/catalog/product/a/b/test.jpg',
                DirectoryList::MEDIA,
                'catalog/product/a/b/test.jpg',
            ],
            'pub static' => [
                'pub/static/frontend/Magento/luma/en_US/test.png',
                DirectoryList::STATIC_VIEW,
                'frontend/Magento/luma/en_US/test.png',
            ],
            'media without pub' => [
                'media/catalog/product/a/b/test.jpg',
                DirectoryList::ROOT,
                'media/catalog/product/a/b/test.jpg',
            ],
            'static without pub' => [
                'static/frontend/Magento/luma/en_US/test.png',
                DirectoryList::ROOT,
                'static/frontend/Magento/luma/en_US/test.png',
            ],
            'other pub folder' => ['pub/images/test.jpg', DirectoryList::ROOT, 'pub/images/test.jpg'],
            'folder starting with media' => ['pub/media2/test.jpg', DirectoryList::ROOT, 'pub/media2/test.jpg'],
            'traversal stays relative' => [
                'pub/media/../../app/etc/env.php',
                DirectoryList::MEDIA,
                '../../app/etc/env.php',
            ],
        ];
    }
}
