<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\PathNormalizer;

class PathNormalizerTest extends AbstractTestCase
{
    /**
     * @dataProvider providePaths
     */
    #[DataProvider('providePaths')]
    public function testNormalize(string $path, string $expected): void
    {
        $this->assertSame($expected, PathNormalizer::normalize($path));
    }

    public static function providePaths(): array
    {
        return [
            ['/var/www/pub/media/a.jpg', '/var/www/pub/media/a.jpg'],
            ['/var/www//pub/./media/a.jpg', '/var/www/pub/media/a.jpg'],
            ['/var/www/pub/media/../static/a.jpg', '/var/www/pub/static/a.jpg'],
            ['C:\\www\\pub\\a.jpg', '/C:/www/pub/a.jpg'],
            ['/../../etc/passwd', '/etc/passwd'],
            ['relative/path/', '/relative/path'],
            ['', '/'],
        ];
    }
}
