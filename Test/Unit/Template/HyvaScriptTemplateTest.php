<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Template;

use ErrorException;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Yireo\NextGenImages\Test\Unit\AbstractTestCase;

class HyvaScriptTemplateTest extends AbstractTestCase
{
    public function testTemplatesDoNotUseNowdoc()
    {
        $viewDir = dirname(__DIR__, 3) . '/view';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewDir));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'phtml') {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/<<<\s*\'/',
                (string)file_get_contents($file->getPathname()),
                $file->getPathname() . ' uses nowdoc, which Magento\'s HTML minifier does not protect'
            );
        }
    }

    /**
     * @dataProvider getTemplates
     */
    #[DataProvider('getTemplates')]
    public function testScriptIsRenderedWithoutInterpolation(string $template, array $expectedStrings)
    {
        $script = $this->renderScript($template);

        foreach ($expectedStrings as $expectedString) {
            $this->assertStringContainsString($expectedString, $script);
        }

        $this->assertStringNotContainsString('\\$', $script);
    }

    public static function getTemplates(): array
    {
        return [
            ['category-additions.phtml', [
                'originalInitProductItemImage',
                '{detail: this.$el}',
                'this.$event && this.$event.detail',
                '{element: this.$el, image: image}',
            ]],
            ['configurable-additions.phtml', ['originalInitConfigurableOptions', '{detail: optionConfig}']],
            ['gallery-additions.phtml', ['originalInitGallery', '{detail: galleryInitData}']],
        ];
    }

    private function renderScript(string $template): string
    {
        $file = dirname(__DIR__, 3) . '/view/frontend/templates/hyva/' . $template;
        $renderedScript = null;

        $secureRenderer = $this->getMagentoMock(SecureHtmlRenderer::class);
        $secureRenderer->expects($this->once())
            ->method('renderTag')
            ->willReturnCallback(function (string $tag, array $attributes, ?string $content) use (&$renderedScript) {
                $this->assertSame('script', $tag);
                $renderedScript = (string)$content;
                return '<script>' . $content . '</script>';
            });

        set_error_handler(function (int $severity, string $message) {
            throw new ErrorException($message, 0, $severity);
        });

        try {
            ob_start();
            (static function (string $file, SecureHtmlRenderer $secureRenderer) {
                include $file;
            })($file, $secureRenderer);
            ob_end_clean();
        } finally {
            restore_error_handler();
        }

        $this->assertIsString($renderedScript);

        return $renderedScript;
    }
}
