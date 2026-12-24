<?php

/**
 * The commands that build the site and check it:
 *
 *     wp spall seed    write every item, in the order the firm wrote them
 *     wp spall languages, and then `wp spall german`: the German half, which came later
 *     wp spall keys    every item's key, with where it is, as JSON
 *     wp spall item    one item's rows, by its key, as JSON
 *     wp spall test    whether each pattern is stored the way the catalog says
 *     wp spall print   a digest of each table, to compare two builds
 */

namespace Spall;

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

require __DIR__ . '/blocks.php';
require __DIR__ . '/Clock.php';
require __DIR__ . '/Seeder.php';
require __DIR__ . '/Site.php';
require __DIR__ . '/German.php';
require __DIR__ . '/Report.php';

\WP_CLI::add_command('spall seed', function (): void {
    $started = microtime(true);
    $eras = array_map(
        fn (string $era): array => require __DIR__ . "/eras/$era.php",
        ['2014', '2017', '2019', '2021', '2023', '2024', '2026']
    );
    $seeder = new Seeder($eras);
    $seeder->run();
    (new Site($seeder))->run();
    \WP_CLI::success(sprintf('Seeded %d items in %.1f seconds.', count(Report::keys()), microtime(true) - $started));
});

\WP_CLI::add_command('spall languages', function (): void {
    German::languages();
});

\WP_CLI::add_command('spall german', function (): void {
    $seeder = new Seeder([require __DIR__ . '/eras/2024-german.php']);
    (new German($seeder, new Site($seeder)))->run();
    \WP_CLI::success(sprintf('Added the German half. There are %d items now.', count(Report::keys())));
});

\WP_CLI::add_command('spall keys', function (): void {
    echo wp_json_encode(Report::keys(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
});

\WP_CLI::add_command('spall item', function (array $args): void {
    $items = array_combine($args, array_map(Report::item(...), $args));
    echo wp_json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
}, ['synopsis' => [['type' => 'positional', 'name' => 'key', 'repeating' => true]]]);

\WP_CLI::add_command('spall test', function (array $args, array $options): void {
    $results = require __DIR__ . '/../tests/storage.php';
    if (($options['format'] ?? '') === 'json') {
        echo wp_json_encode($results), "\n";

        return;
    }
    $failed = 0;
    foreach ($results as $pattern => $claims) {
        foreach ($claims as $claim => $holds) {
            \WP_CLI::line(($holds ? '  ok  ' : 'FAIL  ') . "$pattern  $claim");
            $failed += $holds ? 0 : 1;
        }
    }
    $failed ? \WP_CLI::error("$failed do not hold.") : \WP_CLI::success(count($results) . ' patterns are stored as the catalog says.');
});

\WP_CLI::add_command('spall print', function (): void {
    foreach (Report::digests() as $table => $digest) {
        echo "$table $digest\n";
    }
});
