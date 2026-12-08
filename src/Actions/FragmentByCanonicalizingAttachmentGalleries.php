<?php

namespace Tonysm\RichTextLaravel\Actions;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Collection;
use Tonysm\RichTextLaravel\AttachmentGallery;
use Tonysm\RichTextLaravel\Fragment;
use Tonysm\RichTextLaravel\HtmlConversion;

class FragmentByCanonicalizingAttachmentGalleries
{
    public function __invoke($content, callable $next)
    {
        return $next($this->fragmentByReplacingAttachmentGalleryNodes($content, fn (DOMElement $node): DOMDocument => HtmlConversion::document(sprintf(
            '<%s>%s</%s>',
            AttachmentGallery::TAG_NAME,
            $this->getInnerHtmlOfNode($node),
            AttachmentGallery::TAG_NAME,
        ))));
    }

    public function fragmentByReplacingAttachmentGalleryNodes(string|Fragment|DOMDocument $content, callable $callback): Fragment
    {
        return Fragment::wrap($content)->update(function (DOMDocument $source) use ($callback): DOMDocument {
            $this->findAttachmentGalleryNodes($source)->each(function (DOMElement $node) use ($source, $callback): void {
                // The fragment is wrapped with a rich-text-root tag, so we need
                // to dig a bit deeper to get to the attachment gallery. There won't be a
                // root element when the callback returns an empty document.

                $newNode = $callback($node)->documentElement?->firstChild;

                if (! $newNode) {
                    $node->remove();
                } elseif ($importedNode = $source->importNode($newNode, deep: true)) {
                    $node->replaceWith($importedNode);
                }
            });

            return $source;
        });
    }

    public function findAttachmentGalleryNodes(string|Fragment|DOMDocument $content): Collection
    {
        return Fragment::wrap($content)
            ->findAll(AttachmentGallery::selector())
            ->filter(function (DOMElement $node): bool {
                // We are only interested in DIVs that only contain rich-text-attachment
                // tags. But they may contain empty texts as well, we can ignore them
                // when converting the gallery attachments node objects later on.

                foreach ($node->childNodes as $child) {
                    if (! $this->galleryAttachmentNode($child) && ! $this->emptyTextNode($child)) {
                        return false;
                    }
                }

                return true;
            });
    }

    private function getInnerHtmlOfNode(DOMElement $node): string
    {
        $innerContent = '';

        foreach ($node->childNodes as $child) {
            $innerContent .= $child->ownerDocument->saveHtml($child);
        }

        return $innerContent;
    }

    private function galleryAttachmentNode(DOMNode $node): bool
    {
        return $node instanceof DOMElement
            && $node->hasAttribute('presentation')
            && $node->getAttribute('presentation') === 'gallery';
    }

    private function emptyTextNode(DOMNode $node): bool
    {
        return $node instanceof DOMText
            && in_array(trim($node->textContent), ['', '0'], true);
    }
}
