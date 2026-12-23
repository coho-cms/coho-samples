# 2. Generate the Rust types

Now we'll give a Rust site convenient access to the content: a struct for each content
type, generated from the types themselves, and a client that reads entries into them. The
types go straight into the site, as its module `content`, so there is no separate crate to
build or publish.

This step in the tutorial copies a site, generates its types from `dev`, and writes a small
command that lists the posts. `dev` follows the head of the trunk, which is where your
development work is most likely to be.

After that, we'll show how you can create your own content branch, point the site at that
branch without changing its code, and when you're happy with the content changes, merge that
into the version branch.

Everything on this page uses two credentials: your `coho login`, for the CLI, and project
tokens, for the code generator and the site. Releasing content to `qa` and reading it with a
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

## 2. Copy the site

The site starts from [axum-blog-starter](../axum-blog-starter/README.md): Axum, with Coho's
delivery SDK, and a blog's pages already written. Page 3 is about those pages. This page
uses only the crate around them.

Copy it to a folder of its own, outside this repository, such as `~/workarea`. From the
folder you cloned the samples into:

```bash
cp -R coho-samples/rust/axum-blog-starter ~/workarea/blog-site
cd ~/workarea/blog-site
```

Copy the folder itself, not the files selected inside it. Two of them, `.env.example` and
`.gitignore`, are hidden in Finder, and a copy made that way leaves them behind.

Give it its settings file:

```bash
cp .env.example .env
```

`.env` holds the site's settings and its tokens, and the site's `.gitignore` keeps it out of
git.

Then install Coho's code generator, `coho-codegen`. It is a command of its own, installed
once for every Rust project on your machine, and it takes a minute or two to build:

```bash
cargo install coho-codegen --locked --git https://github.com/coho-cms/coho-delivery-sdk-rust --branch v2026.3.1
```

The site itself uses the other crate in that repository, `coho-delivery`, which reads
content. It is already in the site's `Cargo.toml`.

## 3. Point it at your project

```bash
coho-codegen init --url https://api.coho-cms.com --ref dev
```

It asks for the project token from step 1. Paste it; it is not shown as you do. Coho says
which account and project the token is for, and the site is set up for them:

```
Updated coho.config.json.
It reads blog-sample, in <your account>, with the token in .env.

Next:
  coho-codegen pull
  coho-codegen generate
```

`coho.config.json` says where the types come from and where the Rust goes. It holds no
secret, so it is committed with the site:

```json
{
  "url": "https://api.coho-cms.com",
  "account": "<account-id>",
  "project": "<project-id>",
  "ref": "dev",
  "typeModel": "coho-ir.json",
  "outDir": "src/content"
}
```

The token went into `.env`, as `COHO_TOKEN`.

## 4. Generate the types

Fetch the types from `dev`, and generate the site's Rust from them:

```bash
coho-codegen pull
```

```bash
coho-codegen generate
```

`pull` writes the types to `coho-ir.json`, and `generate` writes a file for each into
`src/content`. The starter came with both, made from this tutorial's content model, so that
it runs before it has a project. Now they are made from yours.

`generate` warns that the types came from a branch, whose types can change. That is
expected while you develop: the Rust follows `dev`, so it changes when `dev` does. It is a
reminder for later. When you deploy the site, generate from a tag, so a deployed version
always means the same types.

Open `src/content/blog_post.rs`. Every field of the content type is a field with a type:

```rust
/// Blog post.
#[derive(Debug, Clone)]
pub struct BlogPost {
    /// What every entry has: its id, slug, and locale.
    pub info: runtime::EntryInfo,
    /// Title. `None` where the locale has no translation.
    pub title: Option<String>,
    …
    /// Published at.
    pub published_at: runtime::DateTime<runtime::Utc>,
    /// Author.
    pub author: runtime::Link<runtime::Entry<TeamMember>>,
    /// Tags.
    pub tags: runtime::Links<runtime::Entry<Tag>>,
    …
}
```

Field names are in Rust's style, so `publishedAt` is `published_at`. What every entry has is
read as if it were the post's own: `post.slug`, not `post.info.slug`.

Beside it are `team_member.rs`, `tag.rs`, and `coho.rs`, the client that reads them. Nothing
in `src/content` is written by hand, and it is committed with the site, so a build needs no
token.

## 5. Write your own code

`src/lib.rs` has a function, `coho()`, that makes the client from the values in `.env`. Try
it with a small command. Create the folder `src/bin`, and in it a file `posts.rs`. Cargo
makes each file in `src/bin` a program of its own. This one lists the blog posts, newest
first, with each one's author, from whichever ref the site is given:

```rust
//! Lists the blog posts, newest first: `cargo run --bin posts`.

use std::error::Error;

#[tokio::main]
async fn main() -> Result<(), Box<dyn Error>> {
    let coho = blog_site::coho()?;
    // Depth 1 brings each post's author, tags, and related posts in the same request.
    let posts = coho.blog_post.list().order("-publishedAt").depth(1).await?;

    println!("Blog posts on {}:\n", coho.content.config().coho_ref);
    for post in &posts {
        let date = post.published_at.format("%Y-%m-%d");
        let title = post.title.as_deref().unwrap_or_default();
        let summary = post.summary.as_deref().unwrap_or_default();
        let author = match post.author.found() {
            Some(author) => author.full_name.as_str(),
            None => "no author",
        };
        println!("  {date}  {title}, by {author}");
        println!("              {summary}\n");
    }
    Ok(())
}
```

`coho.blog_post` reads blog posts, and there is one such reader for each content type. The
types come from the generated code, so your editor completes `post.title`, and a misspelled
field such as `post.titel` does not compile.

`post.author` is a link, not a team member, because a reference is not always an entry.
`found()` is the team member when it is there. It is `None` when the post has no author, or
when Coho did not follow the link, and `post.author.unresolved()` then says why.

`title` is an `Option` because it is localized: a post may have no title in the locale the
site reads.

## 6. Say where dev is

The site needs a credential to read `dev`. Create a project token for it, rather than
reusing the generator's `COHO_TOKEN`. They could be the same token, but the generator's is
only needed where types are generated, while this one goes wherever the site runs, so each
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
SDK, so a deployment's settings serve a site in any language.

## 7. Run it against dev

```bash
cargo run --bin posts
```

The first run builds the site and everything it uses, which takes a minute or so.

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

Point the site at the branch. An environment variable wins over `.env`, so nothing else
changes:

```bash
COHO_REF=feature/spring-update cargo run --bin posts
```

The Elm Street post now shows `Rewritten on a branch.` Run the command from step 7 again:
`dev` still shows `The corrected summary.` If you are a developer working on your own branch
for a while, set `COHO_REF` to your branch in `.env` until you're done.

If a branch changes a content type, generate from it too:

```bash
coho-codegen pull --ref feature/spring-update && coho-codegen generate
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

## One model, several sites

Generating into the site is the short path, and right for one site. When several Rust
programs read the same project, generate into a library crate of their own instead, with
`outDir` set to its `src/content` and `pub mod content;` in its `lib.rs`, and have each
depend on that crate.

## If something goes wrong

- **`cp: .env.example: No such file or directory`:** the starter's hidden files were not
  copied. Copy `.env.example` and `.gitignore` from `coho-samples/rust/axum-blog-starter`
  into `blog-site`.
- **`coho-codegen: command not found`:** Cargo installs commands in `~/.cargo/bin`. Check that
  the folder is on your `PATH`, or open a new terminal if you have just installed Rust.
- **`rustc 1.… is not supported`, or `edition2024 is required`:** your Rust is older than
  1.85. Run `rustup update stable`.
- **`init` says `Coho refused the token`:** with `401`, the token is mistyped, revoked or
  expired: create another. With `404`, check `--url`: it is Coho's own address. Nothing is
  written when the token is refused, so run it again as it was.
- **`init` says `A project token starts coho_pt_`:** what was pasted is not a project
  token. Copy the line under `Project token` (step 1).
- **`pull` says `COHO_TOKEN is not set`:** `init` was run without a token. Set `COHO_TOKEN`
  in `.env` to the token from step 1.
- **`pull` fails with `401` or `403`:** check `COHO_TOKEN` in `.env`. It must be a project
  token for this project.
- **`no bin target named `posts``:** the file from step 5 is not at `src/bin/posts.rs`.
- **`unresolved import`, or `could not find `content``, naming your own crate:** the site's
  package is called `blog-site` in `Cargo.toml`, and Rust code writes that `blog_site`. If you
  renamed one, rename the other.
- **`Coho: COHO_DELIVERY_URL is needed to read released content`:** no preview token
  reached the site, so it took the run for a release. Check `COHO_PREVIEW_TOKEN` in `.env`
  (step 6).
- **`Coho: COHO_ACCOUNT is needed to read a preview, since COHO_PREVIEW_TOKEN is set`, or
  another value:** set it in `.env` (step 6).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT` in `.env`.
- **`REF_NOT_FOUND` on the branch:** check the branch name in `COHO_REF` against
  `coho branch list`.
- **A change to `.env` has no effect:** the same name is set in your shell, which wins.
  `env | grep COHO` lists what is.

Next: [Build the Axum blog](03_APPLICATION.md).
