<?php

namespace App\Http\Controllers;

use App\Content\BlogPost;
use App\Content\Category;
use App\Content\Coho;
use App\Content\ContentList;
use App\Content\Office;
use App\Content\Page;
use App\Content\Project;
use App\Content\Tag;
use App\Content\TeamMember;
use App\Library;
use App\Listing;
use App\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Every address on the site. The content says what is at each one, so they are not in
 * routes/web.php: this finds the entry, and its type says which view draws it.
 */
class SiteController extends Controller
{
    public function __construct(
        private readonly Coho $coho,
        private readonly Library $library,
    )
    {
    }

    /** Whatever is at this address. */
    public function show(Request $request): View|RedirectResponse
    {
        // With the base, since /index.php/about/ is an old address and not another name for /about/.
        $address = rawurldecode($request->getBaseUrl() . $request->getPathInfo());
        [$path, $number] = self::split($address);
        $routes = $this->library->routes();

        // A link by number, such as /?p=106, is an address with nothing but its query to know it by.
        $query = $request->getQueryString();
        if ($query !== null && ($old = $this->library->redirect("{$address}?{$query}")) !== null)
        {
            return self::moved($old, null);
        }

        // WordPress ends an address with a slash, and so do the links other people have. An
        // address without one is sent to the one with it, so that a page has one address.
        if (!str_ends_with($request->getPathInfo(), '/') && (isset($routes[$path]) || isset($routes["{$path}/"])))
        {
            return self::withSlash($request);
        }
        // What is here now comes before what used to be.
        if (!isset($routes[$path]))
        {
            return self::moved($this->library->redirect($address) ?? abort(404), $query);
        }

        // Depth 1 brings what the entry links to: an author, a team, a shared section.
        $entry = $this->coho->byId($routes[$path]['id'], depth: 1, locale: $routes[$path]['locale']);
        $view = match (true)
        {
            $entry instanceof Page => $this->page($entry, $number),
            $entry instanceof Category => $this->category($entry, $number),
            $entry instanceof Tag => $this->tag($entry, $number),
            $number > 1 => abort(404),
            $entry instanceof BlogPost => view('post', ['post' => $entry]),
            $entry instanceof Project => view('project', ['project' => $entry]),
            $entry instanceof TeamMember => $this->person($entry),
            $entry instanceof Office => $this->office($entry),
            default => abort(404),
        };

        return $view->with([
            'entry' => $entry,
            'above' => $this->library->above($path),
            // The entry's own address, whatever was asked for, and a later page of a list is itself.
            'canonical' => Site::path($entry) . ($number > 1 ? "page/{$number}/" : ''),
            'translations' => $this->library->translations($entry->id),
        ]);
    }

    /** /projects/, which is a list the site makes and not an entry. */
    public function projects(Request $request): View|RedirectResponse
    {
        if (!str_ends_with($request->getPathInfo(), '/'))
        {
            return self::withSlash($request);
        }

        return view('projects', ['projects' => $this->library->projects(), 'canonical' => '/projects/']);
    }

    /** A page: its sections, in order. A section that lists posts needs the posts. */
    private function page(Page $page, int $number): View
    {
        $lists = [];
        foreach ($page->sections as $section)
        {
            if ($section instanceof ContentList)
            {
                $posts = $section->category === null ? $this->library->posts() : $this->postsIn($section->category->id);
                $lists[$section->id] = $section->count === null
                    ? Listing::page($posts, $number, $page->path)
                    : Listing::first($posts, $section->count);
            }
        }
        abort_if($number > max([1, ...array_map(fn (Listing $list): int => $list->pages, array_values($lists))]), 404);

        return view('page', ['page' => $page, 'lists' => $lists, 'isHome' => $page->path === $this->library->home()]);
    }

    /** A category: the posts in it, and the projects. A firm's sectors are categories too. */
    private function category(Category $category, int $number): View
    {
        $family = $this->library->family($category->id);
        $list = Listing::page($this->postsIn($category->id), $number, $category->path);
        abort_if($number > $list->pages, 404);

        return view('category', [
            'category' => $category,
            'list' => $list,
            'projects' => $this->library->projects(fn (Project $project): bool => Library::links($project->sectors, $family)),
        ]);
    }

    private function tag(Tag $tag, int $number): View
    {
        $list = Listing::page($this->library->posts(fn (BlogPost $post): bool => Library::links($post->tags, [$tag->id])), $number, $tag->path);
        abort_if($number > $list->pages, 404);

        return view('tag', ['tag' => $tag, 'list' => $list]);
    }

    private function person(TeamMember $person): View
    {
        return view('person', [
            'person' => $person,
            'posts' => $this->library->posts(fn (BlogPost $post): bool => $post->author?->id === $person->id),
            'projects' => $this->library->projects(fn (Project $project): bool => Library::links($project->team, [$person->id])),
        ]);
    }

    private function office(Office $office): View
    {
        return view('office', [
            'office' => $office,
            'projects' => $this->library->projects(fn (Project $project): bool => $project->office?->id === $office->id),
        ]);
    }

    /** @return list<BlogPost> */
    private function postsIn(string $category): array
    {
        $family = $this->library->family($category);

        return $this->library->posts(fn (BlogPost $post): bool => Library::links($post->categories, $family));
    }

    /**
     * To where something is now, with whatever the link had after a question mark.
     *
     * @param array{to: ?string, temporary: bool} $redirect
     */
    private static function moved(array $redirect, ?string $query): RedirectResponse
    {
        $to = $redirect['to'] ?? abort(410);

        return new RedirectResponse(
            $to . ($query === null || str_contains($to, '?') || str_contains($to, '#') ? '' : "?{$query}"),
            $redirect['temporary'] ? 302 : 301,
        );
    }

    private static function withSlash(Request $request): RedirectResponse
    {
        $query = $request->getQueryString();

        // Not redirect(), which takes the slash off again.
        return new RedirectResponse($request->getPathInfo() . '/' . ($query === null ? '' : "?{$query}"), 301);
    }

    /**
     * An address, and which page of it: `/notes/page/2/` is the second page of `/notes/`.
     *
     * @return array{string, int}
     */
    private static function split(string $path): array
    {
        return preg_match('#^(/|/.+/)page/([2-9]|[1-9]\d{1,4})/?$#D', $path, $match) === 1
            ? [$match[1], (int) $match[2]]
            : [$path, 1];
    }
}
