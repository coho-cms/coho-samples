# 2. Generate the typed classes

Now we'll give a Laravel app convenient access to the content: a PHP class for each content
type, generated from the types themselves, and a client that reads entries into them. In
PHP the classes go straight into the app, under `app/Content`, where its autoloader already
looks. There is no separate package to build or publish.

This step in the tutorial copies a Laravel app, generates its classes from `dev`, and writes
a small command that lists the posts. `dev` follows the head of the trunk, which is where
your development work is most likely to be.

After that, we'll show how you can create your own content branch, point the app at that
branch without changing its code, and when you're happy with the content changes, merge that
into the version branch.

Everything on this page uses two credentials: your `coho login`, for the CLI, and project
tokens, for the code generator and the app. Releasing content to `qa` and reading it with a
delivery key, the way a published website does, is a later tutorial.

## 1. Create a project token

The code generator reads the types with a project token. Create one that can only read, and
copy it somewhere safe; it is shown once:

```bash
coho token create --role viewer --label "blog-site codegen"
```

As on page 1, the token is the line under `Project token`, starting `coho_pt_`, and it is
shown only this once: see [Finding your token](01_CONTENT.md#finding-your-token) if you
lose it. A token belongs to one project, so it is all the generator needs to know which
project it is for: there are no account or project IDs to copy.

The token from page 1's preview would work here too. A token of its own for each use
means each can be revoked without breaking the others.

## 2. Copy the app

The app starts from [laravel-blog-starter](../laravel-blog-starter/README.md): Laravel,
with Coho's delivery SDK, and a blog's pages already written. Page 3 is about those pages.
This page uses only the app around them.

Copy it to a folder of its own, outside this repository, such as `~/workarea`. From the
folder you cloned the samples into:

```bash
cp -R coho-samples/php/laravel-blog-starter ~/workarea/blog-site
cd ~/workarea/blog-site
```

Copy the folder itself, not the files selected inside it. Two of them, `.env.example` and
`.gitignore`, are hidden in Finder, and a copy made that way leaves them behind.

Install its packages, and give it its settings file and an application key:

```bash
composer install
```

```bash
cp .env.example .env
php artisan key:generate
```

`composer install` brings Laravel and `coho-cms/delivery-sdk`, which is three things in one
package: the client that reads content, the code generator `vendor/bin/coho-codegen`, and
a service provider that sets the client up in a Laravel app. `.env` holds the app's
settings and its tokens, and the app's `.gitignore` keeps it out of git.

## 3. Point it at your project

```bash
vendor/bin/coho-codegen init --url https://api.coho-cms.com --ref dev
```

It asks for the project token from step 1. Paste it; it is not shown as you do. Coho says
which account and project the token is for, and the app is set up for them:

```
Updated coho.config.json.
It reads blog-sample, in <your account>, with the token in .env.

Next:
  vendor/bin/coho-codegen pull
  vendor/bin/coho-codegen generate
```

`coho.config.json` says where the types come from and where their classes go. It holds no
secret, so it is committed with the app:

```json
{
  "url": "https://api.coho-cms.com",
  "account": "<account-id>",
  "project": "<project-id>",
  "ref": "dev",
  "typeModel": "coho-ir.json",
  "outDir": "app/Content",
  "namespace": "App\\Content"
}
```

The token went into `.env`, as `COHO_TOKEN`.

## 4. Generate the classes

Fetch the types from `dev`, and generate the app's classes from them:

```bash
vendor/bin/coho-codegen pull
```

```bash
vendor/bin/coho-codegen generate
```

`pull` writes the types to `coho-ir.json`, and `generate` writes a class for each into
`app/Content`. The starter came with both, made from this tutorial's content model, so that
it runs before it has a project. Now they are made from yours.

`generate` warns that the types came from a branch, whose types can change. That is
expected while you develop: the classes follow `dev`, so they change when `dev` does. It is
a reminder for later. When you deploy the site, generate from a tag, so a deployed version
always means the same types.

Open `app/Content/BlogPost.php`. Every field of the content type is a property with a type:

```php
final class BlogPost extends Runtime\Entry
{
    /** Title. Null where the locale has no translation. */
    public readonly ?string $title;
    …
    /** Published at */
    public readonly \DateTimeImmutable $publishedAt;

    /** Author */
    public readonly TeamMember|Runtime\Unresolved|null $author;

    /**
     * Tags
     *
     * @var list<Tag|Runtime\Unresolved>
     */
    public readonly array $tags;
    …
}
```

Beside it are `TeamMember.php`, `Tag.php`, and `Coho.php`, the client that reads them.
Nothing in `app/Content` is written by hand, and it is committed with the app, so a
deployment needs no token to build. From here on, one command does both steps:

```bash
composer content
```

## 5. Write your own code

Code in a Laravel app asks for the client by its type, `App\Content\Coho`, and Laravel
hands it one. Try it with a small Artisan command. Open `routes/console.php`, which holds
the app's own commands, and make this the whole file, `<?php` line included. The command
lists the blog posts, newest first, with each one's author, from whichever ref the app is
given:

```php
<?php

use App\Content\Coho;
use App\Content\TeamMember;
use Illuminate\Support\Facades\Artisan;

Artisan::command('posts', function (Coho $coho)
{
    // Depth 1 brings each post's author, tags and related posts in the same request.
    $posts = $coho->blogPost->list(order: '-publishedAt', depth: 1);

    $this->line('Blog posts on ' . config('coho.ref') . ":\n");
    foreach ($posts as $post)
    {
        $author = $post->author instanceof TeamMember ? $post->author->fullName : 'no author';
        $this->line("  {$post->publishedAt->format('Y-m-d')}  {$post->title}, by {$author}");
        $this->line("              {$post->summary}\n");
    }
})->purpose('List the blog posts, newest first');
```

`$coho->blogPost` reads blog posts, and there is one such reader for each content type.
The types come from the generated classes, so your editor completes `$post->title`, and a
misspelled field such as `$post->autor` is marked as you type rather than found at
runtime.

`$post->author` is checked before it is read because a reference is not always an entry.
It is the team member, or a stub saying why Coho did not follow the link, or `null` when
the post has no author.

## 6. Say where dev is

The app needs a credential to read `dev`. Create a project token for it, rather than
reusing the generator's `COHO_TOKEN`. They could be the same token, but the generator's is
only needed where classes are generated, while this one goes wherever the app runs, so each
can be revoked without breaking the other:

```bash
coho token create --role viewer --label "blog-site preview"
```

Copy the token from under `Project token`, as before.

Open `.env`. The Coho values are near the end. Fill in the three that are empty, with the
`account` and `project` that `init` wrote into `coho.config.json`, and with the token.
`coho status` shows the same two IDs, beside `account` and `project`, while the CLI is on
this project.

```
COHO_URL=https://api.coho-cms.com
COHO_ACCOUNT=<account-id>
COHO_PROJECT=<project-id>
COHO_REF=dev
COHO_LOCALE=en-US
COHO_PREVIEW_TOKEN=<preview-token>
```

`COHO_URL` is Coho's own address, the one the CLI uses. `COHO_LOCALE` picks the
translation of localized fields, such as the titles. The names are the same in every Coho
SDK, so a deployment's settings serve an app in any language.

## 7. Run it against dev

```bash
php artisan posts
```

```
Blog posts on dev:

  2026-10-01  What the drainage survey found under Elm Street, by Tom Okafor
              The corrected summary.

  2026-09-15  Why every roundabout needs a second opinion, by Priya Shah
              A roundabout that looks right on paper can still jam at rush hour. Here is how we check.
```

## 8. Work on a content branch

A branch is your own copy of the content, where you can change things without touching
`dev`. Create one from the trunk:

```bash
coho branch create feature/spring-update --from v0.0.x
```

Change a post on the branch. `--ref` says which branch a command works on:

```bash
coho --ref feature/spring-update entry put @elm-street-drainage \
    --set 'summary={"en-US":"Rewritten on a branch."}'
```

Point the app at the branch. An environment variable wins over `.env`, so nothing else
changes:

```bash
COHO_REF=feature/spring-update php artisan posts
```

The Elm Street post now shows `Rewritten on a branch.` Run the command from step 7 again:
`dev` still shows `The corrected summary.` If you are a developer working on your own branch
for a while, set `COHO_REF` to your branch in `.env` until you're done.

If a branch changes a content type, generate the classes from it too:

```bash
vendor/bin/coho-codegen pull --ref feature/spring-update && vendor/bin/coho-codegen generate
```

## 9. Merge the branch

When you are happy with the change, see what merging it into the trunk would do:

```bash
coho diff v0.0.x feature/spring-update
```

Then merge it. `--reviewed` checks that nothing changed since that diff:

```bash
coho merge feature/spring-update --into v0.0.x -m "Rewrite the Elm Street summary" --reviewed
```

Run the command from step 7 again. `dev` follows the trunk, so it now shows
`Rewritten on a branch.` too.

Creating the branch made it the CLI's current ref. Now that it is merged, switch back to
the trunk, so the commands that follow work there again:

```bash
coho ref switch v0.0.x
```

`coho status` shows `v0.0.x` as the ref again.

## One model, several apps

Generating into the app is the short path, and right for one site. When several PHP apps
read the same project, generate the classes into a Composer package of their own instead,
and have each app require it. `outDir` and `namespace` in `coho.config.json` say where the
classes go and what they are called, and in a Laravel app `config/coho.php` names the
client to hand out: publish it with `php artisan vendor:publish --tag=coho-config`.

## If something goes wrong

- **`cp: .env.example: No such file or directory`:** the starter's hidden files were not
  copied. Copy `.env.example` and `.gitignore` from `coho-samples/php/laravel-blog-starter`
  into `blog-site`.
- **`composer install` cannot find `coho-cms/delivery-sdk`:** check that Composer can reach
  Packagist: `composer show coho-cms/delivery-sdk --all` lists its versions.
- **`vendor/bin/coho-codegen` is not found:** run `composer install` in `blog-site` first.
  The tool is installed with the app's packages, so it runs only there.
- **`init` says `Coho refused the token`:** with `401`, the token is mistyped, revoked or
  expired: create another. With `404`, check `--url`: it is Coho's own address. Nothing is
  written when the token is refused, so run it again as it was.
- **`init` says `A project token starts coho_pt_`:** what was pasted is not a project
  token. Copy the line under `Project token` (step 1).
- **`pull` says `COHO_TOKEN is not set`:** `init` was run without a token. Set `COHO_TOKEN`
  in `.env` to the token from step 1.
- **`pull` fails with `401` or `403`:** check `COHO_TOKEN` in `.env`. It must be a project
  token for this project.
- **`generate` says `coho.config.json has no namespace`:** the file has lost its
  `namespace`. Set it to `"App\\Content"`.
- **`php artisan posts` prints the code, then `Command "posts" is not defined`:**
  `routes/console.php` has lost its first line, `<?php`, so PHP takes the file for plain
  text. Put the line back.
- **`Command "posts" is not defined`, and no code:** the command is not in
  `routes/console.php` (step 5). Check that the file is saved, and in `blog-site`.
- **`Coho: COHO_DELIVERY_URL is needed to read released content`:** no preview token
  reached the app, so it took the run for a release. Check `COHO_PREVIEW_TOKEN` in `.env`
  (step 6).
- **`Coho: COHO_ACCOUNT is needed to read a preview, since COHO_PREVIEW_TOKEN is set`, or
  another value:** set it in `.env` (step 6).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT` in `.env`.
- **`REF_NOT_FOUND` on the branch:** check the branch name in `COHO_REF` against
  `coho branch list`.
- **A change to `.env` has no effect:** the app's configuration was cached at some point.
  `php artisan config:clear` makes it read `.env` again.

Next: [Build the Laravel blog](03_APPLICATION.md).
