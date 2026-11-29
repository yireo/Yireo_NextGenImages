<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Config;

use Magento\Config\Model\Config\Structure;
use Magento\Config\Model\Config as ConfigModel;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\Exception\ValidatorException;
use Yireo\IntegrationTestHelper\Test\Integration\AbstractTestCase;
use Yireo\NextGenImages\Config\Backend\CacheDirectory;

/**
 * @magentoAppArea adminhtml
 */
class CacheDirectoryBackendTest extends AbstractTestCase
{
    private const PATH = 'yireo_nextgenimages/settings/cache_directory';

    public function testFieldUsesBackendModel(): void
    {
        $field = $this->objectManager->get(Structure::class)->getElement(self::PATH);

        $this->assertSame(CacheDirectory::class, $field->getData()['backend_model']);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testValidValueIsSaved(): void
    {
        $this->saveValue('  media/nextgenimages-backend-test/  ');

        $this->objectManager->get(ReinitableConfigInterface::class)->reinit();
        $value = $this->objectManager->get(ScopeConfigInterface::class)->getValue(self::PATH);
        $this->assertSame('media/nextgenimages-backend-test/', $value);
    }

    /**
     * @magentoDbIsolation enabled
     */
    public function testInvalidValueIsRejected(): void
    {
        $this->expectException(ValidatorException::class);
        $this->saveValue('media/../app/etc');
    }

    private function saveValue(string $value): void
    {
        $config = $this->objectManager->create(ConfigModel::class);
        $config->setSection('yireo_nextgenimages');
        $config->setGroups(['settings' => ['fields' => ['cache_directory' => ['value' => $value]]]]);
        $config->save();
    }
}
