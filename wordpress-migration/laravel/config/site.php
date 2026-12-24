<?php

// What the site says that is not in Coho yet. In WordPress these are its settings and its
// menus, and they are the next part of the migration.
return [
    'name' => 'Spall & Ravel Associates',
    'description' => 'A small civil engineering practice. We look before we draw.',

    // Posts on one page of a list, as WordPress had it: its /page/2/ addresses depend on it.
    'per_page' => 10,

    // How long the list of addresses is kept, in seconds. A new page can take this long to answer.
    'routes_seconds' => (int) env('ROUTES_SECONDS', 60),

    // An address, and what the menu calls it.
    'menu' => [
        '/about/' => 'About',
        '/services/' => 'Services',
        '/projects/' => 'Projects',
        '/notes/' => 'Field notes',
        '/contact/' => 'Contact',
    ],
    'footer' => [
        '/downloads/' => 'Downloads',
        '/careers/' => 'Careers',
        '/site-visits/' => 'Site visits',
    ],
];
