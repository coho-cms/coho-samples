<?php

namespace Spall;

use RuntimeException;

/**
 * Everything on the site that is not a post, a term, a file, or a person: settings, menus,
 * widgets, the form, redirects, comments, and the damage of twelve years.
 */
final class Site
{
    public function __construct(private readonly Seeder $seeder)
    {
    }

    /** Before anything is written, since the time zone decides every GMT date. */
    public static function settings(): void
    {
        global $wp_rewrite;

        update_option('blogname', 'Spall & Ravel Associates');
        update_option('blogdescription', 'Junctions, drains, and small structures');
        update_option('timezone_string', 'America/Chicago');
        update_option('date_format', 'F j, Y');
        update_option('start_of_week', 1);
        $wp_rewrite->set_permalink_structure('/%year%/%monthnum%/%postname%/');
    }

    public function run(): void
    {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $this->seeder->id('page-home'));
        update_option('page_for_posts', $this->seeder->id('page-notes'));

        $this->leftovers();
        $this->attachments();
        $this->customFields();
        $this->titles();
        $this->seo();
        $this->form();
        $this->menus();
        $this->widgets();
        $this->redirects();
        $this->comments();
        $this->damage();
    }

    /** What the plugins made for themselves when they were switched on, and nobody deleted. */
    private function leftovers(): void
    {
        global $wpdb;

        $this->tidy();
        foreach (['wpcf7_contact_form' => '2019-03-04 09:40:00', 'elementor_library' => '2021-04-12 09:00:00'] as $type => $date) {
            $gmt = get_gmt_from_date($date);
            $wpdb->query($wpdb->prepare(
                "UPDATE $wpdb->posts p LEFT JOIN $wpdb->posts parent ON parent.ID = p.post_parent
                    SET p.post_date = %s, p.post_date_gmt = %s, p.post_modified = %s, p.post_modified_gmt = %s
                  WHERE (p.post_type = %s OR parent.post_type = %s) AND p.ID < 100",
                $date, $gmt, $date, $gmt, $type, $type
            ));
        }
    }

    /** Notes that WordPress makes to its own scheduler, which has nothing to do here. */
    public function tidy(): void
    {
        global $wpdb;

        $wpdb->query("DELETE FROM $wpdb->postmeta WHERE meta_key IN ('_pingme', '_encloseme')");
    }

    private function attachments(): void
    {
        global $wpdb;

        foreach ($this->seeder->all('media') as $file) {
            if (isset($file['attached'])) {
                $wpdb->update($wpdb->posts, ['post_parent' => $this->seeder->id($file['attached'])], ['ID' => $file['id']]);
            }
        }
    }

    private function customFields(): void
    {
        foreach ($this->seeder->all('term_fields') as $key => $values) {
            $id = $this->seeder->id($key);
            $this->seeder->fields("term_$id", ['taxonomy' => 'sector'], $values);
        }
        $this->seeder->fields('options', ['options_page' => 'site-settings'], [
            'phone' => '555-0142',
            'enquiries_email' => 'enquiries@example.com',
            'notice_on' => true,
            'notice_text' => 'Weir Street is closed on Sunday morning. That is us.',
            'social_links' => [
                ['label' => 'LinkedIn', 'url' => 'https://social.example/company/spall-ravel'],
                ['label' => 'Photographs of drains', 'url' => 'https://photos.example.net/spall-ravel'],
            ],
        ]);
    }

    private function titles(): void
    {
        \WPSEO_Options::set('separator', 'sc-pipe');
        \WPSEO_Options::set('title-post', '%%title%% %%page%% %%sep%% %%sitename%%');
        \WPSEO_Options::set('title-page', '%%title%% %%sep%% %%sitename%%');
        \WPSEO_Options::set('title-project', '%%title%% %%sep%% Projects %%sep%% %%sitename%%');
        \WPSEO_Options::set('metadesc-project', '%%excerpt%%');
        \WPSEO_Options::set('company_name', 'Spall & Ravel Associates');
    }

    public function seo(): void
    {
        foreach ($this->seeder->all('seo') as $key => [$title, $description]) {
            $id = $this->seeder->id($key);
            if ($title !== '') {
                update_post_meta($id, '_yoast_wpseo_title', wp_slash($title));
            }
            update_post_meta($id, '_yoast_wpseo_metadesc', wp_slash($description));
        }
        foreach ($this->seeder->all('seo_more') as $key => $values) {
            foreach ($values as $name => $value) {
                update_post_meta($this->seeder->id($key), $name, wp_slash((string) $this->seeder->value($value)));
            }
        }
    }

    private function form(): void
    {
        $form = <<<'FORM'
        <label> Your name
            [text* your-name] </label>

        <label> Your email
            [email* your-email] </label>

        <label> Which road?
            [text the-road] </label>

        <label> What is it doing?
            [textarea your-message] </label>

        [submit "Send"]
        FORM;
        Clock::set('2019-03-04 09:50:00');
        $this->contactForm('form-contact', 'Enquiry', 'en_US', $form, [
            'subject' => 'Enquiry from [your-name]', 'body' => "[your-message]\n\nThe road: [the-road]",
        ]);
    }

    /**
     * @param array{subject: string, body: string} $mail
     * @param array<string, string> $messages in place of the plugin's own
     */
    public function contactForm(string $key, string $title, string $locale, string $form, array $mail, array $messages = []): void
    {
        $id = $this->seeder->id($key);
        wpcf7_save_contact_form([
            'id' => $id,
            'title' => $title,
            'locale' => $locale,
            'form' => $form,
            'mail' => $mail + [
                'sender' => 'Website <website@example.com>', 'recipient' => 'enquiries@example.com',
                'additional_headers' => 'Reply-To: [your-email]', 'attachments' => '', 'use_html' => false, 'exclude_blank' => false,
            ],
        ]);
        if ($messages !== []) {
            update_post_meta($id, '_messages', wp_slash($messages + (array) get_post_meta($id, '_messages', true)));
        }
        // The plugin makes this from the time, and it would differ in every build.
        foreach (get_posts(['post_type' => 'wpcf7_contact_form', 'numberposts' => -1, 'fields' => 'ids']) as $id) {
            update_post_meta($id, '_hash', sha1("form $id"));
        }
    }

    /* MENUS AND WIDGETS */
    /* MENUS AND WIDGETS */
    /* MENUS AND WIDGETS */

    private function menus(): void
    {
        Clock::set('2023-06-12 10:00:00');
        $post = $this->menuPost(...);
        $link = fn (string $url, string $label): array => ['menu-item-type' => 'custom', 'menu-item-url' => $url, 'menu-item-title' => $label];

        $main = $this->menu('menu-main', 'Main', 'main', [
            'home' => [null, $link('https://spallravel.example/', 'Home')],
            'about' => [null, $post('page-about', 'About')],
            'history' => ['about', $post('page-history')],
            'services' => [null, $post('page-services')],
            'traffic' => ['services', $post('page-traffic')],
            'drainage' => ['services', $post('page-drainage')],
            'structures' => ['services', $post('page-structures', 'Walls &amp; structures')],
            'projects' => [null, ['menu-item-type' => 'post_type_archive', 'menu-item-object' => 'project', 'menu-item-title' => 'Projects']],
            'notes' => [null, $post('page-notes')],
            'news' => ['notes', ['menu-item-type' => 'taxonomy', 'menu-item-object' => 'category', 'menu-item-object-id' => $this->seeder->id('cat-news'), 'menu-item-title' => '']],
            'contact' => [null, $post('page-contact')],
        ]);
        $footer = $this->menu('menu-footer', 'Footer', 'footer', [
            'downloads' => [null, $post('page-downloads')],
            'careers' => [null, $post('page-careers')],
            'visits' => [null, $post('page-site-visits')],
            'client-area' => [null, $post('page-client-area')],
            // An address on the firm's old domain, for a page that has gone.
            'brochure' => [null, $link('http://www.spallravel.example/brochure-2016/', 'Brochure')],
            'station-square' => [null, $post('project-station-square', 'Station Square')],
        ]);
        set_theme_mod('nav_menu_locations', ['footer' => $footer, 'main' => $main]);
    }

    /** @return array<string, mixed> a menu item that links to a post, and has the post's name if it has no label */
    public function menuPost(string $key, string $label = ''): array
    {
        $id = $this->seeder->id($key);

        return ['menu-item-type' => 'post_type', 'menu-item-object' => get_post_type($id), 'menu-item-object-id' => $id, 'menu-item-title' => $label];
    }

    /** @param array<string, array{?string, array<string, mixed>}> $items */
    public function menu(string $key, string $name, string $location, array $items): int
    {
        $menu = Seeder::must(wp_create_nav_menu($name), $key);
        update_term_meta($menu, '_fixture_key', $key);
        $this->seeder->remember($key, $menu);

        $position = 0;
        foreach ($items as $item => [$parent, $args]) {
            $id = Seeder::must(wp_update_nav_menu_item($menu, 0, $args + [
                'menu-item-status' => 'publish',
                'menu-item-position' => ++$position,
                'menu-item-parent-id' => $parent === null ? 0 : $this->seeder->id("nav-$location-$parent"),
            ]), "nav-$location-$item");
            update_post_meta($id, '_fixture_key', "nav-$location-$item");
            $this->seeder->remember("nav-$location-$item", $id);
        }

        return $menu;
    }

    private function widgets(): void
    {
        update_option('widget_text', [
            2 => ['title' => 'Find us', 'text' => "14 Weir Street, second floor\nHarrow Falls", 'filter' => true, 'visual' => true],
            '_multiwidget' => 1,
        ]);
        update_option('widget_custom_html', [
            2 => ['title' => '', 'content' => '<p>&copy; Spall &amp; Ravel Associates. Registered in the usual place.</p>'],
            '_multiwidget' => 1,
        ]);
        update_option('widget_recent-posts', [
            3 => ['title' => 'Lately', 'number' => 4, 'show_date' => true],
            '_multiwidget' => 1,
        ]);
        update_option('sidebars_widgets', [
            'wp_inactive_widgets' => [],
            'footer' => ['text-2', 'recent-posts-3', 'custom_html-2'],
            'array_version' => 3,
        ]);
    }

    /* REDIRECTS AND COMMENTS */
    /* REDIRECTS AND COMMENTS */
    /* REDIRECTS AND COMMENTS */

    private function redirects(): void
    {
        $groups = \Red_Group::get_all();
        $group = $groups[0]['id'] ?? throw new RuntimeException('Redirection has no group: its tables are missing.');

        $rules = [
            ['/roundabouts/', '/services/traffic/junction-design/'],
            ['/drains/', '/services/drainage/'],
            ['/walls/', '/services/structures/retaining-walls/'],
            ['/what-we-do/', '/services/'],
            ['/people/', '/about/'],
            ['/jobs/', '/careers/'],
            ['/vacancies/', '/careers/'],
            ['/contact-us/', '/contact/'],
            ['/contact.html', '/contact/'],
            ['/index.php/about/', '/about/'],
            ['/blog/', '/notes/'],
            ['/news/', '/category/news/'],
            ['/flooding/', '/is-your-road-flooding/'],
            ['/junctions/', '/fix-the-junction/'],
            ['/brochure/', '/get-the-brochure/'],
            ['/portfolio/', '/projects/'],
            ['/portfolio/elm-street/', '/projects/elm-street-culvert/'],
            ['/2017/03/pipe-sizes/', '/2017/03/how-much-water-fits-down-a-pipe/'],
            // A chain: the first leads to the second, which leads to the page.
            ['/surveys/', '/drainage-surveys/'],
            ['/drainage-surveys/', '/services/drainage/culverts/'],
            // A loop: each leads to the other. Nobody has reported it.
            ['/visit/', '/visitors/'],
            ['/visitors/', '/visit/'],
        ];
        foreach ($rules as [$from, $to]) {
            $this->redirect($group, ['url' => $from, 'action_data' => ['url' => $to]]);
        }
        $this->redirect($group, ['url' => '^/portfolio/(.*)', 'regex' => true, 'action_data' => ['url' => '/projects/$1']]);
        $this->redirect($group, ['url' => '/summer-2021/', 'action_code' => 302, 'action_data' => ['url' => 'https://social.example/company/spall-ravel']]);
        // Gone, and says so.
        $this->redirect($group, ['url' => '/competition/', 'action_type' => 'error', 'action_code' => 410, 'action_data' => []]);
    }

    private function redirect(int $group, array $rule): void
    {
        $made = \Red_Item::create($rule + ['group_id' => $group, 'match_type' => 'url', 'action_type' => 'url', 'action_code' => 301, 'regex' => false]);
        if (is_wp_error($made)) {
            throw new RuntimeException("{$rule['url']}: " . $made->get_error_message());
        }
    }

    private function comments(): void
    {
        $people = ['Hal', 'Bernadette K.', 'A resident', 'Moss', 'Gwen', 'Drainspotter', 'Pat at number 9'];
        $made = [];
        foreach (require __DIR__ . '/comments.php' as $key => $comment) {
            $made[$key] = $this->comment($comment['on'], $comment['who'], $comment['at'], $comment['says'], [
                'comment_parent' => isset($comment['to']) ? $made[$comment['to']] : 0,
                'comment_approved' => $comment['approved'] ?? '1',
                'user_id' => isset($comment['user']) ? $this->seeder->id($comment['user']) : 0,
            ]);
            update_comment_meta($made[$key], '_fixture_key', $key);
        }

        // The rest is what a blog collects, made from these lines and marked as made.
        $remarks = ['Thank you, this helped.', 'We have one of these on our road.', 'Is this true in the north as well?', 'My father laid that pipe.', 'Good drawing.', 'Please write more of these.'];
        $spam = ['Great post! Visit my site for cheap tiles.', 'I found this very informative about loans.', 'Buy followers today.', 'Hello webmaster, your site can rank number one.'];
        $on = ['post-clay-pipe', 'post-frost-heave', 'post-gully-pot', 'post-pipe-capacity', 'post-cabinet', 'post-van'];
        for ($i = 0, $need = 60 - count($made); $i < $need; $i++) {
            $isSpam = $i % 3 === 0;
            $id = $this->comment(
                $on[$i % count($on)],
                $isSpam ? 'Best Deals' : $people[$i % count($people)],
                gmdate('Y-m-d H:i:s', strtotime('2020-01-06 09:00:00 UTC') + $i * 9 * DAY_IN_SECONDS + $i * 731),
                $isSpam ? $spam[intdiv($i, 3) % count($spam)] : $remarks[$i % count($remarks)],
                ['comment_approved' => $isSpam ? 'spam' : '1']
            );
            update_comment_meta($id, '_fixture_generated', '1');
        }
    }

    private function comment(string $on, string $who, string $at, string $says, array $more): int
    {
        return Seeder::must(wp_insert_comment(wp_slash($more + [
            'comment_post_ID' => $this->seeder->id($on),
            'comment_author' => $who,
            'comment_author_email' => sanitize_title($who) . '@example.com',
            'comment_author_IP' => '192.0.2.' . (abs(crc32($who)) % 250 + 1),
            'comment_date' => $at,
            'comment_date_gmt' => get_gmt_from_date($at),
            'comment_content' => $says,
            'comment_agent' => '',
        ])), "comment by $who");
    }

    /* DAMAGE */
    /* DAMAGE */
    /* DAMAGE */

    /**
     * What WordPress itself would refuse to write, or would never write this way. These go
     * straight into the database, and each says which pattern it is there for.
     */
    private function damage(): void
    {
        global $wpdb;

        // TAX-01: the trailing space, from an import in 2016.
        $wpdb->update($wpdb->terms, ['name' => 'drainage '], ['term_id' => $this->seeder->id('tag-drainage-again')]);

        // ACF-09: a field deleted in 2023, whose values stayed on the nine projects that had one.
        $projects = array_filter($this->seeder->all('posts'), fn (array $post): bool => $post['type'] === 'project'
            && ($post['status'] ?? '') !== 'trash' && $post['key'] !== 'project-county-gullies');
        foreach (array_values($projects) as $i => $project) {
            add_post_meta($project['id'], 'old_budget', (string) (15000 + 2500 * $i));
            add_post_meta($project['id'], '_old_budget', 'field_pr_old_budget');
        }

        // DATA-01: http:// became https:// in a find-and-replace over the whole database, and
        // the lengths PHP wrote beside each string did not change with it.
        $option = serialize(['logo' => 'http://spallravel.example/wp-content/uploads/2014/03/logo.png', 'columns' => 2]);
        $wpdb->insert($wpdb->options, ['option_name' => 'spall_theme_options', 'option_value' => str_replace('http://', 'https://', $option), 'autoload' => 'no']);
        $meta = serialize(['link' => 'http://spallravel.example/careers/', 'label' => 'Careers']);
        $wpdb->insert($wpdb->postmeta, ['post_id' => $this->seeder->id('page-about'), 'meta_key' => 'spall_sidebar_link', 'meta_value' => str_replace('http://', 'https://', $meta)]);

        wp_cache_flush();
    }
}
