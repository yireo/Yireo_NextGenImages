<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Config\Source;

use Yireo\NextGenImages\Config\Source\TargetDirectory;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class TargetDirectoryTest extends AbstractTestCase
{
    public function testToOptionArray(): void
    {
        $values = array_column((new TargetDirectory())->toOptionArray(), 'value');
        $this->assertSame([TargetDirectory::SAME_AS_SOURCE, TargetDirectory::CACHE], $values);
    }
}
