<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Integration\Template;

use Magento\Framework\View\Template\Html\Minifier;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MinifiedTemplateTest extends TestCase
{
    /**
     * @dataProvider getTemplates
     */
    #[DataProvider('getTemplates')]
    public function testScriptSurvivesHtmlMinification(string $template)
    {
        $file = dirname(__DIR__, 3) . '/view/frontend/templates/hyva/' . $template;
        $original = (string)file_get_contents($file);
        $this->assertSame(1, preg_match('/<<<\'?SCRIPT\'?\n(.*?)\nSCRIPT;/s', $original, $match));

        $minifier = Bootstrap::getObjectManager()->get(Minifier::class);
        $minifier->minify($file);
        $minified = (string)file_get_contents($minifier->getPathToMinified($file));

        $this->assertStringContainsString($match[1], $minified);
    }

    public static function getTemplates(): array
    {
        return [
            ['category-additions.phtml'],
            ['configurable-additions.phtml'],
            ['gallery-additions.phtml'],
        ];
    }
}
