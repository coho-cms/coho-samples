<?php

namespace App\Markdown;

use Coho\Delivery\Asset;
use Coho\Delivery\Html;
use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\StringContainerHelper;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

/**
 * How this site shows a picture in a body. The body says which picture, its alternative text,
 * and its caption, and nothing about size: that is decided here, for every picture at once.
 */
final class Pictures implements ExtensionInterface, NodeRendererInterface
{
    /** As wide as the column of text. */
    private const WIDTH = 720;

    /** @var array<string, Asset> By URL. */
    private array $assets = [];

    /**
     * @param list<Asset> $assets The assets the entry's prose names.
     */
    public function __construct(array $assets)
    {
        foreach ($assets as $asset)
        {
            $this->assets[(string) $asset->url] = $asset;
        }
    }

    public function register(EnvironmentBuilderInterface $environment): void
    {
        // Before the renderers that CommonMark has. A null from this one leaves it to them.
        $environment->addRenderer(Paragraph::class, $this, 10);
        $environment->addRenderer(Image::class, $this, 10);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): ?HtmlElement
    {
        if ($node instanceof Image)
        {
            $asset = $this->assets[$node->getUrl()] ?? null;

            // Somebody else's picture has no other sizes, so CommonMark's own way will do.
            return $asset === null ? null : $this->picture($asset, StringContainerHelper::getChildText($node));
        }

        // A picture on a line of its own is a figure, and its caption is under it.
        $only = $node->firstChild();
        if (!$only instanceof Image || $only->next() !== null)
        {
            return null;
        }
        $caption = $only->getTitle();
        $inside = $childRenderer->renderNodes([$only]);
        if ($caption !== null && $caption !== '')
        {
            $inside .= new HtmlElement('figcaption', [], htmlspecialchars($caption));
        }

        return new HtmlElement('figure', [], $inside);
    }

    private function picture(Asset $asset, string $alt): HtmlElement
    {
        $built = Html::image($asset, width: min(self::WIDTH, $asset->file->width ?? self::WIDTH), alt: $alt) ?? [];

        return new HtmlElement('img', $built + ['loading' => 'lazy', 'decoding' => 'async'], '', true);
    }
}
