<?php

namespace Spall;

/** What the site holds: every key, and a digest of each table. */
final class Report
{
    /** Post types and options WordPress and its plugins write for themselves. */
    private const NOT_CONTENT = ['customize_changeset', 'oembed_cache', 'user_request', 'wp_global_styles'];

    /** What is kept in options and tables, which have no place for a key of their own. */
    private const SETTINGS = [
        'site-settings-page' => 'options_phone',
        'site-widgets' => 'sidebars_widgets',
        'site-title-templates' => 'wpseo_titles',
        'site-redirects' => 'redirection_options',
        'site-theme-options' => 'spall_theme_options',
    ];

    /** @return array<string, array{table: string, id: int, type: string, status: string, date: string, title: string}> */
    public static function keys(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("
            SELECT m.meta_value AS `key`, 'posts' AS `table`, p.ID AS id, p.post_type AS type, p.post_status AS status, LEFT(p.post_date, 10) AS date, p.post_title AS title
              FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id
             WHERE m.meta_key = '_fixture_key' AND p.post_type <> 'revision'
            UNION ALL
            SELECT m.meta_value, 'terms', t.term_id, t.taxonomy, '', '', n.name
              FROM $wpdb->termmeta m JOIN $wpdb->term_taxonomy t ON t.term_id = m.term_id JOIN $wpdb->terms n ON n.term_id = m.term_id
             WHERE m.meta_key = '_fixture_key'
            UNION ALL
            SELECT m.meta_value, 'users', u.ID, 'user', '', LEFT(u.user_registered, 10), u.display_name
              FROM $wpdb->usermeta m JOIN $wpdb->users u ON u.ID = m.user_id
             WHERE m.meta_key = '_fixture_key'
            UNION ALL
            SELECT m.meta_value, 'comments', c.comment_ID, 'comment', c.comment_approved, LEFT(c.comment_date, 10), LEFT(c.comment_content, 60)
              FROM $wpdb->commentmeta m JOIN $wpdb->comments c ON c.comment_ID = m.comment_id
             WHERE m.meta_key = '_fixture_key'
            ORDER BY `table`, id
        ", ARRAY_A);

        $keys = [];
        foreach ($rows as $row) {
            $key = $row['key'];
            unset($row['key']);
            $keys[$key] = ['id' => (int) $row['id']] + $row;
        }

        foreach (self::SETTINGS as $key => $option) {
            if (get_option($option) !== false || $wpdb->get_var($wpdb->prepare("SELECT 1 FROM $wpdb->options WHERE option_name = %s", $option))) {
                $keys[$key] = ['id' => 0, 'table' => 'options', 'type' => 'setting', 'status' => '', 'date' => '', 'title' => $option];
            }
        }

        return $keys;
    }

    /** One item as the database has it: its row, and every meta row. */
    public static function item(string $key): array
    {
        global $wpdb;

        $found = self::keys()[$key] ?? \WP_CLI::error("No item has the key $key.");
        [$column, $metaTable, $metaColumn] = match ($found['table']) {
            'posts' => ['ID', $wpdb->postmeta, 'post_id'],
            'terms' => ['term_id', $wpdb->termmeta, 'term_id'],
            'comments' => ['comment_ID', $wpdb->commentmeta, 'comment_id'],
            default => \WP_CLI::error("$key is in the {$found['table']} table, which this does not show."),
        };
        $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}{$found['table']} WHERE $column = %d", $found['id']), ARRAY_A);
        $meta = $wpdb->get_results($wpdb->prepare("SELECT meta_key, meta_value FROM $metaTable WHERE $metaColumn = %d ORDER BY meta_key", $found['id']), ARRAY_N);

        return ['row' => $row, 'meta' => array_column($meta, 1, 0)];
    }

    /**
     * One digest per table. It leaves out what is made new on every install: password
     * hashes, salts, caches, and the times plugins note for themselves.
     *
     * @return array<string, string>
     */
    public static function digests(): array
    {
        global $wpdb;

        $not = "'" . implode("','", self::NOT_CONTENT) . "'";
        $queries = [
            'posts' => "SELECT * FROM $wpdb->posts WHERE post_type NOT IN ($not) ORDER BY ID",
            'postmeta' => "SELECT post_id, meta_key, meta_value FROM $wpdb->postmeta
                            WHERE meta_key NOT IN ('_edit_lock', '_elementor_css', '_elementor_page_assets', '_elementor_element_cache')
                            ORDER BY post_id, meta_key, meta_value",
            // Polylang names a group of translations after the time it was made.
            'terms' => "SELECT term_id, IF(name LIKE 'pll\\_%' AND CHAR_LENGTH(name) = 17, 'a group', name), IF(slug LIKE 'pll\\_%' AND CHAR_LENGTH(slug) = 17, 'a group', slug), term_group FROM $wpdb->terms ORDER BY term_id",
            'termmeta' => "SELECT term_id, meta_key, meta_value FROM $wpdb->termmeta ORDER BY term_id, meta_key",
            'term_taxonomy' => "SELECT * FROM $wpdb->term_taxonomy ORDER BY term_taxonomy_id",
            'term_relationships' => "SELECT * FROM $wpdb->term_relationships ORDER BY object_id, term_taxonomy_id",
            'users' => "SELECT ID, user_login, user_email, user_registered, display_name FROM $wpdb->users ORDER BY ID",
            'comments' => "SELECT * FROM $wpdb->comments ORDER BY comment_ID",
            'options' => "SELECT option_name, option_value FROM $wpdb->options
                           WHERE option_name LIKE 'options\\_%' OR option_name LIKE '\\_options\\_%' OR option_name LIKE 'spall\\_%'
                              OR option_name LIKE 'widget\\_%'
                              OR option_name IN ('blogname', 'blogdescription', 'permalink_structure', 'timezone_string',
                                                 'sticky_posts', 'page_on_front', 'page_for_posts', 'wpseo_titles', 'sidebars_widgets')
                           ORDER BY option_name",
            'redirects' => "SELECT id, url, action_type, action_code, action_data, match_type, regex, status, position
                              FROM {$wpdb->prefix}redirection_items ORDER BY id",
        ];

        return array_map(fn (string $sql): string => md5(wp_json_encode($wpdb->get_results($sql, ARRAY_N))), $queries);
    }
}
