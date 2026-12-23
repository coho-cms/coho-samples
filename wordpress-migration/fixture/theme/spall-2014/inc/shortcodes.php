<?php

// Written for the launch in 2014, and never moved out of the theme.

/** [spall_quote who="Name"]Words[/spall_quote] */
add_shortcode('spall_quote', function ($atts, ?string $content = null): string {
    $atts = shortcode_atts(['who' => ''], $atts, 'spall_quote');
    $who = $atts['who'] === '' ? '' : '<cite>' . esc_html($atts['who']) . '</cite>';

    return '<div class="spall-quote">' . wpautop(wp_kses_post((string) $content)) . $who . '</div>';
});

/** [spall_phone] */
add_shortcode('spall_phone', fn (): string => esc_html((string) get_option('options_phone', '')));
