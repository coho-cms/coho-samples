# 3. Build the Laravel blog

This page runs the blog, and walks through how it reads Coho. A controller reads the
posts through the generated classes, and Blade views list them and show each post with its
author and tags. The types catch a misspelled field or a missing reference while you build,
before the site ever calls Coho.

You need the app from [Generate the typed classes](02_TYPED_CLASSES.md), with its classes
generated from your project and its `.env` filled in.

The app came from [laravel-blog-starter](../laravel-blog-starter/README.md), whose layout,
styles, pages and reads are already written. This page shows you where each is, so that
pages 4 to 6 can add to them.

```
~/workarea/
└── blog-site/   the app, from page 2
```

## 1. Look at what is there

```
blog-site/
├── coho.config.json            where the content model is read from, and where its classes go
├── app/
│   ├── Content/                the generated classes: BlogPost, TeamMember, Tag, Coho
│   ├── Http/Controllers/
│   │   └── PostController.php  the latest posts, and a post: the two reads
│   └── Site.php                the site's name, its locale, how dates look, and markdown as HTML
├── resources/views/
│   ├── layout.blade.php        around every page: the header, the footer and the title
│   ├── posts/index.blade.php   the home page: the latest posts
│   ├── posts/card.blade.php    one post in a list
│   ├── posts/show.blade.php    a post, with its author, its tags and its related posts
│   └── errors/                 what an unknown address shows, and a failed read
├── routes/web.php              the two addresses: / and /posts/{slug}
├── routes/console.php          the posts command, from page 2
├── public/site.css             the styles
└── tests/                      the pages, tested against a Coho that is not there
```

The site keeps nothing of its own, so there is no database and no front-end build: its
content is Coho's, and its styles are one CSS file.

## 2. Run it

```bash
cd ~/workarea/blog-site
```

```bash
php artisan serve
```

Open http://localhost:8000. You see the site's name and **Latest posts**, with both posts,
each with its date, its author and its summary. The roundabout post is marked **Featured**.

The site reads the same `.env` as the `posts` command on page 2, so there is nothing more
to set. Sharing one token between them is fine: they are the same app. The pages render on
the server, so the token never reaches a visitor's browser.

## 3. How the client gets there

Nothing in the app creates the Coho client. `coho-cms/delivery-sdk` has a service provider,
which Laravel discovers by itself, and which builds one `App\Content\Coho` from the
`COHO_*` values in `.env`. A controller asks for it by naming its type, as the command on
page 2 did. `routes/web.php` sends each address to a method of `PostController`:

```php
Route::get('/', [PostController::class, 'index'])->name('home');
Route::get('/posts/{slug}', [PostController::class, 'show'])->name('post');
```

## 4. List the posts

Open `app/Http/Controllers/PostController.php`. `index` reads the posts, newest first:

```php
public function index(Coho $coho): View
{
    // Depth 1 follows each post's links one step, so a card can name its author.
    $posts = $coho->blogPost->list(order: '-publishedAt', limit: self::LATEST, depth: 1);

    return view('posts.index', ['posts' => $posts]);
}
```

`resources/views/posts/index.blade.php` shows each with the same markup. That is a
**repeater**: in Blade, a `@foreach` over the list:

```blade
@foreach ($posts as $post)
    <li>@include('posts.card', ['post' => $post])</li>
@endforeach
```

`resources/views/posts/card.blade.php` is one post in the list. It names the author through
`Site::author($post)`, in `app/Site.php`:

```php
public static function author(BlogPost $post): ?TeamMember
{
    return $post->author instanceof TeamMember ? $post->author : null;
}
```

The post was read with `depth: 1`, so `$post->author` is the team member itself. Read with
no depth, it would be a stub, and the card would leave the author out rather than fail.

## 5. Show a post's tags and related posts

Open a post. It shows its title, its author and its body, with a box about the author.
`show` reads it by its slug, again with `depth: 1`, so its tags and related posts come in
the same request:

```php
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
```

`resources/views/posts/show.blade.php` has two more repeaters, one over each list:

```blade
@foreach ($tags as $tag)
    <li>{{ $tag->name }}</li>
@endforeach
```

```blade
@foreach ($related as $other)
    <li><a href="{{ route('post', ['slug' => $other->slug]) }}">{{ $other->title }}</a></li>
@endforeach
```

The Elm Street post shows the Drainage and Project notes tags, and links to the roundabout
post. The roundabout post has no related posts, so it has no **Related posts** section.

`Unresolved::resolved()` is there because a reference is not always an entry. `$post->tags`
is a list in which each item is a `Tag`, or an `Unresolved` stub for a link Coho could not
follow, such as a link to a deleted tag. `resolved()` leaves the stubs out, and gives you
the tags themselves.

The post's body is markdown. The view hands it to `Site::markdown()`, which turns it into
HTML, and shows any HTML an author typed into it as text rather than running it:

```blade
<div class="prose">{{ Site::markdown($post->prose($post->body)) }}</div>
```

## 6. Let the types catch a mistake

The classes come from the content model, so the app knows every field. The starter has
PHPStan set up to check the app's code against them. In `app/Site.php`, in `author`, change
`$post->author` to `$post->autor`. Your editor marks it straight away, and so does the
check:

```bash
composer analyse
```

```
 ------ -----------------------------------------------------------------
  Line   Site.php
 ------ -----------------------------------------------------------------
  38     Access to an undefined property App\Content\BlogPost::$autor.
 ------ -----------------------------------------------------------------
```

Change it back to `$post->author`.

PHPStan reads PHP, not Blade, so a mistake inside a view is caught by the tests instead.
In `resources/views/posts/show.blade.php`, change `$tag->name` to `$tag->nmae`, and run
them:

```bash
composer test
```

```
Undefined property: App\Content\Tag::$nmae (View: …/resources/views/posts/show.blade.php)
```

The tests in `tests/Feature/BlogTest.php` ask for each page and check what comes back, with
a stand-in for Coho, `tests/FakeCoho.php`, that answers from a small blog in
`tests/Fixtures/content.php`. They need no network and no token, so they run anywhere.
Change it back to `$tag->name`.

The same goes for a field removed from a content type: once the classes are regenerated
without it, every read of it fails the check or a test, not a page in production.

## 7. When the content model changes

`composer content` pulls the types and regenerates `app/Content`. PHP loads a class when a
request first needs it, so the next page you open uses the new classes: there is nothing
to rebuild, and nothing to restart.

In a build, check that the committed classes still match the types they were made from:

```bash
vendor/bin/coho-codegen check
```

```
Generated code is up to date.
```

It fails when `coho-ir.json` was pulled again and the classes were not regenerated.

## Where to go from here

- **Make it yours.** The site's name is in `app/Site.php`, and the styles are in
  `public/site.css`. A post's `layout` field sets its width: `wide` and `landing` are wider.
- **Read more content** through `Coho` in a controller. An author page, for example, would
  read `$coho->teamMember->bySlug($slug)`.
- **Publish it.** The client reads through Laravel's cache, for as long as Coho says each
  answer may be kept, and a preview is never cached. A published site reads released
  content with a delivery key, rather than `dev` with a token, set as the host's
  environment variables rather than `.env`. That is a later tutorial.

## If something goes wrong

- **`Coho: there is no App\Content\Coho`:** `app/Content` is empty. Run `composer content`
  (page 2, step 4).
- **`Coho: COHO_DELIVERY_URL is needed to read released content`:** no preview token
  reached the app, so it took the run for a release. Check `COHO_PREVIEW_TOKEN` in `.env`.
- **`Coho: COHO_ACCOUNT, COHO_PROJECT are needed to read a preview, since
  COHO_PREVIEW_TOKEN is set`:** set them in `.env` (page 2, step 6).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT`.
- **The page says `Something went wrong`, with nothing more:** `APP_DEBUG` is `false` in
  `.env`, so the site shows a visitor's page instead of the error.
  `storage/logs/laravel.log` has what Coho said.
- **The page shows no posts, and no error:** check that `dev` has posts:
  `php artisan posts` lists them.
- **`No application encryption key has been specified`:** run `php artisan key:generate`.

Next: [Images and downloads](04_IMAGES_AND_ASSETS.md).
