<?php

/**
 * The database holds the firm's own address, https://spallravel.example, as a client's
 * would. This rewrites it to the local one in pages sent to a browser, so links and images
 * work here. It changes no stored row, and a command never goes through it.
 */
add_action('template_redirect', function (): void {
    ob_start(fn (string $html): string => preg_replace(
        '~https?:(\\\\?/\\\\?/)(www\.|staging\.)?spallravel\.example~',
        str_replace('//', '$1', home_url()),
        $html
    ) ?? $html);
}, 0);

// Polylang keeps the home page's address for each language, and the one that it kept is the
// firm's. This has it work the address out each time, so that /de/ is here too.
define('PLL_CACHE_HOME_URL', false);
