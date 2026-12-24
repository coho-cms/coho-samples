# 5. Read it from Laravel

The content is in Coho, and nothing in it says how it is drawn. So a site has to say that, and
this page runs one: [`laravel/`](laravel), a small Laravel application. It has the same pages
as the WordPress site at the same addresses, and it looks nothing like it.

You need PHP 8.3 or later, [Composer](https://getcomposer.org), and the content from
[step 4](04_LOAD_IT.md) on its branch.

## See it work first

The tests need no account and no network. They read [`expected/`](expected), which is what the
migration makes, and they visit every page:

```bash
cd laravel
composer install
composer test
```

They fail if an entry does not answer at its old address, if a link goes nowhere, or if
anything of WordPress is left on a page.

## Run it

Make a token that can only read. It is for the project that the CLI is on, which `coho status`
shows, so check that it is the one from step 4:

```bash
coho status
coho token create --role viewer --label "Laravel site"
```

Copy `.env.example` to `.env`, and give Laravel a key:

```bash
cp .env.example .env
php artisan key:generate
```

In `.env`, put the token in `COHO_PREVIEW_TOKEN`, and the two IDs that `coho status` shows in
`COHO_ACCOUNT` and `COHO_PROJECT`. `COHO_REF` is `import/wordpress`, the branch that step 4 made. Then:

```bash
php artisan serve
```

Open http://localhost:8000, with http://localhost:8088 beside it.

This is a preview, so an entry that you change in Coho is changed on the next request. Try it
with the safety notice: it is one entry, and twelve pages show it.

## An address is a field

WordPress works an address out, from a slug, a date, and a parent. In Coho it is a field,
`path`, that the migration filled in. So Laravel has one route for all of them:

```php
Route::get('/{path?}', [SiteController::class, 'show'])->where('path', '.*');
```

Coho reads an entry by its id or its slug, and not by a field, so
[`app/Library.php`](laravel/app/Library.php) reads the entries, and keeps a list of their
addresses for a minute. The controller finds the address in it, reads the entry, and picks a
view by the entry's type:

```php
$entry instanceof BlogPost => view('post', ['post' => $entry]),
$entry instanceof Project => view('project', ['project' => $entry]),
```

`BlogPost` and `Project` are classes that `coho-codegen` made from the types, so your editor
knows what a project has, and PHPStan checks it (`composer analyse`).

This suits a site with hundreds of entries. For one with many thousands, give each type its
own route, and read the entry by its slug.

## A section is a view

A page is a list of sections, and each section has the name of its component. So does the view
that draws it, and this is all of the code between them:

```blade
@foreach ($sections as $section)
    @includeIf("sections.{$section->type}")
@endforeach
```

| The section | What draws it |
|---|---|
| `richText` | [`sections/richText.blade.php`](laravel/resources/views/sections/richText.blade.php) |
| `contentList`, a list that builds itself | [`sections/contentList.blade.php`](laravel/resources/views/sections/contentList.blade.php) |
| `featureList`, which was three Elementor boxes | [`sections/featureList.blade.php`](laravel/resources/views/sections/featureList.blade.php) |
| `formLink`, a form that two pages show | [`sections/formLink.blade.php`](laravel/resources/views/sections/formLink.blade.php) |
| `sharedSectionLink`, an entry that many pages show | [`sections/sharedSectionLink.blade.php`](laravel/resources/views/sections/sharedSectionLink.blade.php) |

Add a component to the model, and a view with its name, and editors can use it.

## What was a theme's, and is the site's now

- **How wide a picture is.** A body names a picture, and
  [`app/Markdown/Pictures.php`](laravel/app/Markdown/Pictures.php) decides how it is shown.
  Change the width there, and every picture in a body changes. In WordPress the size was in the
  body, beside each picture.
- **The title of a page.** The SEO plugin's template was `%%title%% | %%sitename%%`. It is a
  line in the layout, and no entry has it.
- **What a list shows.** Ten posts on a page, newest first, and a category includes the ones
  under it, because that is what WordPress did and people have links to it.

## The menus are content

The layout asks for the menus, and knows nothing of what is in them:

```blade
@include('parts.menu', ['items' => $library->menu('main')])
```

An item with no label takes the name of the page it points at. Every page needs the menus, so
they are kept for a minute, as the addresses are. A change to one can take that long to show.

## So is what is on every page

The site's name, the notice at the top, the phone number, and the small print are in the entry
called `site-settings`. Turn `showNotice` off in Coho and the notice goes, with no release and
no developer. The office's address in the footer is the office's own, so it is in one place.

The page that says Coho could not be read cannot ask Coho for its name. That one uses
`APP_NAME`.

## The form

What the form asks is an entry, so an editor can add a question or change what the button says.
What happens to an answer is code, in
[`EnquiryController.php`](laravel/app/Http/Controllers/EnquiryController.php). It checks each
answer by the kind of its field, emails them to `ENQUIRIES_TO`, and keeps nothing. Replying to the
email replies to the person who wrote. If an answer is wrong, or the email cannot be sent, the
visitor is back on the page with everything they typed still in it.

`MAIL_MAILER` is `log` here, so nothing is sent. Fill in the form at http://localhost:8000/contact/
and read the email at the end of `storage/logs/laravel.log`. Before a real site opens:

- Set `ENQUIRIES_TO`, `MAIL_FROM_ADDRESS`, and a
  [mailer that sends](https://laravel.com/docs/mail#configuration). With `log`, people are thanked
  and nobody gets their message.
- If the site is behind a load balancer or a CDN,
  [tell Laravel to trust it](https://laravel.com/docs/requests#configuring-trusted-proxies). One
  visitor can send five in a minute, and otherwise all of your visitors look like one.
- Do not let a CDN keep the pages that have a form. Each visitor's has a token of its own in it.

A hidden field catches simple programs that fill in everything. If you get more spam than that,
add a captcha. If you would rather not run any of this, use a form service, and put its address
in `formLink.blade.php`.

What it says when an answer is wrong, such as "This is not an email address.", is in the
controller, and in German in `lang/de-DE.json`. Move those into Coho too if your editors want
them.

## Two languages

An entry has a `path` for each language it is in, so the list of addresses says which language
each one belongs to. Nothing in the site looks for `/de/`. It reads the entry in that language:

```php
$entry = $this->coho->byId($routes[$path]['id'], depth: 1, locale: $routes[$path]['locale']);
```

One read gives one language. **Coho leaves out what has no translation, and does not put another
language in its place**, so the site decides what to do about each gap:

| What has no translation | What the site does |
|---|---|
| A post, a project, or a menu item | It is not in the lists or the menu of that language |
| Somebody who wrote a post, with no page in it | Their name, without a link |
| A section of a page | It is left out |
| The notice, the office's name, and a link's label | The site's own language |

That last row is why the notice about Weir Street is in English on a German page. Nobody
translated it in WordPress either.

If a page is in both languages, the header has a link to the other one, and search engines are
told with `hreflang`. Words that belong to the site and not to an entry, such as "Older" and
"This is not an email address.", are in [`lang/de-DE.json`](laravel/lang/de-DE.json). A test
fails if one is missing.

For a third language, add it to `languages` in [`config/site.php`](laravel/config/site.php), and
a file for it in `lang/`. The rest is an editor's work.

## See a draft

Each draft is on a branch, and `COHO_REF` says which branch the site reads. So this is the whole
site as it will be when that post is merged:

```bash
COHO_REF=scheduled/2030-12-02-before-the-frost php artisan serve --no-reload --port=8001
```

Open http://localhost:8001/2030/12/before-the-frost/. The site on port 8000 has nothing at that
address, because nobody has merged it.

## Old addresses

When nothing is at an address, the site looks for a `redirect` entry before it says so. One
that has a new address sends people there in one step, and one that has none answers that the
page is gone, which tells a search engine to stop asking.

What is here now comes first. If somebody makes a page at an address that redirects, they get
their page.

We asked both sites for each of the 138 addresses that we could find on the old one, in both languages.
118 are a page on both, and 16 are one redirect to a page here. These are the other four:

| | How many | Why there is nothing |
|---|---|---|
| Tags that nothing had | 2 | They were empty lists |
| The client area | 1 | It had a password, so it was left behind |
| A brochure from 2016 | 1 | It was a broken link on WordPress too |

The addresses of the files themselves, under `/wp-content/uploads/`, are not among them. If
other sites link to your PDFs, those need redirects too, and your web host is the place for them.

The site has no comments and no search.

## Now change your mind

Suppose that next year somebody would rather use Next.js. The entries stay where they are, and
so do the editors. What you write again is what is in `laravel/`: about 1,700 lines and
a stylesheet, and 570 of those lines are views. You could run both for a while, and move one section of the site at a
time, because both would be reading the same content.

That is what the migration was for. Taking the content out of WordPress was the hard part, and
you do it once. Laravel is what we used here because a WordPress team knows PHP.
[Next.js](../node/cli-next-blog/README.md), [Ktor](../kotlin/cli-ktor-blog/README.md),
[Spring Boot](../java/cli-spring-blog/README.md), [FastAPI](../python/cli-fastapi-blog/README.md),
and [ASP.NET Core](../dotnet/cli-razor-blog/README.md) read it just as well, and so would Rust
or Go.
