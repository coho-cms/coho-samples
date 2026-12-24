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
 * though an address that somebody wrote on a page is part of the page and does. A
 * post with a password says that it has one, and not what it is.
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
    }

    private function site(): void
    {
        $this->write('site', [
            'address' => untrailingslashit((string) get_option('home')),
            'name' => (string) get_option('blogname'),
            'language' => get_bloginfo('language'),
            'time_zone' => wp_timezone_string(),
            'uploads' => wp_get_upload_dir()['baseurl'],
        ]);
    }

    private function users(): void
    {
        foreach (get_users(['orderby' => 'ID']) as $user) {
            $this->write('user', ['id' => $user->ID, 'name' => $user->display_name]);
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
            $path = (string) get_attached_file((int) $post->ID);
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
                'file' => (string) get_post_meta((int) $post->ID, '_wp_attached_file', true),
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
                'html' => $block['blockName'] === null ? wpautop($block['innerHTML']) : trim($block['innerHTML']),
                'inner' => $this->blocks($block['innerBlocks']),
            ];
        }

        return $out;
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
