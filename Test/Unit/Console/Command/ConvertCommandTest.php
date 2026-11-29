<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Console\Command;

use Magento\Framework\View\Asset\File\NotFoundException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Yireo\NextGenImages\Console\Command\ConvertCommand;
use Yireo\NextGenImages\Convertor\ConvertorInterface;
use Yireo\NextGenImages\Convertor\ConvertorListing;
use Yireo\NextGenImages\Exception\ConvertorException;
use Yireo\NextGenImages\Image\Image;
use Yireo\NextGenImages\Image\ImageFactory;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class ConvertCommandTest extends AbstractTestCase
{
    private string $imagePath;

    protected function setUp(): void
    {
        $this->imagePath = sys_get_temp_dir().'/ngi-convert-command-'.uniqid().'.jpg';
        file_put_contents($this->imagePath, 'foobar');
    }

    protected function tearDown(): void
    {
        @unlink($this->imagePath);
    }

    public function testFailsWithInvalidImage(): void
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->expects($this->never())->method('createFromPath');

        $tester = $this->getCommandTester(new ConvertorListing(), $imageFactory);

        $this->assertSame(Command::FAILURE, $tester->execute(['image' => '/does/not/exist.jpg']));
        $this->assertStringContainsString('Please supply a valid image', $tester->getDisplay());
    }

    public function testSucceedsWithConvertedImage(): void
    {
        $image = new Image($this->imagePath, '/media/test.jpg');
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')->with(realpath($this->imagePath))->willReturn($image);

        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->method('convertImage')->with($image)->willReturn(new Image('/tmp/test.webp', '/media/test.webp'));

        $tester = $this->getCommandTester(new ConvertorListing([$convertor]), $imageFactory);

        $this->assertSame(Command::SUCCESS, $tester->execute(['image' => $this->imagePath]));
        $this->assertStringContainsString('Converted image to /tmp/test.webp', $tester->getDisplay());
    }

    public function testFailsWhenConvertorFails(): void
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')->willReturn(new Image($this->imagePath, '/media/test.jpg'));

        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->method('convertImage')->willThrowException(new ConvertorException('Conversion failed'));

        $tester = $this->getCommandTester(new ConvertorListing([$convertor]), $imageFactory);

        $this->assertSame(Command::FAILURE, $tester->execute(['image' => $this->imagePath]));
        $this->assertStringContainsString('Conversion failed', $tester->getDisplay());
    }

    public function testFailsWhenImageHasNoUrl(): void
    {
        $imageFactory = $this->getMagentoMock(ImageFactory::class);
        $imageFactory->method('createFromPath')->willThrowException(new NotFoundException('No URL found'));

        $convertor = $this->createMock(ConvertorInterface::class);
        $convertor->expects($this->never())->method('convertImage');

        $tester = $this->getCommandTester(new ConvertorListing([$convertor]), $imageFactory);

        $this->assertSame(Command::FAILURE, $tester->execute(['image' => $this->imagePath]));
        $this->assertStringContainsString('No URL found', $tester->getDisplay());
    }

    private function getCommandTester(ConvertorListing $convertorListing, ImageFactory $imageFactory): CommandTester
    {
        return new CommandTester(new ConvertCommand($convertorListing, $imageFactory));
    }
}
