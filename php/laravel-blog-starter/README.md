# Laravel blog starter

A Laravel blog, ready to read its posts from Coho. The layout, the styles, the pages, the
reads and the typed classes they read into are done. What is left is yours: your project's
name, and a token.

It is built for the content model in [cli-laravel-blog](../cli-laravel-blog/README.md),
with the `blogPost`, `teamMember` and `tag` types.
[Generate the typed classes](../cli-laravel-blog/02_TYPED_CLASSES.md) and
[Build the Laravel blog](../cli-laravel-blog/03_APPLICATION.md) walk through setting it up,
step by step.

```
laravel-blog-starter/
├── composer.json               the site's packages: Laravel, and Coho's delivery SDK
├── coho.config.json            where the content model is read from, and where its classes go
├── coho-ir.json                the content model, as coho-codegen pull last read it
├── app/
│   ├── Content/                the classes generated from it: BlogPost, TeamMember, Tag, Coho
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
├── routes/console.php          the site's own Artisan commands: none yet
├── public/site.css             the styles
├── tests/                      the pages, tested against a Coho that is not there
└── .env.example                the values the site reads
```

## In short

You need PHP 8.3 or later, and [Composer](https://getcomposer.org).

1. Copy this folder to where your site will live, such as `~/workarea/blog-site`. Copy
   the folder itself: `.env.example` and `.gitignore` are hidden in Finder, and selecting the
   files inside it leaves them behind.
2. `composer install`.
3. Copy `.env.example` to `.env`, which git ignores, and run `php artisan key:generate`.
   Fill in `COHO_ACCOUNT`, `COHO_PROJECT`, and a project token as both `COHO_PREVIEW_TOKEN`
   and `COHO_TOKEN`.
4. Put the same account and project in `coho.config.json`, or let
   `vendor/bin/coho-codegen init --url https://api.coho-cms.com --ref dev` fill them in
   from the token. Then read your content model and generate its classes:

   ```bash
   composer content
   ```

5. Run it, and open http://localhost:8000:

   ```bash
   php artisan serve
   ```

6. `composer test` runs the pages against a small blog in `tests/Fixtures/content.php`, with
   no network and no token.
7. `composer analyse` checks the site's code against the generated classes, with PHPStan.

## Reading content

A controller asks for the Coho client by its type, and Laravel hands it one built from the
`COHO_*` values in `.env`:

```php
public function show(Coho $coho, string $slug): View
{
    $post = $coho->blogPost->bySlug($slug, depth: 1);
    abort_if($post === null, 404);
    …
}
```

`$post` is an `App\Content\BlogPost`: `$post->title` is a `?string`, `$post->publishedAt` a
`DateTimeImmutable`, and `$post->author` an `App\Content\TeamMember`, so an editor completes
them and PHPStan checks them. Nothing in `app/Content` is written by hand. When the content
model changes, `composer content` reads it again and rewrites the classes, and
`vendor/bin/coho-codegen check` fails a build whose classes are behind the model.

The client reads through Laravel's cache, for as long as Coho says each answer may be kept.
A preview, which is what a project token reads, is never cached, so a saved change shows on
the next request.

## Released content

A preview reads `dev` or a branch live. To serve a release instead, clear
`COHO_PREVIEW_TOKEN`, set `COHO_REF` to a tag or an environment such as `prod`, and set
`COHO_DELIVERY_URL`, with `COHO_DELIVERY_KEY` unless the environment is public. No code
changes: which content the site reads is the deployment's choice.

## What the starter leaves out

The site keeps nothing of its own, so there is no database, no migrations, no `User`, no
queue, and no front-end build: sessions and the cache are files, and the styles are one CSS
file. Each comes back the way Laravel documents it, with nothing here to undo first.
