<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Block\Adminhtml;

use Magento\Framework\View\LayoutInterface;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Block\Adminhtml\System\Config\ModuleVersion;

/**
 * @magentoAppArea adminhtml
 */
class ModuleVersionTest extends AbstractTestCase
{
    public function testModuleVersionMatchesComposerJson(): void
    {
        $composerData = json_decode(
            (string)file_get_contents($this->getModulePath('Yireo_NextGenImages').'/composer.json'),
            true
        );

        $block = $this->getBlock();

        $this->assertSame($composerData['version'], $block->getModuleVersion());
        $this->assertStringContainsString($composerData['version'], (string)$block->toHtml());
    }

    public function testDetectsLegacyHyvaModule(): void
    {
        $this->assertFalse($this->getBlock()->hasHyvaYireoNextGenImages());
    }

    private function getBlock(): ModuleVersion
    {
        return $this->objectManager->get(LayoutInterface::class)
            ->createBlock(ModuleVersion::class, 'ngi.module-version.'.uniqid());
    }
}
