# Moving a WordPress site into Coho

Most examples of a WordPress migration use a tidy blog. Real sites are not tidy: ten years of
editors, plugins, and good intentions are in there, and that is the hard part. So this sample
starts by building one that is not tidy, and says why every piece of it is there.

The site belongs to **Spall & Ravel Associates**, a small civil engineering practice that does
not exist. It is the same firm as in the [blog samples](../php/cli-laravel-blog/README.md):
Elm Street, the roundabout, Priya, and Tom are all here, on the site they had before.

## What you get for moving

In WordPress, a page is its content, its layout, and the code that draws it, all in one row.
You cannot take one without the others, which is why changing a theme is a project and
changing a platform is a bigger one.

Moving separates them once. After that your content is entries with types and fields, and
nothing in it says how it is drawn. **So the front end becomes a choice, and one you can
change.** We read this content with Laravel, because a WordPress team already knows PHP. The
same entries work as well with any of these, and your editors would not notice the
difference:

| | Start from |
|---|---|
| PHP | [Laravel](../php/cli-laravel-blog/README.md) |
| TypeScript | [Next.js](../node/cli-next-blog/README.md) |
| .NET | [ASP.NET Core](../dotnet/cli-razor-blog/README.md) |
| Python | [FastAPI](../python/cli-fastapi-blog/README.md) |
| Java, Kotlin | [Spring Boot](../java/cli-spring-blog/README.md), [Ktor](../kotlin/cli-ktor-blog/README.md) |

You can also run two at once, or replace one later. The migration is the part you do once.

## The steps

1. **[Start the site](01_START_THE_SITE.md)**: one command, and a WordPress with twelve years
   of history on http://localhost:8088.
2. **[Audit it](02_AUDIT_THE_SITE.md)**: find out what is really in there. This works on your
   own site too, and needs no Coho account.

3. **[Convert it](03_CONVERT_IT.md)**: take the content out, give it types, and get a list of
   what needs a decision. No Coho account needed here either.
4. **[Load it](04_LOAD_IT.md)**: put it on a branch in Coho, check it, and do it again when
   WordPress changes.

5. **[Read it from Laravel](05_READ_IT_FROM_LARAVEL.md)**: the same pages at the same addresses,
   on a site that has never heard of WordPress.

Menus, redirects, drafts, the pages made with Elementor, and the site's settings are next.

```
wordpress-migration/
├── Makefile             every command; `make help` lists them
├── audit/               counts what is in any WordPress site; reads only
├── extract/             writes down what is in a WordPress site; reads only
├── types/               the content model
├── migrate/             converts, loads, verifies, and reports
├── expected/            what each entry should come out as
├── laravel/             a site that reads the entries
├── fixture/
│   ├── CONTENT.md       everything on the site, and why it is there
│   ├── manifest.yaml    the same, for programs
│   ├── patterns.yaml    each way WordPress keeps something, and what we suggest in Coho
│   ├── seeder/          writes the site, one file per era
│   ├── theme/           the firm's theme, which registers what a theme should not
│   ├── tests/           checks each pattern against the rows in the database
│   └── media/           drawings and documents, made for this sample
└── tools/
```

## Before you start

You need [Docker](https://docs.docker.com/get-docker/), with about 2 GB free for its images,
and `make`. From step 3 on, and to run the checks, you
need [uv](https://docs.astral.sh/uv/). Step 5 needs PHP 8.3 and [Composer](https://getcomposer.org). Only
steps 4 and 5 need a Coho account.

```bash
git clone https://github.com/coho-cms/coho-samples.git
cd coho-samples/wordpress-migration
```

## What it does not cover

Multisite, WPML, Divi, WPBakery, and block themes. The German half of the site and the shop
are still to come.
