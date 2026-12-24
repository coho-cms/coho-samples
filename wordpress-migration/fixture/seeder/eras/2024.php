<?php

/**
 * 2024. The Leipzig office opens, and its pages are in English. The German ones came a few
 * weeks later, with Polylang, and are in 2024-german.php.
 */

namespace Spall;

return [
    'media' => [
        ['key' => 'img-leipzig-office', 'id' => 5020, 'source' => '/fixture/media/leipzig-office.jpg', 'date' => '2024-01-15 09:30:00', 'title' => 'Leipzig office', 'slug' => 'leipzig-office-photo', 'author' => 'user-anja', 'alt' => 'A five-floor office building'],
        ['key' => 'img-anja', 'id' => 5021, 'source' => '/fixture/media/anja-vogt.jpg', 'date' => '2024-01-15 09:31:00', 'title' => 'Anja Vogt', 'slug' => 'anja-vogt-photo', 'author' => 'user-anja', 'alt' => 'Anja Vogt'],
    ],

    'posts' => [
        [
            'key' => 'team-anja-vogt', 'id' => 5001, 'type' => 'team_member', 'date' => '2024-01-15 10:00:00', 'author' => 'user-anja', 'image' => 'img-anja',
            'title' => 'Anja Vogt', 'slug' => 'anja-vogt',
            'body' => body(p('Anja opened the Leipzig office with two desks and a theodolite. There are now four desks.')),
            'fields' => ['job_title' => 'Office Lead, Leipzig', 'years_experience' => 14, 'disciplines' => ['highways', 'drainage'], 'login' => '@user-anja'],
        ],
        [
            'key' => 'office-leipzig', 'id' => 5002, 'type' => 'office', 'date' => '2024-01-15 10:10:00', 'author' => 'user-anja', 'image' => 'img-leipzig-office',
            'title' => 'Leipzig', 'slug' => 'leipzig',
            'body' => body(p('Third floor, on the courtyard side. Take the stairs: the elevator is under review.')),
            'fields' => [
                'address' => ['street' => 'Musterstraße 12', 'city' => 'Leipzig', 'postcode' => '00000', 'country' => 'Germany'],
                'phone' => '555-0144', 'is_head_office' => false,
            ],
        ],
        [
            'key' => 'post-leipzig-opens', 'id' => 5010, 'type' => 'post', 'date' => '2024-02-05 09:00:00', 'author' => 'user-anja', 'image' => 'img-leipzig-office',
            'title' => 'We have an office in Leipzig', 'slug' => 'we-have-an-office-in-leipzig',
            'terms' => ['category' => ['cat-news'], 'post_tag' => ['tag-office']],
            'body' => body(p('It has <a href="https://spallravel.example/offices/leipzig/">an address</a>, two desks, and a view of another office.', 'The drains are excellent. We checked before we signed.')),
        ],
    ],
];
