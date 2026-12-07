<?php

namespace Tonysm\RichTextLaravel\Tests;

use PHPUnit\Framework\Attributes\Test;
use Tonysm\RichTextLaravel\HtmlConversion;

class HtmlConversionTest extends TestCase
{
    #[Test]
    public function document_only_has_the_root_element(): void
    {
        $document = HtmlConversion::document('<div>é 🎉</div>');

        $this->assertCount(1, $document->childNodes);
        $this->assertSame('rich-text-root', $document->firstChild->nodeName);
        $this->assertSame('<div>é 🎉</div>', HtmlConversion::nodeToHtml($document));
    }

    #[Test]
    public function document_keeps_comments_from_the_content(): void
    {
        $html = '<!-- first --><div>hey<!-- second --></div><!-- third -->';

        $this->assertSame($html, HtmlConversion::nodeToHtml(HtmlConversion::document($html)));
    }

    #[Test]
    public function document_without_html_is_empty(): void
    {
        $this->assertNull(HtmlConversion::document()->documentElement);
        $this->assertNull(HtmlConversion::document('')->documentElement);
    }
}
