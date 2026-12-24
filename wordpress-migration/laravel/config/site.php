<?php

// How this site behaves. What it says is in Coho, in the entry called site-settings.
return [
    // The languages it is in, by the name that Coho has for each, with the site's own first. Which
    // address is in which is in Coho. The words in the views are in lang/, in a file for each.
    'languages' => ['en-US' => 'English', 'de-DE' => 'Deutsch'],

    // Posts on one page of a list, as WordPress had it: its /page/2/ addresses depend on it.
    'per_page' => 10,

    // How long the addresses, the redirects, the menus, and the settings are kept, in seconds. A
    // new page, or a change to one of the others, can take this long to show.
    'keep_seconds' => (int) env('KEEP_SECONDS', 60),

    // Where the answers to a form go. It is here and not in Coho, so that nobody who edits words
    // can send people's details somewhere else.
    'enquiries_to' => env('ENQUIRIES_TO'),
];
