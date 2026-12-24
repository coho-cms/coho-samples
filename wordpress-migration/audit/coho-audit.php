<?php

/**
 * Counts what is in a WordPress site, before anybody decides where it should go.
 *
 *     wp --require=coho-audit.php coho audit
 *     wp --require=coho-audit.php coho audit --format=json > audit.json
 *
 * It is one file. It only reads: it writes no row, and sends nothing anywhere. It prints no
 * login, email address, or password. It does print titles and slugs that are used twice, and
 * those can be people's names. It needs WordPress 6.5 or later, and no Coho account.
 */

namespace Coho\WordPress;

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

final class Audit
{
    /** What Coho keeps as an asset. Anything else needs another home. */
    private const ASSET_TYPES = [
        'image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/avif', 'image/heic', 'image/svg+xml',
        'video/mp4', 'video/quicktime', 'video/webm', 'audio/mpeg', 'audio/wav', 'application/pdf',
    ];

    /** Posts WordPress and its plugins keep for themselves. */
    private const NOT_CONTENT = ['revision', 'nav_menu_item', 'attachment', 'customize_changeset', 'oembed_cache', 'custom_css', 'user_request', 'acf-field', 'acf-field-group'];

    /** @var array<string, mixed> field definitions, by key */
    private array $fields = [];

    /** @return array<string, mixed> */
    public function run(): array
    {
        return [
            'site' => $this->site(),
            'content' => $this->content(),
            'bodies' => $this->bodies(),
            'custom_fields' => $this->customFields(),
            'terms' => $this->terms(),
            'media' => $this->media(),
            'names' => $this->names(),
            'structure' => $this->structure(),
            'seo' => $this->seo(),
            'people_and_comments' => $this->peopleAndComments(),
            'damage' => $this->damage(),
            'other_tables' => $this->otherTables(),
        ];
    }

    /* THE SITE */
    /* THE SITE */
    /* THE SITE */

    private function site(): array
    {
        $plugins = [];
        foreach ((array) get_option('active_plugins', []) as $file) {
            $data = get_file_data(WP_PLUGIN_DIR . "/$file", ['name' => 'Plugin Name', 'version' => 'Version']);
            $plugins[$data['name'] ?: $file] = $data['version'];
        }
        ksort($plugins);

        return [
            'wordpress' => get_bloginfo('version'),
            'address' => (string) get_option('home'),
            'theme' => wp_get_theme()->get('Name'),
            'plugins' => $plugins,
            'permalinks' => (string) get_option('permalink_structure'),
            'time_zone' => wp_timezone_string(),
            'language' => get_bloginfo('language'),
            'more_languages' => match (true) {
                function_exists('pll_languages_list') => 'Polylang: ' . implode(', ', pll_languages_list()),
                defined('ICL_SITEPRESS_VERSION') => 'WPML',
                default => 'none found',
            },
        ];
    }

    private function content(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("SELECT post_type, post_status, COUNT(*) AS n FROM $wpdb->posts GROUP BY 1, 2 ORDER BY 1, 2");
        $types = [];
        foreach ($rows as $row) {
            $types[$row->post_type]['statuses'][$row->post_status] = (int) $row->n;
        }
        foreach ($types as $type => &$entry) {
            $object = get_post_type_object($type);
            $entry['registered'] = $object !== null;
            $entry['in_rest_api'] = (bool) ($object->show_in_rest ?? false);
        }

        return $types;
    }

    /* BODIES */
    /* BODIES */
    /* BODIES */

    private function bodies(): array
    {
        $home = preg_replace('/^www\./', '', (string) wp_parse_url((string) get_option('home'), PHP_URL_HOST));
        $kinds = $blocks = $noHtml = $reused = $shortcodes = $links = $embeds = $builders = [];
        $breaks = ['more' => 0, 'next_page' => 0];
        $tables = ['simple' => 0, 'merged_cells' => 0];

        foreach ($this->posts() as $post) {
            $body = $post->post_content;
            $builder = get_post_meta((int) $post->ID, '_elementor_edit_mode', true) === 'builder';
            $kind = $builder ? 'page builder' : $this->kind($body);
            $kinds[$post->post_type][$kind] = ($kinds[$post->post_type][$kind] ?? 0) + 1;
            if ($builder) {
                $data = json_decode((string) get_post_meta((int) $post->ID, '_elementor_data', true), true);
                $this->widgets(is_array($data) ? $data : [], $builders, $shortcodes);
                continue;
            }

            $this->blocks(parse_blocks($body), $blocks, $noHtml, $reused);
            $this->shortcodes($body, $shortcodes);
            $breaks['more'] += preg_match('/<!--more/', $body);
            $breaks['next_page'] += substr_count($body, '<!--nextpage-->');
            foreach (preg_split('/(?=<table)/', $body) as $part) {
                if (str_starts_with($part, '<table')) {
                    $tables[preg_match('/(?:col|row)span=/', $part) ? 'merged_cells' : 'simple']++;
                }
            }
            if (preg_match_all('~^\s*(https?://\S+)\s*$~m', $body, $m) && !has_blocks($body)) {
                $embeds = array_merge($embeds, $m[1]);
            }
            preg_match_all('/\b(?:href|src)="([^"]+)"/', $body, $m);
            foreach ($m[1] as $url) {
                $group = $this->link($url, $home);
                $links[$group] = ($links[$group] ?? 0) + 1;
            }
        }
        foreach ([&$blocks, &$noHtml, &$links, &$builders] as &$counts) {
            arsort($counts);
        }
        ksort($shortcodes);

        return [
            'kinds' => $kinds,
            'blocks' => $blocks,
            'blocks_with_no_saved_html' => $noHtml,
            'reused_blocks' => $reused,
            'shortcodes' => $shortcodes,
            'page_builder_widgets' => $builders,
            'addresses_that_embed' => count($embeds),
            'tables' => $tables,
            'breaks' => $breaks,
            'links' => $links,
        ];
    }

    private function kind(string $body): string
    {
        if (trim($body) === '') {
            return 'empty';
        }
        if (!has_blocks($body)) {
            return 'classic';
        }
        foreach (parse_blocks($body) as $block) {
            if ($block['blockName'] === null && trim($block['innerHTML']) !== '') {
                return 'classic and blocks';
            }
        }

        return 'blocks';
    }

    private function blocks(array $parsed, array &$blocks, array &$noHtml, array &$reused): void
    {
        foreach ($parsed as $block) {
            $name = $block['blockName'];
            if ($name === null) {
                continue;
            }
            $blocks[$name] = ($blocks[$name] ?? 0) + 1;
            if ($name === 'core/block') {
                $ref = (int) ($block['attrs']['ref'] ?? 0);
                $reused[$ref]['title'] = get_the_title($ref);
                $reused[$ref]['uses'] = ($reused[$ref]['uses'] ?? 0) + 1;
            } elseif (trim($block['innerHTML']) === '' && $block['innerBlocks'] === []) {
                $noHtml[$name] = ($noHtml[$name] ?? 0) + 1;
            }
            $this->blocks($block['innerBlocks'], $blocks, $noHtml, $reused);
        }
    }

    /**
     * Shortcodes in use, with where each one's code is. A name nobody registers is left out,
     * since prose has square brackets in it too, unless it is written with a closing tag.
     */
    private function shortcodes(string $body, array &$found): void
    {
        global $shortcode_tags;

        $body = preg_replace('/<!-- wp:.*?-->/s', '', $body);
        preg_match_all('/\[([a-z][a-z0-9_-]*)(?=[\s\]\/])/i', $body, $open);
        preg_match_all('/\[\/([a-z][a-z0-9_-]*)\]/i', $body, $close);
        $opened = array_count_values($open[1]);
        $closed = array_count_values($close[1]);

        foreach (array_unique([...array_keys($opened), ...array_keys($closed)]) as $name) {
            $known = isset($shortcode_tags[$name]);
            if (!$known && !isset($closed[$name])) {
                continue;
            }
            $found[$name] ??= ['uses' => 0, 'code' => $known ? $this->source($shortcode_tags[$name]) : 'nothing registers it', 'closed_without_opening' => 0];
            $found[$name]['uses'] += $opened[$name] ?? 0;
            $found[$name]['closed_without_opening'] += max(0, ($closed[$name] ?? 0) - ($opened[$name] ?? 0));
        }
    }

    private function widgets(array $elements, array &$widgets, array &$shortcodes): void
    {
        foreach ($elements as $element) {
            if (($element['elType'] ?? '') === 'widget') {
                $name = $element['widgetType'] ?? 'unknown';
                $widgets[$name] = ($widgets[$name] ?? 0) + 1;
                foreach (['shortcode', 'editor', 'html'] as $setting) {
                    $this->shortcodes((string) ($element['settings'][$setting] ?? ''), $shortcodes);
                }
            }
            $this->widgets($element['elements'] ?? [], $widgets, $shortcodes);
        }
    }

    private function link(string $url, string $home): string
    {
        $parts = wp_parse_url($url);
        $host = $parts['host'] ?? '';
        $isFile = str_contains($parts['path'] ?? '', '/wp-content/uploads/');
        $what = $isFile ? 'file' : 'page';
        if ($host === '') {
            return "own $what, no address";
        }
        if ($host !== $home && !str_ends_with($host, ".$home")) {
            return 'another site';
        }
        if (preg_match('/^p(?:age_id)?=\d+$/', $parts['query'] ?? '')) {
            return "own page, by number ({$parts['scheme']}://$host)";
        }

        return "own $what, {$parts['scheme']}://$host";
    }

    /* CUSTOM FIELDS */
    /* CUSTOM FIELDS */
    /* CUSTOM FIELDS */

    /**
     * ACF and Secure Custom Fields. Each value has a partner row, named the same with an
     * underscore in front, that holds the key of the field it belongs to.
     */
    private function customFields(): array
    {
        global $wpdb;

        if (function_exists('acf_get_field_groups')) {
            foreach (acf_get_field_groups() as $group) {
                $this->define(acf_get_fields($group) ?: [], $group['title']);
            }
        }

        $rows = $wpdb->get_results("
            SELECT p.post_type AS place, v.meta_key AS name, k.meta_value AS field, COUNT(*) AS n, SUM(v.meta_value <> '') AS filled
              FROM $wpdb->postmeta v
              JOIN $wpdb->postmeta k ON k.post_id = v.post_id AND k.meta_key = CONCAT('_', v.meta_key) AND k.meta_value LIKE 'field\\_%'
              JOIN $wpdb->posts p ON p.ID = v.post_id AND p.post_type <> 'revision'
             GROUP BY 1, 2, 3
             UNION ALL
            SELECT CONCAT('term: ', t.taxonomy), v.meta_key, k.meta_value, COUNT(*), SUM(v.meta_value <> '')
              FROM $wpdb->termmeta v
              JOIN $wpdb->termmeta k ON k.term_id = v.term_id AND k.meta_key = CONCAT('_', v.meta_key) AND k.meta_value LIKE 'field\\_%'
              JOIN $wpdb->term_taxonomy t ON t.term_id = v.term_id
             GROUP BY 1, 2, 3
             UNION ALL
            SELECT 'options page', v.option_name, k.option_value, COUNT(*), SUM(v.option_value <> '')
              FROM $wpdb->options v
              JOIN $wpdb->options k ON k.option_name = CONCAT('_', v.option_name) AND k.option_value LIKE 'field\\_%'
             GROUP BY 1, 2, 3
             ORDER BY 1, 2
        ");
        $used = $orphans = [];
        foreach ($rows as $row) {
            // milestones_0_date and milestones_1_date are one field.
            $name = preg_replace('/_\d+(?=_)/', '_*', $row->name);
            if (!isset($this->fields[$row->field])) {
                $orphans[$row->place][$name] = ($orphans[$row->place][$name] ?? 0) + (int) $row->n;
                continue;
            }
            $entry = &$used[$row->place][$name];
            $entry ??= ['type' => $this->fields[$row->field]['type'], 'group' => $this->fields[$row->field]['group'], 'values' => 0, 'empty' => 0];
            $entry['values'] += (int) $row->filled;
            $entry['empty'] += (int) $row->n - (int) $row->filled;
            unset($entry);
        }

        // What is left is meta that no field describes: other plugins', and the theme's.
        $other = $wpdb->get_results("
            SELECT v.meta_key AS name, COUNT(*) AS n
              FROM $wpdb->postmeta v
              JOIN $wpdb->posts p ON p.ID = v.post_id AND p.post_type NOT IN ('revision', 'nav_menu_item', 'attachment')
         LEFT JOIN $wpdb->postmeta k ON k.post_id = v.post_id AND k.meta_key = CONCAT('_', v.meta_key)
             WHERE k.meta_id IS NULL AND NOT (v.meta_key LIKE '\\_%' AND v.meta_value LIKE 'field\\_%')
             GROUP BY 1 ORDER BY 1
        ");

        return [
            'in_use' => $used,
            'values_with_no_field' => $orphans,
            'other_meta' => array_map('intval', array_column($other, 'n', 'name')),
        ];
    }

    private function define(array $fields, string $group): void
    {
        foreach ($fields as $field) {
            $this->fields[$field['key']] = ['type' => $field['type'], 'group' => $group];
            // A cloned field keeps the key of the field it copies.
            if (isset($field['__key'])) {
                $this->fields[$field['__key']] ??= ['type' => $field['type'], 'group' => $group];
            }
            if (isset($field['_clone'])) {
                $this->fields[$field['_clone']] = ['type' => 'clone', 'group' => $group];
            }
            $this->define($field['sub_fields'] ?? [], $group);
            foreach ($field['layouts'] ?? [] as $layout) {
                $this->define($layout['sub_fields'] ?? [], $group);
            }
        }
    }

    /* TERMS, MEDIA, AND NAMES */
    /* TERMS, MEDIA, AND NAMES */
    /* TERMS, MEDIA, AND NAMES */

    private function terms(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("SELECT x.taxonomy, x.term_id, x.parent, x.count, t.name FROM $wpdb->term_taxonomy x JOIN $wpdb->terms t USING (term_id) WHERE x.taxonomy NOT IN ('language', 'term_language', 'post_translations', 'term_translations') ORDER BY x.taxonomy, t.term_id");
        $parents = array_column($rows, 'parent', 'term_id');
        $report = $names = [];
        foreach ($rows as $row) {
            $depth = 1;
            for ($id = (int) $row->parent; $id && $depth < 50; $id = (int) ($parents[$id] ?? 0)) {
                $depth++;
            }
            $entry = &$report[$row->taxonomy];
            $entry ??= ['terms' => 0, 'levels' => 0, 'unused' => 0, 'registered' => taxonomy_exists($row->taxonomy), 'nearly_the_same' => []];
            $entry['terms']++;
            $entry['levels'] = max($entry['levels'], $depth);
            $entry['unused'] += (int) $row->count === 0 ? 1 : 0;
            unset($entry);
            $names[$row->taxonomy][rtrim(mb_strtolower(trim(html_entity_decode($row->name))), 's')][] = $row->name;
        }
        foreach ($names as $taxonomy => $groups) {
            $report[$taxonomy]['nearly_the_same'] = array_values(array_filter($groups, fn (array $group): bool => count($group) > 1));
        }

        return $report;
    }

    private function media(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("
            SELECT a.ID, a.post_mime_type AS type, f.meta_value AS file, alt.meta_value AS alt, parent.post_status AS parent_status, parent.post_password AS parent_password
              FROM $wpdb->posts a
         LEFT JOIN $wpdb->postmeta f ON f.post_id = a.ID AND f.meta_key = '_wp_attached_file'
         LEFT JOIN $wpdb->postmeta alt ON alt.post_id = a.ID AND alt.meta_key = '_wp_attachment_image_alt'
         LEFT JOIN $wpdb->posts parent ON parent.ID = a.post_parent
             WHERE a.post_type = 'attachment' ORDER BY a.ID
        ");
        $base = wp_upload_dir()['basedir'];
        $types = $names = [];
        $bytes = 0;
        $missing = $private = $elsewhere = [];
        $noAlt = 0;
        foreach ($rows as $row) {
            $types[$row->type] = ($types[$row->type] ?? 0) + 1;
            $names[basename((string) $row->file)][] = (int) $row->ID;
            $path = "$base/$row->file";
            is_file($path) ? $bytes += filesize($path) : $missing[] = (int) $row->ID;
            if (!in_array($row->type, self::ASSET_TYPES, true)) {
                $elsewhere[] = (int) $row->ID;
            }
            if ($row->parent_status !== null && ($row->parent_status !== 'publish' || $row->parent_password !== '')) {
                $private[] = (int) $row->ID;
            }
            $noAlt += str_starts_with($row->type, 'image/') && trim((string) $row->alt) === '' ? 1 : 0;
        }
        arsort($types);

        return [
            'files' => count($rows),
            'original_bytes' => $bytes,
            'types' => $types,
            'types_coho_does_not_store' => $elsewhere,
            'missing_from_disk' => $missing,
            'on_a_page_that_is_not_public' => $private,
            'same_file_name' => array_filter($names, fn (array $ids): bool => count($ids) > 1),
            'images_with_no_alt_text' => $noAlt,
        ];
    }

    /** Names and addresses that would collide, or that no other system will take as they are. */
    private function names(): array
    {
        global $wpdb;

        $titles = $slugs = [];
        $empty = $entities = $encoded = $noGmt = [];
        foreach ($this->posts() as $post) {
            $id = (int) $post->ID;
            trim($post->post_title) === '' ? $empty[] = $id : $titles[$post->post_type][html_entity_decode($post->post_title)][] = $id;
            if (preg_match('/&(?:#\d+|#x[0-9a-f]+|[a-z]+);/i', $post->post_title)) {
                $entities[] = $id;
            }
            if ($post->post_name !== '') {
                $slugs[$post->post_name][] = "$post->post_type $id";
                if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $post->post_name)) {
                    $encoded[] = $id;
                }
            }
            if ($post->post_date_gmt === '0000-00-00 00:00:00') {
                $noGmt[] = $id;
            }
        }
        foreach ($wpdb->get_results("SELECT t.slug, x.taxonomy, x.term_id FROM $wpdb->terms t JOIN $wpdb->term_taxonomy x USING (term_id) WHERE x.taxonomy NOT IN ('nav_menu', 'post_format', 'language', 'term_language', 'post_translations', 'term_translations') ORDER BY x.term_id") as $term) {
            $slugs[$term->slug][] = "$term->taxonomy $term->term_id";
        }

        return [
            'same_title' => array_filter(array_map(
                fn (array $group): array => array_filter($group, fn (array $ids): bool => count($ids) > 1),
                $titles
            )),
            'no_title' => $empty,
            'entities_in_title' => $entities,
            'same_slug' => array_filter($slugs, fn (array $items): bool => count($items) > 1),
            'slugs_to_rebuild' => $encoded,
            'no_gmt_date' => $noGmt,
        ];
    }

    /* EVERYTHING ELSE */
    /* EVERYTHING ELSE */
    /* EVERYTHING ELSE */

    private function structure(): array
    {
        global $wpdb;

        // From the rows: WordPress's own function leaves out an item whose page is in the trash.
        $rows = $wpdb->get_results("
            SELECT t.name AS menu, type.meta_value AS type, target.meta_value AS target
              FROM $wpdb->posts i
              JOIN $wpdb->term_relationships r ON r.object_id = i.ID
              JOIN $wpdb->term_taxonomy x ON x.term_taxonomy_id = r.term_taxonomy_id AND x.taxonomy = 'nav_menu'
              JOIN $wpdb->terms t ON t.term_id = x.term_id
              JOIN $wpdb->postmeta type ON type.post_id = i.ID AND type.meta_key = '_menu_item_type'
              JOIN $wpdb->postmeta target ON target.post_id = i.ID AND target.meta_key = '_menu_item_object_id'
             WHERE i.post_type = 'nav_menu_item' ORDER BY t.name, i.menu_order
        ");
        $menus = [];
        foreach ($rows as $row) {
            $menu = &$menus[$row->menu];
            $menu ??= ['items' => 0, 'links_to' => [], 'links_to_something_not_public' => []];
            $menu['items']++;
            $menu['links_to'][$row->type] = ($menu['links_to'][$row->type] ?? 0) + 1;
            $post = $row->type === 'post_type' ? get_post((int) $row->target) : null;
            if ($row->type === 'post_type' && ($post === null || $post->post_status !== 'publish' || $post->post_password !== '')) {
                $menu['links_to_something_not_public'][] = (int) $row->target;
            }
            unset($menu);
        }

        return [
            'menus' => $menus,
            'widgets' => array_map('count', array_filter((array) get_option('sidebars_widgets', []), 'is_array')),
            'levels_of_pages' => $this->pageLevels(),
            'old_addresses' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->postmeta WHERE meta_key = '_wp_old_slug'"),
            'redirects' => $this->redirects(),
        ];
    }

    private function pageLevels(): int
    {
        global $wpdb;

        $parents = array_map('intval', array_column($wpdb->get_results("SELECT ID, post_parent FROM $wpdb->posts WHERE post_type = 'page' AND post_status <> 'trash'"), 'post_parent', 'ID'));
        $deepest = 0;
        foreach (array_keys($parents) as $id) {
            for ($depth = 0; $id && $depth < 50; $id = $parents[$id] ?? 0) {
                $depth++;
            }
            $deepest = max($deepest, $depth);
        }

        return $deepest;
    }

    /** The Redirection plugin's rules, with those that lead to another rule, or round to themselves. */
    private function redirects(): array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'redirection_items';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return ['rules' => 0];
        }
        $rules = $wpdb->get_results("SELECT url, action_data, regex FROM $table WHERE status = 'enabled' ORDER BY id");
        $to = [];
        foreach ($rules as $rule) {
            if (!$rule->regex) {
                $to[untrailingslashit($rule->url)] = untrailingslashit((string) $rule->action_data);
            }
        }
        $chains = $loops = [];
        foreach ($to as $from => $target) {
            $seen = [$from];
            while (isset($to[$target]) && !in_array($target, $seen, true)) {
                $seen[] = $target;
                $target = $to[$target];
            }
            if (in_array($target, $seen, true)) {
                $loops[] = $from;
            } elseif (count($seen) > 1) {
                $chains[] = $from;
            }
        }

        return ['rules' => count($rules), 'by_pattern' => count(array_filter(array_column($rules, 'regex'))), 'chains' => $chains, 'loops' => $loops];
    }

    private function seo(): array
    {
        global $wpdb;

        $rows = $wpdb->get_results("
            SELECT m.meta_key AS name, m.meta_value AS value
              FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id AND p.post_type <> 'revision'
             WHERE m.meta_key LIKE '\\_yoast\\_wpseo\\_%' AND m.meta_value <> ''
        ");
        $report = ['settings' => [], 'titles_over_60' => 0, 'descriptions_over_160' => 0, 'titles_with_a_template' => 0];
        foreach ($rows as $row) {
            $name = substr($row->name, strlen('_yoast_wpseo_'));
            $report['settings'][$name] = ($report['settings'][$name] ?? 0) + 1;
            $length = mb_strlen(html_entity_decode($row->value));
            if ($name === 'title') {
                $template = str_contains($row->value, '%%');
                $report['titles_with_a_template'] += $template ? 1 : 0;
                $report['titles_over_60'] += !$template && $length > 60 ? 1 : 0;
            } elseif ($name === 'metadesc') {
                $report['descriptions_over_160'] += $length > 160 ? 1 : 0;
            }
        }
        ksort($report['settings']);

        return $report;
    }

    private function peopleAndComments(): array
    {
        global $wpdb;

        $statuses = ['0' => 'waiting', '1' => 'approved'];
        $comments = [];
        foreach ($wpdb->get_results("SELECT comment_approved AS status, COUNT(*) AS n, SUM(comment_parent > 0) AS replies FROM $wpdb->comments GROUP BY 1 ORDER BY 1") as $row) {
            $comments[$statuses[$row->status] ?? $row->status] = (int) $row->n;
            $comments['replies'] = ($comments['replies'] ?? 0) + (int) $row->replies;
        }
        $not = "'" . implode("','", self::NOT_CONTENT) . "'";

        return [
            'logins' => array_filter(count_users()['avail_roles']),
            'logins_that_wrote_something' => (int) $wpdb->get_var("SELECT COUNT(DISTINCT post_author) FROM $wpdb->posts WHERE post_type NOT IN ($not)"),
            'most_by_one_login' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $wpdb->posts WHERE post_type NOT IN ($not) GROUP BY post_author ORDER BY 1 DESC LIMIT 1"),
            'comments' => $comments,
        ];
    }

    private function damage(): array
    {
        global $wpdb;

        $serialized = [];
        foreach ([[$wpdb->options, 'option_name', 'option_value'], [$wpdb->postmeta, 'meta_key', 'meta_value'], [$wpdb->termmeta, 'meta_key', 'meta_value']] as [$table, $name, $value]) {
            foreach ($wpdb->get_results("SELECT $name AS name, $value AS value FROM $table WHERE $value REGEXP '^[aOs]:[0-9]+:'") as $row) {
                if (is_serialized($row->value) && @unserialize($row->value, ['allowed_classes' => false]) === false) {
                    $serialized[] = str_replace($wpdb->prefix, '', $table) . " $row->name";
                }
            }
        }

        $garbled = [];
        foreach ($this->posts() as $post) {
            // UTF-8 that was read as Windows-1252 and saved again.
            if (preg_match('/â€|Ã[\x{80}-\x{BF}©¨¶¼¤Ÿ]|Â[\x{A0}-\x{BF}]/u', $post->post_title . $post->post_content)) {
                $garbled[] = (int) $post->ID;
            }
        }

        return ['serialized_values_that_do_not_open' => $serialized, 'garbled_characters' => $garbled];
    }

    private function otherTables(): array
    {
        global $wpdb;

        $core = $wpdb->tables('all', true);
        $tables = [];
        foreach ($wpdb->get_col($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix) . '%')) as $table) {
            if (!in_array($table, $core, true)) {
                $tables[$table] = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$table`");
            }
        }

        return array_filter($tables);
    }

    /* HELPERS */
    /* HELPERS */
    /* HELPERS */

    /** Every post that is content, in batches, so a large site fits in memory. */
    private function posts(): \Generator
    {
        global $wpdb;

        $not = "'" . implode("','", self::NOT_CONTENT) . "'";
        for ($last = 0; ;) {
            $rows = $wpdb->get_results($wpdb->prepare("
                SELECT ID, post_type, post_status, post_title, post_name, post_content, post_date_gmt
                  FROM $wpdb->posts
                 WHERE ID > %d AND post_type NOT IN ($not) AND post_status NOT IN ('trash', 'auto-draft')
                 ORDER BY ID LIMIT 200", $last));
            if ($rows === []) {
                return;
            }
            foreach ($rows as $row) {
                yield $row;
                $last = (int) $row->ID;
            }
            wp_cache_flush_runtime();
        }
    }

    /** Where a function is written: WordPress, a plugin, or the theme. */
    private function source(callable $callback): string
    {
        if (is_string($callback) && str_contains($callback, '::')) {
            $callback = explode('::', $callback, 2);
        }
        $function = is_array($callback)
            ? new \ReflectionMethod($callback[0], $callback[1])
            : new \ReflectionFunction(\Closure::fromCallable($callback));
        $file = wp_normalize_path((string) $function->getFileName());
        foreach (['theme' => get_theme_root(), 'plugin' => WP_PLUGIN_DIR, 'site plugin' => WPMU_PLUGIN_DIR] as $kind => $folder) {
            if (str_starts_with($file, wp_normalize_path($folder) . '/')) {
                return "$kind " . strtok(substr($file, strlen(wp_normalize_path($folder)) + 1), '/');
            }
        }

        return 'WordPress';
    }
}

/** The report, as indented text. A short group goes on one line. */
function show(array $value, int $depth = 0): void
{
    $plain = fn (mixed $entry): string => match (true) {
        $entry === [] => 'none',
        is_array($entry) => implode(', ', $entry),
        is_bool($entry) => $entry ? 'yes' : 'no',
        default => (string) $entry,
    };
    foreach ($value as $name => $entry) {
        $label = $depth === 0 ? "\n" . strtoupper(str_replace('_', ' ', (string) $name)) : str_repeat('  ', $depth) . $name;
        if (!is_array($entry) || array_filter($entry, 'is_array') === []) {
            $isList = !is_array($entry) || array_is_list($entry);
            $text = $isList ? $plain($entry) : implode(', ', array_map(fn ($key): string => "$key " . $plain($entry[$key]), array_keys($entry)));
            if ($isList || ($depth > 0 && strlen($text) < 100)) {
                \WP_CLI::line("$label: $text");
                continue;
            }
        }
        \WP_CLI::line($label);
        show($entry, $depth + 1);
    }
}

\WP_CLI::add_command('coho audit', function (array $args, array $options): void {
    $report = (new Audit())->run();
    if (($options['format'] ?? 'text') === 'json') {
        echo wp_json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";

        return;
    }
    show($report);
}, [
    'shortdesc' => 'Counts what is in this site: types, blocks, shortcodes, fields, files, and what is broken. Reads only.',
    'synopsis' => [['type' => 'assoc', 'name' => 'format', 'optional' => true, 'default' => 'text', 'options' => ['text', 'json']]],
]);
