<?php

// What the site says that is not in Coho yet. In WordPress these are its settings, and they are
// a later part of the migration.
return [
    'name' => 'Spall & Ravel Associates',
    'description' => 'A small civil engineering practice. We look before we draw.',

    // Posts on one page of a list, as WordPress had it: its /page/2/ addresses depend on it.
    'per_page' => 10,

    // How long the addresses, the redirects, and the menus are kept, in seconds. A new page, or a
    // change to a menu, can take this long to show.
    'keep_seconds' => (int) env('KEEP_SECONDS', 60),
];
