<?php

namespace Spall;

/**
 * The time each write happens at. WordPress stamps a post with now, so two builds would
 * differ; this stamps it with the item's own date instead.
 */
final class Clock
{
    private static string $now = '2014-03-03 09:00:00';

    /** Every post written from here on, revisions included, is modified at this local time. */
    public static function set(string $local): void
    {
        self::$now = $local;
    }

    public static function now(): string
    {
        return self::$now;
    }

    public static function start(): void
    {
        $stamp = function (array $data): array {
            $data['post_modified'] = self::$now;
            $data['post_modified_gmt'] = get_gmt_from_date(self::$now);
            // A date within a day of the real one is WordPress's own "now".
            if (abs(strtotime($data['post_date'] . ' UTC') - time()) < 2 * DAY_IN_SECONDS) {
                $data['post_date'] = self::$now;
                $data['post_date_gmt'] = $data['post_date_gmt'] === '0000-00-00 00:00:00'
                    ? $data['post_date_gmt']
                    : get_gmt_from_date(self::$now);
            }

            return $data;
        };
        add_filter('wp_insert_post_data', $stamp, 99);
        add_filter('wp_insert_attachment_data', $stamp, 99);
    }
}
