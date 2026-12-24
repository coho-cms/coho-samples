<?php

namespace Spall;

use RuntimeException;

/**
 * The German half of the site, put on in 2024 as it would have been: Polylang is switched on
 * over a site that is ten years old, everything on it is called English, and then somebody
 * starts to translate.
 */
final class German
{
    public function __construct(private readonly Seeder $seeder, private readonly Site $site)
    {
    }

    /** A step of its own, since Polylang loads the rest of itself only when there is a language. */
    public static function languages(): void
    {
        $polylang = PLL();
        // Posts, pages, terms, and reused blocks come with it. These two had to be asked for, and
        // nobody asked for projects.
        $polylang->options['post_types'] = ['office', 'team_member'];
        $polylang->options['media_support'] = false;
        $polylang->options['browser'] = false;
        // The German home page is at /de/, and not at /de/startseite/.
        $polylang->options['redirect_lang'] = true;
        foreach (['en_US', 'de_DE'] as $order => $locale) {
            $made = $polylang->model->languages->add(['locale' => $locale, 'term_group' => $order]);
            if (is_wp_error($made)) {
                throw new RuntimeException("$locale: " . $made->get_error_message());
            }
        }
        $polylang->model->set_language_in_mass();
        $polylang->options->save_all();
    }

    public function run(): void
    {
        $this->seeder->resume();
        $this->form();
        $this->site->seo();
        $this->menus();
        $this->strings();
        $this->site->tidy();
        PLL()->model->clean_languages_cache();
        PLL()->options->save_all();
    }

    private function form(): void
    {
        $form = <<<'FORM'
        <label> Ihr Name
            [text* your-name] </label>

        <label> Ihre E-Mail-Adresse
            [email* your-email] </label>

        <label> Welche Straße?
            [text the-road] </label>

        <label> Was macht sie?
            [textarea your-message] </label>

        [submit "Senden"]
        FORM;
        Clock::set('2024-02-19 09:30:00');
        $this->site->contactForm('form-contact-de', 'Anfrage', 'de_DE', $form, [
            'subject' => 'Anfrage von [your-name]', 'body' => "[your-message]\n\nDie Straße: [the-road]",
        ], ['mail_sent_ok' => 'Vielen Dank für Ihre Nachricht. Sie wurde gesendet.']);
    }

    private function menus(): void
    {
        Clock::set('2024-02-26 11:00:00');
        $post = fn (string $key, string $label = ''): array => $this->site->menuPost($key, $label);
        $main = $this->site->menu('menu-main-de', 'Main (Deutsch)', 'main-de', [
            'home' => [null, $post('page-home-de')],
            'about' => [null, $post('page-about-de')],
            'services' => [null, $post('page-services-de')],
            'traffic' => ['services', $post('page-traffic-de')],
            'drainage' => ['services', $post('page-drainage-de')],
            'notes' => [null, $post('page-notes-de', 'Blog')],
            // The English menu does not have this one.
            'leipzig' => [null, $post('office-leipzig-de')],
            'contact' => [null, $post('page-contact-de')],
        ]);
        $footer = $this->site->menu('menu-footer-de', 'Footer (Deutsch)', 'footer-de', [
            'careers' => [null, $post('page-careers-de')],
        ]);

        // Polylang keeps the menus of every language but the first in its own option.
        $locations = (array) get_theme_mod('nav_menu_locations', []);
        PLL()->options['nav_menus'] = [get_stylesheet() => [
            'main' => ['en' => $locations['main'], 'de' => $main],
            'footer' => ['en' => $locations['footer'], 'de' => $footer],
        ]];
    }

    private function strings(): void
    {
        $german = PLL()->model->get_language('de');
        $strings = new \PLL_MO();
        foreach ($this->seeder->all('strings') as $from => $to) {
            $strings->add_entry($strings->make_entry($from, $to));
        }
        $strings->export_to_db($german);
    }
}
