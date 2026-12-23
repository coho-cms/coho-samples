<?php

/** Block markup, exactly as the block editor saves it. The eras use these to stay readable. */

namespace Spall;

function p(string ...$paragraphs): string
{
    return implode("\n\n", array_map(
        fn (string $text): string => "<!-- wp:paragraph -->\n<p>$text</p>\n<!-- /wp:paragraph -->",
        $paragraphs
    ));
}

function h2(string $text): string
{
    return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">$text</h2>\n<!-- /wp:heading -->";
}

function bullets(string ...$items): string
{
    $rows = implode("\n\n", array_map(
        fn (string $item): string => "<!-- wp:list-item -->\n<li>$item</li>\n<!-- /wp:list-item -->",
        $items
    ));

    return "<!-- wp:list -->\n<ul class=\"wp-block-list\">$rows</ul>\n<!-- /wp:list -->";
}

/** An image block, showing one of the sizes WordPress made from the file. */
function image(string $key, string $size, string $alt, string $caption = ''): string
{
    $caption = $caption === '' ? '' : "<figcaption class=\"wp-element-caption\">$caption</figcaption>";

    return "<!-- wp:image {\"id\":{{id:$key}},\"sizeSlug\":\"large\",\"linkDestination\":\"none\"} -->\n"
        . "<figure class=\"wp-block-image size-large\"><img src=\"https://spallravel.example{{path:$key:$size}}\" alt=\"$alt\" class=\"wp-image-{{id:$key}}\"/>$caption</figure>\n"
        . '<!-- /wp:image -->';
}

/** A reusable block: only the number of the post that holds it. */
function reusable(string $key): string
{
    return "<!-- wp:block {\"ref\":{{id:$key}}} /-->";
}

/** The blocks of one body, with a blank line between them. */
function body(string ...$blocks): string
{
    return implode("\n\n", $blocks);
}
