<?php

namespace App;

use App\Content\BlogPost;
use App\Content\Category;
use App\Content\Coho;
use App\Content\Address;
use App\Content\NavItem;
use App\Content\Office;
use App\Content\Project;
use App\Content\SocialLink;
use Closure;
use Coho\Delivery\Entry;
use Coho\Delivery\TypeReader;
use Illuminate\Support\Facades\Cache;

/**
 * The questions this site asks of the content: what is at an address, what is in a list, what is
 * in a menu, and what is on every page.
 */
final class Library
{
    /** The most entries Coho gives in one read. */
    private const READ = 100;

    /** @var array<string, list<BlogPost>> By language. */
    private array $posts = [];

    /** @var array<string, list<Category>> By language. */
    private array $categories = [];

    /** @var array<string, list<Project>> By language. */
    private array $projects = [];

    public function __construct(private readonly Coho $coho)
    {
    }

    /**
     * Every address the content has, and the entry behind it.
     *
     * WordPress worked an address out, from a slug, a date, and a parent. Here it is a field,
     * `path`, and an entry is read by its id. So the site keeps a list of one against the other.
     * An entry has a `path` for each language it is in, and so the address says which it is.
     *
     * @return array<string, array{id: string, title: string, locale: string}> By address, decoded.
     */
    public function routes(): array
    {
        return self::kept('routes', function (): array
        {
            $routes = [];
            foreach (array_keys(Site::languages()) as $locale)
            {
                $routes += self::addresses($locale, [
                    ...self::everything($this->coho->page, $locale),
                    ...self::everything($this->coho->office, $locale),
                    ...self::everything($this->coho->teamMember, $locale),
                    ...self::everything($this->coho->tag, $locale),
                    ...$this->categories($locale),
                    ...$this->allProjects($locale),
                    ...$this->allPosts($locale),
                ]);
            }

            return $routes;
        });
    }

    /**
     * The language of what is at an address. An address with nothing at it is in the language of
     * the nearest one above it, so `/de/nope/` is in German because `/de/` is.
     */
    public function languageOf(string $address): string
    {
        $routes = $this->routes();
        for ($at = rtrim($address, '/') . '/'; !isset($routes[$at]) && $at !== '/'; $at = preg_replace('#[^/]*/$#D', '', $at))
        {
            // One step up.
        }

        return $routes[$at]['locale'] ?? Site::ownLocale();
    }

    /**
     * Where an entry is in each language it is in, with the site's own language first.
     *
     * @return array<string, string> Addresses, by locale.
     */
    public function translations(string $id): array
    {
        $of = array_filter($this->routes(), fn (array $route): bool => $route['id'] === $id);

        return array_combine(array_column($of, 'locale'), array_map(self::written(...), array_keys($of)));
    }

    /** The home page in this page's language, or the site's own if there is none in it. */
    public function home(): string
    {
        return $this->translations($this->routes()['/']['id'] ?? '')[Site::locale()] ?? '/';
    }

    /**
     * Where an old address goes now, or null if nobody has said. It goes nowhere when what was
     * there is gone. A link that lost its slash on the way is the same link.
     *
     * @return array{to: ?string, temporary: bool}|null
     */
    public function redirect(string $address): ?array
    {
        $redirects = self::kept('redirects', function (): array
        {
            $redirects = [];
            foreach (self::everything($this->coho->redirect, Site::ownLocale()) as $each)
            {
                $redirects[rawurldecode($each->from)] = ['to' => $each->to, 'temporary' => $each->temporary === true];
            }

            return $redirects;
        });

        return $redirects[$address] ?? $redirects["{$address}/"] ?? null;
    }

    /**
     * A menu, by its name in Coho: `main` or `footer`.
     *
     * @return list<array{label: string, address: ?string, items: list<mixed>}>
     */
    public function menu(string $name): array
    {
        $menus = self::kept('menus ' . Site::locale(), function (): array
        {
            // Depth 1 brings the pages the items point at, for their names and addresses.
            $navigation = $this->coho->siteNavigation->get(depth: 1, locale: Site::locale());

            return ['main' => self::items($navigation->main ?? []), 'footer' => self::items($navigation->footer ?? [])];
        });

        return $menus[$name] ?? [];
    }

    /**
     * What every page says: the site's name, the notice, and how to find the firm. What nobody has
     * translated is in the site's own language. Coho leaves it out, and the site decides.
     *
     * @return array{
     *     name: string, tagline: ?string, notice: ?string, phone: ?string, email: ?string,
     *     office: array{title: string, address: ?string, lines: list<string>}|null,
     *     elsewhere: list<array{label: string, address: string}>, footer: string,
     * }
     */
    public function settings(): array
    {
        return self::kept('settings ' . Site::locale(), function (): array
        {
            // Depth 1 brings the office, whose address is its own and not a copy.
            $settings = $this->coho->siteSettings->get(depth: 1, locale: Site::locale());
            $own = Site::locale() === Site::ownLocale() ? $settings : $this->coho->siteSettings->get(depth: 1, locale: Site::ownLocale());
            $labels = array_column($own->socialLinks, 'label', 'id');
            $office = $settings->office instanceof Office ? $settings->office : null;
            // An office with no page in this language is still where the firm is.
            $called = $office !== null && $office->title === null && $own->office instanceof Office ? $own->office : $office;

            return [
                'name' => $settings->name ?? $own->name ?? config('app.name'),
                'tagline' => $settings->tagline ?? $own->tagline,
                'notice' => $settings->showNotice === true ? $settings->notice ?? $own->notice : null,
                'phone' => $settings->phone,
                'email' => $settings->email,
                'office' => $office === null ? null : [
                    'title' => Site::title($called ?? $office),
                    'address' => Site::path($office),
                    'lines' => array_values(array_filter(array_map(fn (Address $each): ?string => $each->street, $office->address))),
                ],
                'elsewhere' => array_map(fn (SocialLink $link): array => ['label' => $link->label ?? $labels[$link->id] ?? $link->url, 'address' => $link->url], $settings->socialLinks),
                'footer' => (string) Site::prose($settings, $settings->footerText ?? $own->footerText),
            ];
        });
    }

    /**
     * The pages that an address is under, from the top: `/services/`, then `/services/drainage/`.
     * The home page is above everything, and is not said.
     *
     * @return array<string, string> Titles, by address.
     */
    public function above(string $path): array
    {
        $above = [];
        $at = '/';
        foreach (array_slice(explode('/', trim($path, '/')), 0, -1) as $part)
        {
            $at .= "{$part}/";
            if (isset($this->routes()[$at]) && $at !== rawurldecode($this->home()))
            {
                $above[$at] = $this->routes()[$at]['title'];
            }
        }

        return $above;
    }

    /**
     * Every post in this page's language, newest first, or the ones that pass a test. A post read
     * here has its own fields, and only the ids of what it links to.
     *
     * @param (Closure(BlogPost): bool)|null $which
     * @return list<BlogPost>
     */
    public function posts(?Closure $which = null): array
    {
        $posts = Site::here($this->allPosts(Site::locale()));

        return $which === null ? $posts : array_values(array_filter($posts, $which));
    }

    /** @return list<BlogPost> With the ones that are only in another language, which have no words. */
    private function allPosts(string $locale): array
    {
        return $this->posts[$locale] ??= self::everything($this->coho->blogPost, $locale, '-publishedAt');
    }

    /**
     * Every project in this page's language, in the order the firm put them, or the ones that pass a test.
     *
     * @param (Closure(Project): bool)|null $which
     * @return list<Project>
     */
    public function projects(?Closure $which = null): array
    {
        $projects = Site::here($this->allProjects(Site::locale()));

        return $which === null ? $projects : array_values(array_filter($projects, $which));
    }

    /** @return list<Project> */
    private function allProjects(string $locale): array
    {
        return $this->projects[$locale] ??= self::everything($this->coho->project, $locale, 'sortOrder');
    }

    /**
     * A category's id, and those of the categories under it. A list of Traffic includes
     * Junctions, as it did in WordPress.
     *
     * @return list<string>
     */
    public function family(string $category): array
    {
        $family = [$category];
        do
        {
            $known = count($family);
            foreach ($this->categories(Site::locale()) as $each)
            {
                if ($each->parent !== null && in_array($each->parent->id, $family, true) && !in_array($each->id, $family, true))
                {
                    $family[] = $each->id;
                }
            }
        }
        while (count($family) > $known);

        return $family;
    }

    /** @return list<Category> */
    private function categories(string $locale): array
    {
        return $this->categories[$locale] ??= self::everything($this->coho->category, $locale);
    }

    /** An address as a link has it: `%E5%A4%A7`, and the slashes as they are. */
    private static function written(string $address): string
    {
        return str_replace('%2F', '/', rawurlencode($address));
    }

    /**
     * Whether a list of links has any of these ids in it.
     *
     * @param iterable<object{id: string}> $links
     * @param list<string> $ids
     */
    public static function links(iterable $links, array $ids): bool
    {
        foreach ($links as $link)
        {
            if (in_array($link->id, $ids, true))
            {
                return true;
            }
        }

        return false;
    }

    /**
     * An answer that every page needs, kept for a while. It is made of arrays and words, and not
     * of entries, so that it can be kept anywhere.
     *
     * @template T of array
     * @param Closure(): T $make
     * @return T
     */
    private static function kept(string $what, Closure $make): array
    {
        $from = implode(' ', [config('coho.project'), config('coho.ref')]);

        return Cache::remember("{$what} {$from}", config('site.keep_seconds'), $make);
    }

    /**
     * Menu items as words and addresses, in this page's language. One with no label has the name
     * of its page. One whose page is not in the language, or has been deleted, is left out, with
     * what is under it.
     *
     * @param list<NavItem> $items
     * @return list<array{label: string, address: ?string, items: list<mixed>}>
     */
    private static function items(array $items): array
    {
        $menu = [];
        foreach ($items as $item)
        {
            $page = $item->entry instanceof Entry ? $item->entry : null;
            $label = $item->label ?? ($page === null ? null : Site::title($page));
            if ($label !== null && ($page === null ? $item->entry === null : Site::path($page) !== null))
            {
                $menu[] = [
                    'label' => $label,
                    'address' => $page === null ? $item->address : Site::path($page),
                    'items' => self::items($item->items),
                ];
            }
        }

        return $menu;
    }

    /**
     * @template T of Entry
     * @param TypeReader<T> $type
     * @return list<T>
     */
    private static function everything(TypeReader $type, string $locale, ?string $order = null): array
    {
        $all = [];
        do
        {
            $page = $type->list(order: $order, limit: self::READ, offset: count($all), locale: $locale);
            array_push($all, ...$page->items);
        }
        while ($page->hasMore && count($page) > 0);

        return $all;
    }

    /**
     * @param list<Entry> $entries
     * @return array<string, array{id: string, title: string, locale: string}>
     */
    private static function addresses(string $locale, array $entries): array
    {
        $addresses = [];
        foreach ($entries as $entry)
        {
            $path = Site::path($entry);
            if ($path !== null)
            {
                $addresses[rawurldecode($path)] = ['id' => $entry->id, 'title' => Site::title($entry), 'locale' => $locale];
            }
        }

        return $addresses;
    }
}
