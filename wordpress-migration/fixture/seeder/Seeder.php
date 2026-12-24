<?php

namespace Spall;

use RuntimeException;
use WP_Error;

/**
 * Writes users, terms, media, and posts, from the era files. Everything goes through
 * WordPress's own functions, so each plugin stores its data the way it does on a real site.
 *
 * It takes two passes. The first gives every item its fixed number; the second fills in
 * whatever points at another item, so an item may name one written later.
 */
final class Seeder
{
    public const HOME = 'https://spallravel.example';

    /** @var array<string, int> the number of each item, by its key */
    private array $ids = [];

    /** @var array<string, string> the uploads path of each file, by its key */
    private array $paths = [];

    /** @param list<array<string, mixed>> $eras */
    public function __construct(private readonly array $eras)
    {
    }

    public function run(): void
    {
        if (get_option('home') !== self::HOME) {
            throw new RuntimeException('This is not the practice site: its home is not ' . self::HOME . '.');
        }
        if (get_option('spall_seeded')) {
            throw new RuntimeException('This site is seeded already. Run `make reset` to build it again.');
        }

        $this->clear();
        Site::settings();
        Clock::start();
        $this->users();
        wp_set_current_user($this->id('user-dev'));
        $this->fieldGroups();
        $this->terms();
        $this->media();
        $posts = $this->all('posts');
        foreach ($posts as $post) {
            $this->insert($post);
        }
        foreach ($posts as $post) {
            $this->finish($post);
        }
        foreach ($posts as $post) {
            $this->history($post);
        }
        update_option('spall_seeded', '1', false);
    }

    /**
     * Adds to a site that is there already, in a second language. An item that has `translates`
     * is a translation of that one, and one that has `german` is a translation of nothing.
     */
    public function resume(): void
    {
        foreach (Report::keys() as $key => $item) {
            if ($item['id'] > 0) {
                $this->remember($key, $item['id']);
                if ($item['type'] === 'attachment') {
                    $this->paths[$key] = '/wp-content/uploads/' . get_post_meta($item['id'], '_wp_attached_file', true);
                }
            }
        }
        Clock::start();
        wp_set_current_user($this->id('user-anja'));
        Clock::set('2024-02-19 09:00:00');
        $this->terms();
        foreach ($this->all('terms') as $term) {
            $id = $this->id($term['key']);
            pll_set_term_language($id, 'de');
            pll_save_term_translations(['en' => $this->id($term['translates']), 'de' => $id]);
        }
        $posts = $this->all('posts');
        foreach ($posts as $post) {
            $this->insert($post);
        }
        foreach ($posts as $post) {
            $this->finish($post);
        }
    }

    public function id(string $key): int
    {
        return $this->ids[$key] ?? throw new RuntimeException("No item has the key $key.");
    }

    public function has(string $key): bool
    {
        return isset($this->ids[$key]);
    }

    public function remember(string $key, int $id): void
    {
        if (isset($this->ids[$key])) {
            throw new RuntimeException("Two items have the key $key.");
        }
        $this->ids[$key] = $id;
    }

    /** Text with `{{id:key}}`, `{{path:key}}`, and `{{path:key:300x200}}` filled in. */
    public function fill(string $text): string
    {
        return preg_replace_callback('/\{\{(id|path):([a-z0-9-]+)(?::(\d+x\d+))?\}\}/', function (array $m): string {
            if ($m[1] === 'id') {
                return (string) $this->id($m[2]);
            }
            $path = $this->paths[$m[2]] ?? throw new RuntimeException("No file has the key {$m[2]}.");

            return isset($m[3]) ? preg_replace('/(\.\w+)$/', "-{$m[3]}$1", $path) : $path;
        }, $text);
    }

    /** A field's value, with each `@key` turned into that item's number. */
    public function value(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->value(...), $value);
        }
        if (is_bool($value)) {
            // What the edit screen sends for a box, ticked or not.
            return $value ? '1' : '0';
        }
        if (!is_string($value)) {
            return $value;
        }

        return preg_match('/^@([a-z0-9-]+)$/', $value, $m) ? $this->id($m[1]) : $this->fill($value);
    }

    /**
     * Fills in custom fields. A field is written by its key: written by name, a new value
     * goes in without the partner row that says which field it belongs to.
     *
     * @param array<string, mixed> $screen where the fields are shown, as the plugin describes it
     * @param array<string, mixed> $values by field name
     */
    public function fields(int|string $object, array $screen, array $values): void
    {
        if ($values === []) {
            return;
        }
        $keys = [];
        foreach (acf_get_field_groups($screen) as $group) {
            foreach (acf_get_fields($group) as $field) {
                $keys[$field['name']] = $field;
            }
        }
        foreach ($values as $name => $value) {
            $field = $keys[$name] ?? throw new RuntimeException("$object has no field called $name.");
            $value = $this->value($value);
            // A cloned field is saved through the field that clones it.
            isset($field['_clone'])
                ? update_field($field['_clone'], [$field['key'] => $value], $object)
                : update_field($field['key'], $value, $object);
        }
    }

    /** @return list<array<string, mixed>> */
    public function all(string $kind): array
    {
        return array_merge(...array_map(fn (array $era): array => $era[$kind] ?? [], $this->eras));
    }

    public static function must(mixed $result, string $what): int
    {
        if ($result instanceof WP_Error) {
            throw new RuntimeException("$what: " . $result->get_error_message());
        }
        if (!$result) {
            throw new RuntimeException("$what: WordPress wrote nothing.");
        }

        return (int) $result;
    }

    /* STEPS */
    /* STEPS */
    /* STEPS */

    /** Takes out what a new WordPress and its plugins come with. */
    private function clear(): void
    {
        foreach (get_posts(['post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1]) as $post) {
            wp_delete_post($post->ID, true);
        }
        // Elementor asks its own server for news, and logs a warning when it gets no answer.
        set_transient('elementor_remote_info_api_data_' . ELEMENTOR_VERSION, ['last_error' => 'offline'], DAY_IN_SECONDS);
        foreach (get_comments(['fields' => 'ids']) as $comment) {
            wp_delete_comment($comment, true);
        }
    }

    private function users(): void
    {
        foreach ($this->all('users') as $user) {
            $fields = [
                'user_login' => $user['login'],
                'user_email' => $user['email'],
                'display_name' => $user['name'],
                'first_name' => $user['first'],
                'last_name' => $user['last'],
                'description' => $user['bio'] ?? '',
                'role' => $user['role'],
                'user_registered' => $user['registered'],
            ];
            $existing = get_user_by('login', $user['login']);
            $id = $existing
                ? wp_update_user(['ID' => $existing->ID] + $fields)
                : wp_insert_user($fields + ['user_pass' => 'practice-only']);
            $id = self::must($id, $user['key']);
            update_user_meta($id, '_fixture_key', $user['key']);
            $this->remember($user['key'], $id);
        }
    }

    /** The field group the developer made in the admin screens, so it is rows and not a file. */
    private function fieldGroups(): void
    {
        foreach ($this->all('field_groups') as $group) {
            Clock::set($group['date']);
            acf_import_field_group($group['group']);
        }
    }

    private function terms(): void
    {
        foreach ($this->all('terms') as $term) {
            $args = ['slug' => $term['slug'], 'description' => $term['description'] ?? ''];
            if (isset($term['parent'])) {
                $args['parent'] = $this->id($term['parent']);
            }
            $existing = isset($term['existing']) ? (int) get_option('default_category') : 0;
            $result = $existing
                ? wp_update_term($existing, $term['taxonomy'], $args + ['name' => $term['name']])
                : wp_insert_term(wp_slash($term['name']), $term['taxonomy'], $args);
            $id = self::must($result instanceof WP_Error ? $result : $result['term_id'], $term['key']);
            update_term_meta($id, '_fixture_key', $term['key']);
            $this->remember($term['key'], $id);
        }
    }

    private function media(): void
    {
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $uploads = wp_upload_dir()['basedir'];
        // GD is three times as fast at this as Imagick. It makes no picture of a PDF's first page.
        add_filter('wp_image_editors', fn (): array => ['WP_Image_Editor_GD']);

        foreach ($this->all('media') as $file) {
            Clock::set($file['date']);
            $month = substr($file['date'], 0, 4) . '/' . substr($file['date'], 5, 2);
            $name = $file['name'] ?? basename($file['source']);
            $target = "$uploads/$month/$name";
            wp_mkdir_p(dirname($target));
            if (!copy($file['source'], $target)) {
                throw new RuntimeException("Could not copy {$file['source']}.");
            }

            $id = self::must(wp_insert_attachment(wp_slash([
                'import_id' => $file['id'],
                'post_title' => $file['title'],
                'post_name' => $file['slug'] ?? '',
                'post_excerpt' => $file['caption'] ?? '',
                'post_mime_type' => wp_check_filetype($name)['type'],
                'post_date' => $file['date'],
                'post_author' => $this->id($file['author']),
            ]), $target, 0, true), $file['key']);
            $this->expect($file, $id);
            $this->paths[$file['key']] = "/wp-content/uploads/$month/$name";

            wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $target));
            if (isset($file['alt'])) {
                update_post_meta($id, '_wp_attachment_image_alt', wp_slash($file['alt']));
            }
            if ($file['lost'] ?? false) {
                // Gone from the disk, and still in the library.
                array_map('unlink', glob(preg_replace('/\.\w+$/', '', $target) . '*'));
            }
        }
    }

    /** First pass: the post and its number. Its body waits, since it may name a later item. */
    private function insert(array $post): void
    {
        Clock::set($post['date']);
        $id = self::must(wp_insert_post(wp_slash([
            'import_id' => $post['id'],
            'post_type' => $post['type'],
            'post_status' => 'draft',
            'post_title' => $post['title'],
            'post_name' => $post['slug'] ?? '',
            'post_date' => $post['date'],
            'post_content' => 'Being written.',
            'post_author' => $this->id($post['author']),
        ]), true), $post['key']);
        $this->expect($post, $id);
        if (isset($post['translates']) || isset($post['german'])) {
            pll_set_post_language($id, 'de');
        }
        if (isset($post['translates'])) {
            pll_save_post_translations(['en' => $this->id($post['translates']), 'de' => $id]);
        }
    }

    /** Second pass: everything else. */
    private function finish(array $post): void
    {
        global $wpdb;

        $id = $this->id($post['key']);
        Clock::set($post['modified'] ?? $post['date']);
        $status = $post['status'] ?? 'publish';

        // The first save of a post makes no revision, so this one must not either.
        remove_action('post_updated', 'wp_save_post_revision');
        self::must(wp_update_post(wp_slash([
            'ID' => $id,
            'post_status' => $status === 'trash' ? 'publish' : $status,
            'post_date' => $post['date'],
            'post_date_gmt' => $post['date_gmt'] ?? get_gmt_from_date($post['date']),
            'edit_date' => true,
            'post_content' => $this->fill($post['body'] ?? ''),
            'post_excerpt' => $post['excerpt'] ?? '',
            'post_parent' => isset($post['parent']) ? $this->id($post['parent']) : 0,
            'menu_order' => $post['order'] ?? 0,
            'post_password' => $post['password'] ?? '',
            'comment_status' => $post['type'] === 'post' ? 'open' : 'closed',
            'page_template' => $post['template'] ?? '',
        ]), true), $post['key']);
        add_action('post_updated', 'wp_save_post_revision', 10, 1);
        $wpdb->update($wpdb->posts, ['guid' => self::HOME . "/?p=$id"], ['ID' => $id]);

        foreach ($post['terms'] ?? [] as $taxonomy => $keys) {
            wp_set_object_terms($id, array_map($this->id(...), $keys), $taxonomy);
        }
        if (isset($post['image'])) {
            set_post_thumbnail($id, $this->id($post['image']));
        }
        if (isset($post['format'])) {
            set_post_format($id, $post['format']);
        }
        if ($post['sticky'] ?? false) {
            stick_post($id);
        }
        $this->fields($id, ['post_id' => $id, 'post_type' => $post['type']], $post['fields'] ?? []);
        foreach ($post['meta'] ?? [] as $name => $value) {
            update_post_meta($id, $name, wp_slash($this->value($value)));
        }
        if (isset($post['elementor'])) {
            $this->elementor($id, $post);
        }
        if ($status === 'trash') {
            wp_trash_post($id);
            update_post_meta($id, '_wp_trash_meta_time', (string) strtotime($post['modified']));
        }
    }

    /** Earlier versions of a body, an autosave, and earlier addresses. */
    private function history(array $post): void
    {
        $id = $this->id($post['key']);
        foreach ($post['revisions'] ?? [] as $date => $body) {
            $this->revision($id, $date, $this->fill($body), false);
        }
        if (isset($post['autosave'])) {
            [$date, $body] = $post['autosave'];
            $this->revision($id, $date, $this->fill($body), true);
        }
        foreach ($post['old_slugs'] ?? [] as $slug) {
            add_post_meta($id, '_wp_old_slug', $slug);
        }
    }

    private function revision(int $id, string $date, string $body, bool $autosave): void
    {
        Clock::set($date);
        $fields = ['post_content' => $body] + get_post($id, ARRAY_A);
        self::must(_wp_put_post_revision(wp_slash($fields), $autosave), "revision of $id");
    }

    /** A page the agency built: saved by Elementor itself, so it writes all it usually does. */
    private function elementor(int $id, array $post): void
    {
        $count = 0;
        $number = function (array $element) use (&$number, &$count, $post): array {
            $element['id'] = substr(md5($post['key'] . $count++), 0, 7);
            $element['settings'] = $this->value($element['settings'] ?? []);
            $element['elements'] = array_map($number, $element['elements'] ?? []);

            return $element;
        };
        $document = \Elementor\Plugin::$instance->documents->get($id, false);
        $document->set_is_built_with_elementor(true);
        $saved = $document->save([
            'elements' => array_map($number, $post['elementor']),
            'settings' => ['post_status' => 'publish'],
        ]);
        if (!$saved) {
            throw new RuntimeException("Elementor would not save {$post['key']}.");
        }
    }

    private function expect(array $item, int $id): void
    {
        if ($id !== $item['id']) {
            throw new RuntimeException("{$item['key']} should be number {$item['id']}, and is $id: that number was taken.");
        }
        update_post_meta($id, '_fixture_key', $item['key']);
        $this->remember($item['key'], $id);
    }
}
