<?php

// A small blog, as Coho stores it: what the tests read in place of a project.

$post = static fn (string $id, string $slug, array $fields): array => [
    'id' => $id,
    'slug' => $slug,
    'type' => 'blogPost',
    'locale' => 'en-US',
    'fields' => $fields + ['layout' => 'standard', 'tags' => [], 'related' => []],
];

return [
    'ana' => [
        'id' => 'ana',
        'slug' => 'ana-reyes',
        'type' => 'teamMember',
        'locale' => 'en-US',
        'fields' => [
            'fullName' => 'Ana Reyes',
            'title' => 'Principal engineer',
            'disciplines' => ['structures'],
            'bio' => 'Ana has spent **twenty years** on bridges.',
            'yearsExperience' => 20,
        ],
    ],
    'bridges' => [
        'id' => 'bridges',
        'slug' => 'bridges',
        'type' => 'tag',
        'fields' => ['name' => 'Bridges'],
    ],
    'inspection' => [
        'id' => 'inspection',
        'slug' => 'inspection',
        'type' => 'tag',
        'fields' => ['name' => 'Inspection'],
    ],
    'post-1' => $post('post-1', 'inspecting-a-truss-bridge', [
        'title' => 'Inspecting a truss bridge',
        'summary' => 'What we look for, member by member.',
        'body' => "## Start at the bearings\n\nRust <em>hides</em> where water sits.\n\n<script>alert('no')</script>",
        'publishedAt' => '2026-10-01T09:00:00Z',
        'author' => 'ana',
        'tags' => ['bridges', 'inspection', 'gone'],
        'related' => ['post-2'],
        'readingMinutes' => 6,
        'featured' => true,
        'seoDescription' => 'A field guide to truss bridge inspection.',
    ]),
    'post-2' => $post('post-2', 'reading-a-load-rating', [
        'title' => 'Reading a load rating',
        'summary' => 'The numbers on the plate, and what they promise.',
        'body' => 'A rating is a promise with conditions.',
        'publishedAt' => '2026-09-12T09:00:00Z',
        'layout' => 'wide',
    ]),
];
