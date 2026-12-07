<?php

namespace App\Http\Controllers;

use App\Content\Coho;
use Coho\Delivery\Unresolved;
use Illuminate\Contracts\View\View;

/**
 * The blog's two pages. Each asks for the Coho client by its type: Coho's service provider
 * builds it from the COHO_* values in .env.
 */
class PostController extends Controller
{
    /** How many posts the home page shows. */
    private const LATEST = 20;

    /** The home page: the latest posts, newest first. */
    public function index(Coho $coho): View
    {
        // Depth 1 follows each post's links one step, so a card can name its author.
        $posts = $coho->blogPost->list(order: '-publishedAt', limit: self::LATEST, depth: 1);

        return view('posts.index', ['posts' => $posts]);
    }

    /** A post, with its author, its tags and its related posts. */
    public function show(Coho $coho, string $slug): View
    {
        $post = $coho->blogPost->bySlug($slug, depth: 1);
        abort_if($post === null, 404);

        return view('posts.show', [
            'post' => $post,
            // A link is its entry, or a stub saying why it was not read, such as one deleted
            // on this ref. The page shows the entries and leaves the stubs out.
            'tags' => Unresolved::resolved($post->tags),
            'related' => Unresolved::resolved($post->related),
        ]);
    }
}
