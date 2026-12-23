# Axum blog starter

A blog in Rust, ready to read its posts from Coho: an [Axum](https://github.com/tokio-rs/axum)
site with [Askama](https://askama.rs) templates. The layout, the styles, the pages, the
reads, and the types they read into are done. What is left is yours: your project's name,
and a token.

It is built for the content model in [cli-axum-blog](../cli-axum-blog/README.md), with the
`blogPost`, `teamMember`, and `tag` types.
[Generate the Rust types](../cli-axum-blog/02_RUST_TYPES.md) and
[Build the Axum blog](../cli-axum-blog/03_APPLICATION.md) walk through setting it up, step
by step.

```
axum-blog-starter/
├── Cargo.toml          the site's packages: Axum, Askama, and Coho's delivery SDK
├── coho.config.json    where the content model is read from, and where its types go
├── coho-ir.json        the content model, as coho-codegen pull last read it
├── src/
│   ├── content/        the types generated from it: BlogPost, TeamMember, Tag, Coho
│   ├── lib.rs          the site's modules, and the Coho client, from the values in .env
│   ├── main.rs         starts the site
│   ├── pages.rs        the latest posts, and a post: the two reads
│   └── site.rs         the site's name, its locale, how dates look, and markdown as HTML
├── templates/
│   ├── layout.html     around every page: the header, the footer, and the title
│   ├── index.html      the home page: the latest posts
│   ├── card.html       one post in a list
│   ├── post.html       a post, with its author, its tags, and its related posts
│   └── error.html      what an unknown address shows, and a failed read
├── static/site.css     the styles
├── tests/              the pages, tested against a Coho that is not there
└── .env.example        the values the site reads
```

## In short

You need [Rust](https://rustup.rs) 1.85 or later.

1. Copy this folder to where your site will live, such as `~/workarea/blog-site`. Copy
   the folder itself: `.env.example` and `.gitignore` are hidden in Finder, and selecting the
   files inside it leaves them behind.
2. Install Coho's code generator:

   ```bash
   cargo install coho-codegen --locked --git https://github.com/coho-cms/coho-delivery-sdk-rust --branch v2026.3.1
   ```

3. Copy `.env.example` to `.env`, which git ignores. Fill in `COHO_ACCOUNT`, `COHO_PROJECT`,
   and a project token as both `COHO_PREVIEW_TOKEN` and `COHO_TOKEN`.
4. Put the same account and project in `coho.config.json`, or let
   `coho-codegen init --url https://api.coho-cms.com --ref dev` fill them in from the token.
   Then read your content model, and generate its types:

   ```bash
   coho-codegen pull && coho-codegen generate
   ```

5. Run it, and open http://localhost:3000:

   ```bash
   cargo run
   ```

6. `cargo test` runs the pages against a small blog in `tests/fake_coho/content.json`, with
   no network and no token.

## Reading content

`src/lib.rs` builds one Coho client from the `COHO_*` values in `.env`, `src/main.rs` gives
it to Axum as the site's state, and each handler gets a clone of it:

```rust
async fn show(
    State(coho): State<Coho>,
    Path(slug): Path<String>,
) -> Result<Html<String>, PageError> {
    let post = coho
        .blog_post
        .by_slug(slug)
        .depth(1)
        .await?
        .ok_or(PageError::NotFound)?;
    …
}
```

`post` is a `BlogPost`: `post.title` is an `Option<String>`, `post.published_at` a
`DateTime<Utc>`, and `post.author` a link to a `TeamMember`. The compiler checks every use of
them, in the templates as much as in the Rust, because Askama compiles the templates into
the program. Nothing in `src/content` is written by hand. When the content model changes,
`coho-codegen pull` and `coho-codegen generate` rewrite the types, and `coho-codegen check`
fails a build whose types are behind the model.

The clones share one cache, which keeps each answer in memory for as long as Coho says it may
be kept. A preview, which is what a project token reads, is never cached, so a saved change
shows on the next request.

## Released content

A preview reads `dev` or a branch live. To serve a release instead, clear
`COHO_PREVIEW_TOKEN`, set `COHO_REF` to a tag or an environment such as `prod`, and set
`COHO_DELIVERY_URL`, with `COHO_DELIVERY_KEY` unless the environment is public. No code
changes: which content the site reads is the deployment's choice.

`cargo build --release` makes one file, `target/release/blog-site`, with the templates and
the styles inside it. It needs only its environment variables to run.
