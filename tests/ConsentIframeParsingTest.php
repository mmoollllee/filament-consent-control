<?php

use Mmoollllee\FilamentConsentControl\Extensions\ConsentIframe;
use Tiptap\Core\Node;
use Tiptap\Editor;
use Tiptap\Nodes\Document;
use Tiptap\Nodes\Paragraph;
use Tiptap\Nodes\Text;

/** Claims every <iframe>, like the embed node of awcodes/richer-editor. */
class GreedyEmbed extends Node
{
    public static $name = 'embed';

    public function parseHTML(): array
    {
        return [['tag' => 'iframe']];
    }
}

/** @return array<int, array<string, mixed>> */
function parsedNodes(string $html): array
{
    return (new Editor(['extensions' => [new Document, new Paragraph, new Text, new GreedyEmbed, new ConsentIframe]]))
        ->setContent($html)
        ->getDocument()['content'];
}

it('takes a blocked iframe before an embed node registered first', function (string $html, string $category) {
    $nodes = parsedNodes($html);

    expect($nodes)->toHaveCount(1)
        ->and($nodes[0]['type'])->toBe('consentIframe')
        ->and($nodes[0]['attrs']['src'])->toBe('https://example.com/embed')
        ->and($nodes[0]['attrs']['data-consent'] ?? 'functional')->toBe($category);
})->with([
    'category on the iframe' => ['<iframe data-src="https://example.com/embed" data-consent="marketing"></iframe>', 'marketing'],
    'category on the wrapper' => ['<div class="consent-message--wrapper" data-consent="marketing"><iframe data-src="https://example.com/embed"></iframe></div>', 'marketing'],
    'no category' => ['<iframe data-src="https://example.com/embed"></iframe>', 'functional'],
]);

it('leaves an iframe that is not blocked to the embed node', function () {
    expect(parsedNodes('<iframe src="https://example.com/embed"></iframe>')[0]['type'])->toBe('embed');
});
