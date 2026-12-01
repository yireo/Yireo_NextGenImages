<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Console;

use Magento\Framework\Console\CommandListInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Console\Command\ConvertCommand;
use Yireo\NextGenImages\Console\Command\TestUriCommand;
use Yireo\NextGenImages\Test\Integration\Traits\FakeWebpConvertorFixture;

class ConvertCommandTest extends AbstractTestCase
{
    use FakeWebpConvertorFixture;

    private const FOLDER = 'nextgenimages-command-test';

    protected function tearDown(): void
    {
        $this->removeMediaFixture();
        parent::tearDown();
    }

    public function testCommandsAreRegistered(): void
    {
        $commands = $this->objectManager->get(CommandListInterface::class)->getCommands();

        $this->assertInstanceOf(TestUriCommand::class, $commands['next-gen-images-test-uri']);
        $this->assertInstanceOf(ConvertCommand::class, $commands['next-gen-images-convert']);
    }

    public function testConvertsImage(): void
    {
        $folder = $this->createMediaFixture(self::FOLDER);
        $tester = $this->getConvertCommandTester();

        $this->assertSame(Command::SUCCESS, $tester->execute(['image' => $folder.'/test1.jpg']));
        $this->assertStringContainsString('Converted image to '.$folder.'/test1.jpg.webp', $tester->getDisplay());
        $this->assertFileExists($folder.'/test1.jpg.webp');
    }

    public function testFailsWithMissingImage(): void
    {
        $folder = $this->createMediaFixture(self::FOLDER);
        $tester = $this->getConvertCommandTester();

        $this->assertSame(Command::FAILURE, $tester->execute(['image' => $folder.'/missing.jpg']));
        $this->assertSame(0, \Yireo\NextGenImages\Test\Integration\Stub\Convertor\FakeWebpConvertor::$calls);
    }

    public function testTestUriShowsSourceAndTarget(): void
    {
        $folder = $this->createMediaFixture(self::FOLDER);
        $tester = new CommandTester($this->objectManager->create(TestUriCommand::class));

        $this->assertSame(Command::SUCCESS, $tester->execute([
            'uri' => $this->getMediaFixtureUrl(self::FOLDER, 'test1.jpg'),
        ]));

        $display = $tester->getDisplay();
        $this->assertStringContainsString($folder.'/test1.jpg', $display);
        $this->assertStringContainsString($folder.'/test1.jpg.webp', $display);
        $this->assertMatchesRegularExpression('/Source exists\s+\|\s+Yes/', $display);
        $this->assertMatchesRegularExpression('/Target exists\s+\|\s+No/', $display);
    }

    public function testTestUriFailsWithForeignUri(): void
    {
        $tester = new CommandTester($this->objectManager->create(TestUriCommand::class));

        $this->assertSame(Command::FAILURE, $tester->execute(['uri' => 'https://example.org/foobar.jpg']));
        $this->assertStringContainsString('does not appear to be a local file', $tester->getDisplay());
    }

    private function getConvertCommandTester(): CommandTester
    {
        return new CommandTester($this->objectManager->create(ConvertCommand::class, [
            'convertorListing' => $this->getFakeConvertorListing(),
        ]));
    }
}
