<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\NextGenImages\Console\Command\TestUriCommand;
use Yireo\NextGenImages\Exception\ConvertorException;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Image\TargetImageFactory;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\File;

class TestUriCommandTest extends AbstractTestCase
{
    public function testRendersTableOfChecks(): void
    {
        $fileUtil = $this->getMagentoMock(File::class);
        $fileUtil->method('resolve')->willReturnMap([
            ['/media/test.jpg', '/tmp/pub/media/test.jpg'],
            ['/media/test.webp', '/tmp/pub/media/test.webp'],
        ]);
        $fileUtil->method('uriExists')->willReturnMap([
            ['/media/test.jpg', true],
            ['/media/test.webp', false],
        ]);
        $fileUtil->method('getModificationTime')->willReturn(0);
        $fileUtil->method('isNewerThan')->willReturn(false);

        $image = new Image('/tmp/pub/media/test.jpg', '/media/test.jpg');
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromUrl')->with('/media/test.jpg')->willReturn($image);

        $targetImageFactory = $this->getMagentoMock(TargetImageFactory::class);
        $targetImageFactory->method('create')->with($image, 'webp')
            ->willReturn(new Image('/tmp/pub/media/test.webp', '/media/test.webp'));

        $tester = new CommandTester(new TestUriCommand($fileUtil, $targetImageFactory, $imageFactory));

        $this->assertSame(Command::SUCCESS, $tester->execute(['uri' => '/media/test.jpg']));
        $display = $tester->getDisplay();
        $this->assertMatchesRegularExpression('/Source path\s+\|\s+\/tmp\/pub\/media\/test\.jpg/', $display);
        $this->assertMatchesRegularExpression('/Source exists\s+\|\s+Yes/', $display);
        $this->assertMatchesRegularExpression('/Target path\s+\|\s+\/tmp\/pub\/media\/test\.webp/', $display);
        $this->assertMatchesRegularExpression('/Target exists\s+\|\s+No/', $display);
        $this->assertMatchesRegularExpression('/Target modification time\s+\|\s+n\/a/', $display);
    }

    public function testFailsWithUnknownUri(): void
    {
        $fileUtil = $this->getMagentoMock(File::class);
        $fileUtil->method('resolve')->willThrowException(new ConvertorException('URL "foobar" is not local'));

        $tester = new CommandTester(new TestUriCommand(
            $fileUtil,
            $this->getMagentoMock(TargetImageFactory::class),
            $this->getMagentoMock(ImageFactory::class)
        ));

        $this->assertSame(Command::FAILURE, $tester->execute(['uri' => 'foobar']));
        $this->assertStringContainsString('URL "foobar" is not local', $tester->getDisplay());
    }
}
