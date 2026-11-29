<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use Magento\Framework\View\Layout\ProcessorInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\ShouldModifyOutput;

class ShouldModifyOutputTest extends AbstractTestCase
{
    private const SKIPPED_HANDLES = ['webp_skip' => 'webp_skip', 'nextgenimages_skip' => 'nextgenimages_skip'];

    /**
     * @dataProvider provideHandles
     */
    #[DataProvider('provideHandles')]
    public function testShouldModifyOutput(bool $enabled, array $handles, bool $expected): void
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('enabled')->willReturn($enabled);

        $shouldModifyOutput = new ShouldModifyOutput($config, self::SKIPPED_HANDLES);

        $this->assertSame($expected, $shouldModifyOutput->shouldModifyOutput($this->getLayout($handles)));
    }

    public static function provideHandles(): array
    {
        return [
            'disabled' => [false, ['default', 'cms_index_index'], false],
            'no handles' => [true, [], false],
            'email handle' => [true, ['default', 'sales_email_order_items'], false],
            'webp_skip handle' => [true, ['default', 'webp_skip'], false],
            'nextgenimages_skip handle' => [true, ['default', 'nextgenimages_skip'], false],
            'regular page' => [true, ['default', 'cms_index_index'], true],
            'handle resembling email' => [true, ['default', 'email_test'], true],
        ];
    }

    public function testGetSkippedHandles(): void
    {
        $shouldModifyOutput = new ShouldModifyOutput($this->getMagentoMock(Config::class), self::SKIPPED_HANDLES);
        $this->assertSame(self::SKIPPED_HANDLES, $shouldModifyOutput->getSkippedHandles());
    }

    private function getLayout(array $handles): LayoutInterface
    {
        $update = $this->getMagentoMock(ProcessorInterface::class);
        $update->method('getHandles')->willReturn($handles);

        $layout = $this->getMagentoMock(LayoutInterface::class);
        $layout->method('getUpdate')->willReturn($update);

        return $layout;
    }
}
