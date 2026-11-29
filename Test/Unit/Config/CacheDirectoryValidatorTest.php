<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Config\CacheDirectoryValidator;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class CacheDirectoryValidatorTest extends AbstractTestCase
{
    /**
     * @dataProvider provideValues
     */
    #[DataProvider('provideValues')]
    public function testIsValid(string $value, bool $expected): void
    {
        $this->assertSame($expected, CacheDirectoryValidator::isValid($value));
    }

    public static function provideValues(): array
    {
        return [
            ['media/nextgenimages', true],
            ['media/nextgenimages/', true],
            ['media/next_gen-images/sub', true],
            [CacheDirectoryValidator::DEFAULT_CACHE_DIRECTORY, true],
            ['media', false],
            ['media/', false],
            ['media/../app', false],
            ['media/./x', false],
            ['pub/media/x', false],
            ['/media/x', false],
            ['static/x', false],
            ["media/x\n", false],
            ['media/x y', false],
        ];
    }
}
