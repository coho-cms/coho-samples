<?php

/**
 * Writes down what is in a WordPress site, one JSON object to a line, and decides nothing.
 *
 *     wp --require=coho-extract.php coho extract > site.jsonl
 *
 * It runs inside WordPress because WordPress knows things its database does not: which
 * definition a custom field answers to, what an old post's paragraphs are, and what an
 * item's address is. Everything after this step is a program that reads a file.
 *
 * It only reads. No login, password, comment, or address from an account goes into the output,
 * though an address that somebody wrote on a page is part of the page and does. The page of an
 * author's posts goes in too, which anybody can open. A post with a password says that it has
 * one, and not what it is.
 */

namespace Coho\WordPress;

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

final class Extract
{
    /** Posts WordPress and its plugins keep for themselves. Attachments have a kind of their own. */
    private const NOT_CONTENT = ['revision', 'attachment', 'customize_changeset', 'oembed_cache', 'custom_css', 'user_request', 'acf-field', 'acf-field-group'];

    /** @var array<string, true> the field groups already written */
    private array $groups = [];

    public function run(): void
    {
        $this->site();
        $this->users();
        $this->terms();
        $this->attachments();
        $this->posts();
        $this->redirects();
    }

    private function site(): void
    {
        $this->write('site', [
            'address' => untrailingslashit((string) get_option('home')),
            'name' => (string) get_option('blogname'),
            'language' => get_bloginfo('language'),
            'time_zone' => wp_timezone_string(),
            'uploads' => wp_get_upload_dir()['baseurl'],
            // Two pages that are not only pages: the home page, and the one that lists the posts.
            'front_page' => (int) get_option('page_on_front'),
            'posts_page' => (int) get_option('page_for_posts'),
            // The lists WordPress makes with no page behind them, such as every project.
            'archives' => (object) $this->archives(),
            // Which menu the theme puts where. A menu in no place is on no page.
            'menus' => (object) array_filter(array_map('intval', get_nav_menu_locations())),
            'sticky' => array_map('intval', (array) get_option('sticky_posts', [])),
            // Brackets are only a shortcode when something answers to the name.
            'shortcodes' => array_keys($GLOBALS['shortcode_tags']),
            'options' => (object) $this->options(),
        ]);
    }

    private function archives(): array
    {
        $archives = [];
        foreach (get_post_types(['public' => true], 'objects') as $type) {
            $address = $type->has_archive ? get_post_type_archive_link($type->name) : false;
            if ($address) {
                $archives[$type->name] = ['url' => $address, 'name' => $type->labels->archives === $type->labels->all_items ? $type->labels->name : $type->labels->archives];
            }
        }

        return $archives;
    }

    /** What the site's own options pages hold, which shortcodes and templates print. */
    private function options(): array
    {
        $values = [];
        foreach (function_exists('acf_get_options_pages') ? (acf_get_options_pages() ?: []) : [] as $page) {
            foreach (acf_get_field_groups(['options_page' => $page['menu_slug']]) as $group) {
                foreach (acf_get_fields($group) ?: [] as $field) {
                    $values[$field['name']] = get_option("options_{$field['name']}");
                }
            }
        }

        return $values;
    }

    private function users(): void
    {
        foreach (get_users(['orderby' => 'ID']) as $user) {
            $wrote = (int) count_user_posts($user->ID, 'post', true);
            $this->write('user', [
                'id' => $user->ID,
                'name' => $user->display_name,
                'posts' => $wrote,
                // The page of somebody's posts, which anybody can open. Nobody else has one.
                'url' => $wrote > 0 ? get_author_posts_url($user->ID) : '',
                'meta' => (object) array_filter(['_fixture_key' => get_user_meta($user->ID, '_fixture_key', true)]),
            ]);
        }
    }

    private function terms(): void
    {
        global $wpdb;

        // Read as rows: get_terms() leaves out a taxonomy whose plugin has been turned off.
        $terms = $wpdb->get_results(
            "SELECT t.term_id, t.name, t.slug, x.taxonomy, x.description, x.parent, x.count
               FROM $wpdb->terms t JOIN $wpdb->term_taxonomy x USING (term_id) ORDER BY t.term_id, x.taxonomy"
        );
        foreach ($terms as $term) {
            $registered = taxonomy_exists($term->taxonomy);
            $address = $registered ? get_term_link((int) $term->term_id, $term->taxonomy) : '';
            $this->write('term', [
                'id' => (int) $term->term_id,
                'type' => $term->taxonomy,
                'name' => $term->name,
                'slug' => $term->slug,
                'description' => $term->description,
                'parent' => (int) $term->parent,
                'count' => (int) $term->count,
                'url' => is_string($address) ? $address : '',
                'fields' => $registered ? $this->groupsFor(['taxonomy' => $term->taxonomy]) : [],
            ] + $this->meta(get_term_meta((int) $term->term_id)));
        }
    }

    private function attachments(): void
    {
        foreach ($this->rows("post_type = 'attachment'") as $post) {
            // WordPress shrinks a large picture, and calls the small one the file. This is the other.
            $path = (string) (wp_get_original_image_path((int) $post->ID) ?: get_attached_file((int) $post->ID));
            $file = (string) get_post_meta((int) $post->ID, '_wp_attached_file', true);
            $there = $path !== '' && is_file($path);
            $parent = (int) $post->post_parent;
            $sizes = wp_get_attachment_metadata((int) $post->ID)['sizes'] ?? [];
            $this->write('attachment', [
                'id' => (int) $post->ID,
                'slug' => $post->post_name,
                'title' => $post->post_title,
                'caption' => $post->post_excerpt,
                'description' => $post->post_content,
                'alt' => (string) get_post_meta((int) $post->ID, '_wp_attachment_image_alt', true),
                'media_type' => $post->post_mime_type,
                // Relative to the uploads folder, and null when the file has gone missing.
                'file' => $file,
                'original' => $file === '' ? '' : ltrim(dirname($file) . '/' . basename($path), './'),
                'sha256' => $there ? hash_file('sha256', $path) : null,
                'bytes' => $there ? filesize($path) : null,
                'sizes' => array_values(array_unique(array_column($sizes, 'file'))),
                'parent' => $parent,
                // What says whether anybody was meant to see it.
                'parent_status' => $parent ? (string) get_post_field('post_status', $parent, 'raw') : '',
                'parent_has_password' => $parent && get_post_field('post_password', $parent, 'raw') !== '',
            ] + $this->meta(get_post_meta((int) $post->ID)));
        }
    }

    private function posts(): void
    {
        $not = "'" . implode("','", self::NOT_CONTENT) . "'";
        foreach ($this->rows("post_type NOT IN ($not) AND post_status <> 'auto-draft'") as $post) {
            $id = (int) $post->ID;
            $terms = [];
            foreach (get_object_taxonomies($post->post_type) as $taxonomy) {
                $ids = wp_get_object_terms($id, $taxonomy, ['fields' => 'ids', 'orderby' => 'term_id']);
                if (is_array($ids) && $ids !== []) {
                    $terms[$taxonomy] = $ids;
                }
            }
            $this->write('post', [
                'id' => $id,
                'type' => $post->post_type,
                'status' => $post->post_status,
                'has_password' => $post->post_password !== '',
                'slug' => $post->post_name,
                'title' => $post->post_title,
                'excerpt' => $post->post_excerpt,
                'author' => (int) $post->post_author,
                'date' => $post->post_date,
                'date_gmt' => $post->post_date_gmt,
                'modified_gmt' => $post->post_modified_gmt,
                'parent' => (int) $post->post_parent,
                'order' => (int) $post->menu_order,
                'url' => (string) get_permalink($id),
                'terms' => (object) $terms,
                'content' => $post->post_content,
                // Counted, and not read: a revision holds words that somebody took out.
                'revisions' => count(wp_get_post_revisions($id, ['check_enabled' => false])),
                'autosaves' => count(array_filter(wp_get_post_revisions($id, ['check_enabled' => false]), 'wp_is_post_autosave')),
                'blocks' => $this->blocks(parse_blocks($post->post_content)),
                'fields' => $this->groupsFor(['post_id' => $id, 'post_type' => $post->post_type]),
            ] + $this->meta(get_post_meta($id)));
        }
    }

    /**
     * A body as its blocks. Text outside any block is a classic body, which has no paragraphs
     * in the database: WordPress puts them in on the way to the page, and so does this.
     */
    private function blocks(array $blocks): array
    {
        $out = [];
        foreach ($blocks as $block) {
            if ($block['blockName'] === null && trim($block['innerHTML']) === '') {
                continue;
            }
            $out[] = [
                'name' => $block['blockName'] ?? 'classic',
                'attributes' => (object) $block['attrs'],
                'html' => $block['blockName'] === null ? wpautop($block['innerHTML']) : trim($this->html($block)),
                'inner' => $this->blocks($block['innerBlocks']),
            ];
        }

        return $out;
    }

    /** A block's saved HTML, with the blocks inside it in their places. */
    private function html(array $block): string
    {
        $inner = $block['innerBlocks'];
        $html = '';
        foreach ($block['innerContent'] as $part) {
            $html .= $part ?? $this->html(array_shift($inner));
        }

        return $html;
    }

    /**
     * An item's meta, unserialized. A value that will not unserialize is named in `damaged`
     * and kept as it is, for a person. The editor fields are given the paragraphs that the
     * page would give them, in `html`.
     */
    private function meta(array $rows): array
    {
        $meta = $html = [];
        $damaged = [];
        foreach ($rows as $key => $values) {
            $raw = $values[0];
            $value = maybe_unserialize($raw);
            if (is_serialized($raw) && $value === false && $raw !== 'b:0;') {
                $damaged[] = $key;
                $value = $raw;
            }
            $meta[$key] = $value;
            $field = is_string($rows["_$key"][0] ?? null) && function_exists('acf_get_field') ? acf_get_field($rows["_$key"][0]) : null;
            if (($field['type'] ?? '') === 'wysiwyg' && is_string($value)) {
                $html[$key] = wpautop($value);
            }
        }
        ksort($meta);
        sort($damaged);

        return ['meta' => (object) $meta, 'html' => (object) $html, 'damaged' => $damaged];
    }

    /** The keys of the field groups on an item, each group written out once, when first met. */
    private function groupsFor(array $where): array
    {
        if (!function_exists('acf_get_field_groups')) {
            return [];
        }
        $keys = [];
        foreach (acf_get_field_groups($where) as $group) {
            $keys[] = $group['key'];
            if (!isset($this->groups[$group['key']])) {
                $this->groups[$group['key']] = true;
                $this->write('field_group', ['key' => $group['key'], 'title' => $group['title'], 'fields' => $this->definitions(acf_get_fields($group) ?: [])]);
            }
        }

        return $keys;
    }

    /** What a field is, without how the edit screen shows it. */
    private function definitions(array $fields): array
    {
        return array_map(fn (array $field): array => array_filter([
            'name' => $field['name'],
            'label' => $field['label'],
            'type' => $field['type'],
            'fields' => $this->definitions($field['sub_fields'] ?? []),
            'layouts' => array_column(array_map(
                fn (array $layout): array => ['name' => $layout['name'], 'fields' => $this->definitions($layout['sub_fields'] ?? [])],
                array_values($field['layouts'] ?? [])
            ), 'fields', 'name'),
        ]), array_values($fields));
    }

    /**
     * The rules of the Redirection plugin, in the order it tries them. Another plugin keeps
     * its own somewhere else: write a function like this one for it.
     */
    private function redirects(): void
    {
        global $wpdb;

        $table = $wpdb->prefix . 'redirection_items';
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return;
        }
        $rules = $wpdb->get_results(
            "SELECT i.*, g.status AS group_status FROM $table i LEFT JOIN {$wpdb->prefix}redirection_groups g ON g.id = i.group_id ORDER BY g.position, i.position, i.id"
        );
        foreach ($rules as $rule) {
            $this->write('redirect', [
                'id' => (int) $rule->id,
                'enabled' => $rule->status === 'enabled' && $rule->group_status === 'enabled',
                'from' => $rule->url,
                'is_pattern' => (bool) $rule->regex,
                // `url` for an address alone. Anything else also asks about the visitor.
                'match' => $rule->match_type,
                'action' => $rule->action_type,
                'code' => (int) $rule->action_code,
                'to' => (string) $rule->action_data,
            ]);
        }
    }

    private function rows(string $where): array
    {
        global $wpdb;

        return $wpdb->get_results("SELECT * FROM $wpdb->posts WHERE $where ORDER BY ID");
    }

    private function write(string $kind, array $record): void
    {
        $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE;
        echo json_encode(['kind' => $kind] + $record, $flags | JSON_THROW_ON_ERROR), "\n";
    }
}

\WP_CLI::add_command('coho extract', function (): void {
    (new Extract())->run();
}, ['shortdesc' => 'Write down what is in this site, one JSON object to a line. Reads only.']);
