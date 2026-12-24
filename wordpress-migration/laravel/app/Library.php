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

    /** @var list<BlogPost>|null */
    private ?array $posts = null;

    /** @var list<Category>|null */
    private ?array $categories = null;

    /** @var list<Project>|null */
    private ?array $projects = null;

    public function __construct(private readonly Coho $coho)
    {
    }

    /**
     * Every address the content has, and the entry behind it.
     *
     * WordPress worked an address out, from a slug, a date, and a parent. Here it is a field,
     * `path`, and an entry is read by its id. So the site keeps a list of one against the other.
     *
     * @return array<string, array{id: string, title: string}> By address, decoded.
     */
    public function routes(): array
    {
        return self::kept('routes', fn (): array => self::addresses([
            ...self::everything($this->coho->page),
            ...self::everything($this->coho->office),
            ...self::everything($this->coho->teamMember),
            ...self::everything($this->coho->tag),
            ...$this->categories(),
            ...$this->projects(),
            ...$this->posts(),
        ]));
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
            foreach (self::everything($this->coho->redirect) as $each)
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
        $menus = self::kept('menus', function (): array
        {
            // Depth 1 brings the pages the items point at, for their names and addresses.
            $navigation = $this->coho->siteNavigation->get(depth: 1);

            return ['main' => self::items($navigation->main ?? []), 'footer' => self::items($navigation->footer ?? [])];
        });

        return $menus[$name] ?? [];
    }

    /**
     * What every page says: the site's name, the notice, and how to find the firm.
     *
     * @return array{
     *     name: string, tagline: ?string, notice: ?string, phone: ?string, email: ?string,
     *     office: array{title: string, address: ?string, lines: list<string>}|null,
     *     elsewhere: list<array{label: string, address: string}>, footer: string,
     * }
     */
    public function settings(): array
    {
        return self::kept('settings', function (): array
        {
            // Depth 1 brings the office, whose address is its own and not a copy.
            $settings = $this->coho->siteSettings->get(depth: 1);
            $office = $settings->office instanceof Office ? $settings->office : null;

            return [
                'name' => $settings->name ?? config('app.name'),
                'tagline' => $settings->tagline,
                'notice' => $settings->showNotice === true ? $settings->notice : null,
                'phone' => $settings->phone,
                'email' => $settings->email,
                'office' => $office === null ? null : [
                    'title' => Site::title($office),
                    'address' => Site::path($office),
                    'lines' => array_values(array_filter(array_map(fn (Address $each): ?string => $each->street, $office->address))),
                ],
                'elsewhere' => array_map(fn (SocialLink $link): array => ['label' => $link->label ?? $link->url, 'address' => $link->url], $settings->socialLinks),
                'footer' => (string) Site::prose($settings, $settings->footerText),
            ];
        });
    }

    /**
     * The pages that an address is under, from the top: `/services/`, then `/services/drainage/`.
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
            if (isset($this->routes()[$at]))
            {
                $above[$at] = $this->routes()[$at]['title'];
            }
        }

        return $above;
    }

    /**
     * Every post, newest first, or the ones that pass a test. A post read here has its own
     * fields, and only the ids of what it links to.
     *
     * @param (Closure(BlogPost): bool)|null $which
     * @return list<BlogPost>
     */
    public function posts(?Closure $which = null): array
    {
        $this->posts ??= self::everything($this->coho->blogPost, '-publishedAt');

        return $which === null ? $this->posts : array_values(array_filter($this->posts, $which));
    }

    /**
     * Every project, in the order the firm put them, or the ones that pass a test.
     *
     * @param (Closure(Project): bool)|null $which
     * @return list<Project>
     */
    public function projects(?Closure $which = null): array
    {
        $this->projects ??= self::everything($this->coho->project, 'sortOrder');

        return $which === null ? $this->projects : array_values(array_filter($this->projects, $which));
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
            foreach ($this->categories() as $each)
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
    private function categories(): array
    {
        return $this->categories ??= self::everything($this->coho->category);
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
        $from = implode(' ', [config('coho.project'), config('coho.ref'), config('coho.locale')]);

        return Cache::remember("{$what} {$from}", config('site.keep_seconds'), $make);
    }

    /**
     * Menu items as words and addresses. One with no label has the name of its page, and one
     * whose page has been deleted is left out.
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
            if ($label !== null && ($page !== null || $item->entry === null))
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
    private static function everything(TypeReader $type, ?string $order = null): array
    {
        $all = [];
        do
        {
            $page = $type->list(order: $order, limit: self::READ, offset: count($all));
            array_push($all, ...$page->items);
        }
        while ($page->hasMore && count($page) > 0);

        return $all;
    }

    /**
     * @param list<Entry> $entries
     * @return array<string, array{id: string, title: string}>
     */
    private static function addresses(array $entries): array
    {
        $addresses = [];
        foreach ($entries as $entry)
        {
            $path = Site::path($entry);
            if ($path !== null)
            {
                $addresses[rawurldecode($path)] = ['id' => $entry->id, 'title' => Site::title($entry)];
            }
        }

        return $addresses;
    }
}
