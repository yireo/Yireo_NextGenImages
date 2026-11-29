<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Config;

use Magento\Config\Model\Config\Structure;
use PHPUnit\Framework\Attributes\DataProvider;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Config\Config;
use Yireo\NextGenImages\Config\Source\TargetDirectory;

class SystemConfigTest extends AbstractTestCase
{
    /**
     * @dataProvider getFields
     * @magentoAppArea adminhtml
     */
    #[DataProvider('getFields')]
    public function testFieldExists(string $field): void
    {
        $element = $this->objectManager->get(Structure::class)->getElement('yireo_nextgenimages/settings/'.$field);
        $this->assertSame($field, $element->getId());
    }

    public static function getFields(): array
    {
        return array_map(fn ($field) => [$field], [
            'enabled',
            'debug',
            'log',
            'convert_images',
            'convert_css_backgrounds',
            'target_directory',
            'cache_directory',
            'hash',
            'convert_on_save',
            'lazy_loading',
        ]);
    }

    /**
     * @magentoAppArea frontend
     */
    public function testDefaultValues(): void
    {
        $config = $this->objectManager->create(Config::class);

        $this->assertTrue($config->enabled());
        $this->assertTrue($config->allowImageCreation());
        $this->assertFalse($config->convertCssBackgrounds());
        $this->assertFalse($config->convertImagesOnSave());
        $this->assertFalse($config->addHash());
        $this->assertTrue($config->addLazyLoading());
        $this->assertFalse($config->isDebugging());
        $this->assertFalse($config->isLogging());
        $this->assertSame(TargetDirectory::SAME_AS_SOURCE, $config->getTargetDirectory());
    }

    /**
     * @magentoAppArea frontend
     * @magentoConfigFixture current_store yireo_nextgenimages/settings/target_directory foobar
     */
    public function testUnknownTargetDirectoryFallsBackToSameAsSource(): void
    {
        $this->assertSame(TargetDirectory::SAME_AS_SOURCE, $this->objectManager->create(Config::class)->getTargetDirectory());
    }
}
