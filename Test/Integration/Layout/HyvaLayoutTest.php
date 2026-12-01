<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Layout;

use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * @magentoAppArea frontend
 */
class HyvaLayoutTest extends TestCase
{
    private const CATEGORY_ADDITIONS = 'yireo_nextgenimages.category-additions';

    /**
     * @dataProvider getHandles
     */
    #[DataProvider('getHandles')]
    public function testIfCategoryAdditionsAreAddedToHyvaPages(array $handles, int $expectedCount)
    {
        $layoutUpdate = Bootstrap::getObjectManager()->create(LayoutInterface::class)->getUpdate();
        $layoutUpdate->addHandle($handles);
        $layoutUpdate->load();
        $xml = $layoutUpdate->asSimplexml();

        $blocks = $xml->xpath('//referenceContainer[@name="before.body.end"]/block[@name="' . self::CATEGORY_ADDITIONS . '"]');
        $this->assertCount($expectedCount, $blocks, 'Handles: ' . implode(', ', $handles));

        if ($expectedCount > 0) {
            $this->assertSame('Yireo_NextGenImages::hyva/category-additions.phtml', (string)$blocks[0]['template']);
        }
    }

    public static function getHandles(): array
    {
        return [
            'hyva_default' => [['hyva_default'], 1],
            'hyva category page' => [['hyva_default', 'hyva_catalog_category_view'], 1],
            'hyva search results' => [['hyva_default', 'hyva_catalogsearch_result_index'], 1],
            'hyva product page' => [['hyva_default', 'hyva_catalog_product_view'], 1],
            'luma default' => [['default'], 0],
        ];
    }
}
