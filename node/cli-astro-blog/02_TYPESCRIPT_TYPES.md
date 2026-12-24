# 2. Generate the TypeScript types

Now we'll give an Astro site convenient access to the content: a TypeScript interface for
each content type, generated from the types themselves, and a client that reads entries into
them. They go straight into the site, in `src/coho`. There is no separate package to build or
publish.

This step in the tutorial copies an Astro site, generates its types from `dev`, and writes a
small script that lists the posts. `dev` follows the head of the trunk, which is where your
development work is most likely to be.

After that, we'll show how you can create your own content branch, point the site at that
branch without changing its code, and when you're happy with the content changes, merge that
into the version branch.

Everything on this page uses two credentials: your `coho login`, for the CLI, and a project
token, for the site. Page 7 releases the content, and reads it with a delivery key.

## 1. Create a project token

The site reads `dev` with a project token. Create one that can only read, and copy it
somewhere safe; it is shown once:

```bash
coho token create --role viewer --label "blog-site"
```

As on page 1, the token is the line under `Project token`, starting `coho_pt_`: see
[Finding your token](01_CONTENT.md#finding-your-token) if you lose it. The token from page 1
would work here too, but a token of its own for each use means each can be revoked without
breaking the others.

## 2. Copy the site

The site starts from [astro-blog-starter](../astro-blog-starter/README.md): Astro, with
Coho's delivery client and code generator, and a blog's pages already written. Page 3 is
about those pages. This page uses only the project around them.

Copy it to a folder of its own, outside this repository, such as `~/workarea`. From the
folder you cloned the samples into:

```bash
cp -R coho-samples/node/astro-blog-starter ~/workarea/blog-site
cd ~/workarea/blog-site
```

Copy the folder itself, not the files selected inside it. Three of them, `.env.example`,
`.env.prod.example`, and `.gitignore`, are hidden in Finder, and a copy made that way leaves
them behind.

Install its packages, and give it its settings file:

```bash
npm install
```

```bash
cp .env.example .env
```

Two of the packages are Coho's. `@coho-cms/delivery` is the client that reads content, and
`@coho-cms/codegen` generates the types.

## 3. Point it at your project

The site needs to know which project is yours. `coho status` shows the account and the
project, each as a name followed by its ID in parentheses:

```bash
coho status
```

Open `coho.config.json`, and put the two IDs in `account` and `project`. It says where the
content model comes from and where its TypeScript goes. It holds no secret, so it is
committed with the site:

```json
{
  "url": "https://api.coho-cms.com",
  "account": "<account-id>",
  "project": "<project-id>",
  "ref": "dev",
  "typeModel": "coho-ir.json",
  "outDir": "src/coho"
}
```

Then open `.env`. Put the same two IDs in it, and the token from step 1 in both places:

```
COHO_URL=https://api.coho-cms.com
COHO_ACCOUNT=<account-id>
COHO_PROJECT=<project-id>
COHO_REF=dev
COHO_LOCALE=en-US
COHO_PREVIEW_TOKEN=<token>

COHO_TOKEN=<token>
```

`COHO_PREVIEW_TOKEN` is what the site reads content with, and `COHO_TOKEN` is what the code
generator reads the content model with. They are two names because a build server often needs
only one of them. `COHO_LOCALE` picks the translation of localized fields, such as the
titles. The site's `.gitignore` keeps `.env` out of git.

## 4. Generate the types

```bash
npm run types
```

```
Updated coho-ir.json from v0.0.x.
warning: Generated from 'v0.0.x', a branch: its types can change. Release builds should name a tag.
Wrote 4 files to src/coho.
```

That ran two commands. `coho-codegen pull` wrote the content types to `coho-ir.json`, and
`coho-codegen generate` wrote a TypeScript file for each into `src/coho`. The starter came
with both, made from this tutorial's content model, so that it type-checks before it has a
project. Now they are made from yours.

The warning is expected while you develop: the types follow `dev`, so they change when `dev`
does.

Open `src/coho/BlogPost.ts`. Every field of the content type is a property of the interface:

```ts
/** Blog post */
export interface BlogPost extends runtime.EntryBase<"blogPost">
{
    /** Title. Absent where the locale has no translation. */
    readonly title?: string;
    …
    /** Published at. An ISO 8601 date and time. */
    readonly publishedAt: string;

    /** Author */
    readonly author?: runtime.Linked<TeamMember>;

    /** Tags */
    readonly tags?: readonly runtime.Linked<Tag>[];
    …
}
```

Beside it are `TeamMember.ts`, `Tag.ts`, and `index.ts`, which has the client that reads
them. Nothing in `src/coho` is written by hand, and it is committed with the site, so a
build needs no token to type-check.

## 5. Write your own code

Try the client with a small script, before Astro is involved. Create the file
`scripts/posts.ts`, in a new folder, `scripts`. It lists the blog posts, newest first, with
each one's author, from whichever ref it is given:

```ts
import { configFromEnv } from '@coho-cms/delivery';
import { createCoho, isResolved } from '../src/coho/index.ts';

const coho = createCoho(configFromEnv(process.env));

// depth: 1 brings each post's author, tags and related posts in the same request.
const posts = await coho.blogPost.list({ order: '-publishedAt', depth: 1 });

console.log(`Blog posts on ${process.env.COHO_REF}:\n`);
for (const post of posts.items)
{
    const author = post.author && isResolved(post.author) ? post.author.fullName : 'no author';
    console.log(`  ${post.publishedAt.slice(0, 10)}  ${post.title}, by ${author}`);
    console.log(`              ${post.summary}\n`);
}
```

`configFromEnv` turns the `COHO_*` values into the client's settings. `coho.blogPost` reads
blog posts, and there is one such reader for each content type. The types are generated, so
your editor completes `post.title`, and underlines a misspelled field such as `post.titel`.

`post.author` is a link. `isResolved` asks whether the team member at the end of it came with
the post. It did not if the author was deleted, or if the read asked for no `depth`.

## 6. Run it against dev

```bash
node --env-file=.env scripts/posts.ts
```

```
Blog posts on dev:

  2026-10-01  What the drainage survey found under Elm Street, by Tom Okafor
              The corrected summary.

  2026-09-15  Why every roundabout needs a second opinion, by Priya Shah
              A roundabout that looks right on paper can still jam at rush hour. Here is how we check.
```

Node runs the TypeScript file as it is, and `--env-file` gives it the settings in `.env`.

## 7. Work on a content branch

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

Point the script at the branch. A variable set in the terminal wins over `.env`, so nothing
else changes:

```bash
COHO_REF=feature/spring-update node --env-file=.env scripts/posts.ts
```

The Elm Street post now shows `Rewritten on a branch.` Run the command from step 6 again:
`dev` still shows `The corrected summary.` The site works the same way: from
page 3 on, `COHO_REF=feature/spring-update npm run dev` previews the whole site from a branch.

If a branch changes a content type, generate the types from it too:

```bash
npx coho-codegen pull --ref feature/spring-update && npx coho-codegen generate
```

## 8. Merge the branch

When you are happy with the change, see what merging it into the trunk would do:

```bash
coho diff v0.0.x feature/spring-update --fields
```

Then merge it. `--reviewed` checks that nothing changed since that diff:

```bash
coho merge feature/spring-update --into v0.0.x -m "Rewrite the Elm Street summary" --reviewed
```

Run the command from step 6 again. `dev` follows the trunk, so it now shows
`Rewritten on a branch.` too.

Creating the branch made it the CLI's current ref. Now that it is merged, switch back to
the trunk, so the commands that follow work there again:

```bash
coho ref switch v0.0.x
```

`coho status` shows `v0.0.x` as the ref again.

## One model, several sites

Generating into the site is the short path, and right for one site. When several sites or
services read the same project, generate the types into a package of their own instead, and
install it in each: `npm create coho` sets that package up, and
[the Next.js sample](../cli-next-blog/02_CLIENT_LIBRARY.md) walks through it.

## If something goes wrong

- **`cp: .env.example: No such file or directory`:** the starter's hidden files were not
  copied. Copy `.env.example`, `.env.prod.example`, and `.gitignore` from
  `coho-samples/node/astro-blog-starter` into `blog-site`.
- **`npm install` warns `EBADENGINE`:** your Node.js is older than Astro 7 needs. Install
  22.23.4 or later.
- **`coho-codegen: command not found`:** `npm install` has not been run in `blog-site`.
- **`npm run types` writes `.rs` files into `src/coho`:** the same thing, on a computer that
  also has Coho's Rust code generator, which has the same name. Run `npm install`, delete the
  `.rs` files, and run `npm run types` again.
- **`npm run types` says `COHO_TOKEN is not set`:** the last line of `.env` is empty (step 3).
- **`npm run types` fails with `401`, `403`, or `404`:** check `COHO_TOKEN` in `.env`, and
  `account` and `project` in `coho.config.json`. The token must be for this project.
- **`COHO_DELIVERY_URL, COHO_PROJECT, COHO_REF are needed to read released content`:** no
  preview token reached the script, so it took the run for a release. Check
  `COHO_PREVIEW_TOKEN` in `.env`, and that the command has `--env-file=.env`.
- **`COHO_ACCOUNT is needed to read a preview, since COHO_PREVIEW_TOKEN is set`, or another
  value:** set it in `.env` (step 3).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired, or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT` in `.env`.
- **`REF_NOT_FOUND` on the branch:** check the branch name in `COHO_REF` against
  `coho branch list`.
- **`Unknown file extension ".ts"`:** your Node.js is too old to run TypeScript as it is.
  Install 22.23.4 or later.
- **A change to `.env` has no effect:** a variable of the same name is set in your terminal,
  and wins. `env | grep COHO_` shows them, and `unset` removes one.

Next: [Build the Astro blog](03_APPLICATION.md).
