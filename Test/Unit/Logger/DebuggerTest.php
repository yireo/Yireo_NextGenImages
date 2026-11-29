<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Logger;

use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Logger\Debugger;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class DebuggerTest extends AbstractTestCase
{
    /**
     * @dataProvider provideSettings
     */
    #[DataProvider('provideSettings')]
    public function testLogsOnlyWhenLoggingIsEnabled(bool $logging, bool $debugging, bool $expectLog): void
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('isLogging')->willReturn($logging);
        $config->method('isDebugging')->willReturn($debugging);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($expectLog ? $this->once() : $this->never())->method('notice')->with('foobar');

        $this->assertSame($expectLog, (new Debugger($config, $logger))->debug('foobar'));
    }

    public static function provideSettings(): array
    {
        return [
            [false, false, false],
            [false, true, false],
            [true, false, true],
            [true, true, true],
        ];
    }

    public function testDataIsAppendedToMessage(): void
    {
        $config = $this->getMagentoMock(Config::class);
        $config->method('isLogging')->willReturn(true);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('notice')->with("foobar: array (\n  'path' => '/tmp/a.jpg',\n)");

        (new Debugger($config, $logger))->debug('foobar', ['path' => '/tmp/a.jpg']);
    }
}
