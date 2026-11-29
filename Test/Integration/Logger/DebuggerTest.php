<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Logger;

use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Logger\Debugger;

class DebuggerTest extends AbstractTestCase
{
    private const LOG_FILE = BP.'/var/log/yireo_nextgenimages.log';

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/log 1
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/debug 0
     */
    public function testLogsToCustomLogFile(): void
    {
        $message = 'ngi-debugger-test-'.uniqid();

        $this->assertTrue($this->objectManager->create(Debugger::class)->debug($message, ['foo' => 'bar']));
        $this->assertFileExists(self::LOG_FILE);
        $this->assertStringContainsString($message.": array (\n  'foo' => 'bar',\n)", file_get_contents(self::LOG_FILE));
    }

    /**
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/log 0
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/debug 1
     */
    public function testDoesNotLogWhenLoggingIsDisabled(): void
    {
        $message = 'ngi-debugger-test-'.uniqid();

        $this->assertFalse($this->objectManager->create(Debugger::class)->debug($message));
        $this->assertStringNotContainsString($message, is_file(self::LOG_FILE) ? file_get_contents(self::LOG_FILE) : '');
    }
}
