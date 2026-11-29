<?php declare(strict_types=1);

namespace Yireo\NextGenImages\Test\Unit\Util;

use Yireo\NextGenImages\Test\Unit\AbstractTestCase;
use Yireo\NextGenImages\Util\DomUtils;

class DomUtilsTest extends AbstractTestCase
{
    public function testEmptyHtmlReturnsEmptyDocument(): void
    {
        $document = (new DomUtils())->htmlToDOMDocument('');
        $this->assertNull($document->documentElement);
    }

    public function testMultibyteCharactersArePreserved(): void
    {
        $document = (new DomUtils())->htmlToDOMDocument('<div><img src="/a.jpg" alt="Café ☕ 日本"></div>');

        $image = $document->getElementsByTagName('img')->item(0);
        $this->assertSame('Café ☕ 日本', $image->getAttribute('alt'));
        $this->assertSame('utf-8', $document->encoding);
    }

    public function testInvalidHtmlDoesNotLeaveLibxmlErrors(): void
    {
        libxml_clear_errors();
        $document = (new DomUtils())->htmlToDOMDocument('<div><foo:bar><img src="/a.jpg"></div></span>');

        $this->assertSame(1, $document->getElementsByTagName('img')->length);
        $this->assertSame([], libxml_get_errors());
        $this->assertFalse(libxml_use_internal_errors());
    }
}
