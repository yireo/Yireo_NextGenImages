<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Block\Adminhtml\System\Config;

use ReflectionClass;
use Yireo\NextGenImages\Block\Adminhtml\System\Config\Gd;
use Yireo\NextGenImages\Block\Adminhtml\System\Config\PhpVersion;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class GdTest extends AbstractTestCase
{
    public function testHasGdSupportMatchesGdWebpSupport(): void
    {
        $expected = function_exists('gd_info') && function_exists('imagecreatefromwebp');

        $block = (new ReflectionClass(Gd::class))->newInstanceWithoutConstructor();
        $this->assertSame($expected, $block->hasGdSupport());
    }

    public function testGetPhpVersion(): void
    {
        $block = (new ReflectionClass(PhpVersion::class))->newInstanceWithoutConstructor();
        $this->assertSame(phpversion(), $block->getPhpVersion());
    }
}
