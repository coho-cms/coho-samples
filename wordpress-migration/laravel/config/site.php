<?php

// How this site behaves. What it says is in Coho, in the entry called site-settings.
return [
    // Posts on one page of a list, as WordPress had it: its /page/2/ addresses depend on it.
    'per_page' => 10,

    // How long the addresses, the redirects, the menus, and the settings are kept, in seconds. A
    // new page, or a change to one of the others, can take this long to show.
    'keep_seconds' => (int) env('KEEP_SECONDS', 60),
];
