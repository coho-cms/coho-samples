# 3. Build the Axum blog

This page runs the blog, and walks through how it reads Coho. A handler reads the posts
through the generated types, and Askama templates list them and show each post with its
author and tags. The compiler catches a misspelled field or a missing check, in the
templates as well as in the Rust, before the site ever calls Coho.

You need the site from [Generate the Rust types](02_RUST_TYPES.md), with its types generated
from your project and its `.env` filled in.

The site came from [axum-blog-starter](../axum-blog-starter/README.md), whose layout, styles,
pages, and reads are already written. This page shows you where each is, so that pages 4 to
6 can add to them.

```
~/workarea/
└── blog-site/   the site, from page 2
```

## 1. Look at what is there

```
blog-site/
├── coho.config.json    where the content model is read from, and where its types go
├── src/
│   ├── content/        the generated types: BlogPost, TeamMember, Tag, Coho
│   ├── bin/posts.rs    the posts command, from page 2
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
└── tests/              the pages, tested against a Coho that is not there
```

The site keeps nothing of its own, so there is no database and no front-end build: its
content is Coho's, and its styles are one CSS file.

## 2. Run it

```bash
cd ~/workarea/blog-site
```

```bash
cargo run
```

Open http://localhost:3000. You see the site's name and **Latest posts**, with both posts,
each with its date, its author, and its summary. The roundabout post is marked **Featured**.

The site reads the same `.env` as the `posts` command on page 2, so there is nothing more
to set. Sharing one token between them is fine: they are the same site. The pages render on
the server, so the token never reaches a visitor's browser.

If something else on your machine uses port 3000, choose another with
`PORT=3001 cargo run`, or in `.env`.

Templates are compiled into the program, as Rust is. After any change, in either, stop the
site with **Ctrl+C** and run `cargo run` again.

## 3. How the client gets there

`src/main.rs` makes one client when the site starts, and gives it to the routes:

```rust
let app = pages::routes(coho()?);
```

`routes`, in `src/pages.rs`, sends each address to a function, and keeps the client as the
site's state:

```rust
Router::new()
    .route("/", get(index))
    .route("/posts/{slug}", get(show))
    .route("/site.css", get(styles))
    .fallback(|| async { PageError::NotFound })
    .with_state(coho)
```

A handler that takes `State(coho): State<Coho>` gets a clone of it. A clone is cheap, and
every clone shares one cache.

## 4. List the posts

In `src/pages.rs`, `index` reads the posts, newest first:

```rust
async fn index(State(coho): State<Coho>) -> Result<Html<String>, PageError> {
    // Depth 1 follows each post's links one step, so a card can name its author.
    let posts = coho
        .blog_post
        .list()
        .order("-publishedAt")
        .limit(LATEST)
        .depth(1)
        .await?;
    let page = IndexPage { posts: posts.items };
    Ok(Html(page.render()?))
}
```

`IndexPage`, above it, is the template's data. Its `template` attribute names the file, and
the template uses the struct's fields by name:

```rust
#[derive(Template)]
#[template(path = "index.html")]
struct IndexPage {
    posts: Vec<Entry<BlogPost>>,
}
```

`templates/index.html` shows each post with the same markup. That is a **repeater**: in
Askama, a `for` over the list:

```html
{% for post in posts %}
    <li>{% include "card.html" %}</li>
{% endfor %}
```

`templates/card.html` is one post in the list. It names the author when there is one:

```html
{% if let Some(author) = post.author.found() %}
    · {{ author.full_name }}
{% endif %}
```

The post was read with `depth(1)`, so `found()` is the team member. Read with no depth, it
would be `None`, and the card would leave the author out rather than fail.

## 5. Show a post's tags and related posts

Open a post. It shows its title, its author, and its body, with a box about the author.
`show` reads it by its slug, again with `depth(1)`, so its tags and related posts come in
the same request:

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
    let page = PostPage { post };
    Ok(Html(page.render()?))
}
```

`by_slug` answers `None` when no post has the slug, and `ok_or` turns that into the page for
an unknown address. A read that fails, such as one with a revoked token, is the `?` after
`await`. `PageError`, at the end of the file, logs what Coho said and shows the visitor a
short page.

`templates/post.html` has two more repeaters, one over each list:

```html
{% for tag in post.tags.found() %}
    <li>{{ tag.name }}</li>
{% endfor %}
```

```html
{% for other in post.related.found() %}
    <li><a href="/posts/{{ other.slug }}">{{ other.title.as_deref().unwrap_or_default() }}</a></li>
{% endfor %}
```

The Elm Street post shows the Drainage and Project notes tags, and links to the roundabout
post. The roundabout post has no related posts, so it has no **Related posts** section.

`found()` is there because a reference is not always an entry. `post.tags` is a list in
which each item is a link: a `Tag`, or a stub for a link Coho could not follow, such as a
link to a deleted tag. `found()` leaves the stubs out, and gives you the tags themselves.

The post's body is markdown. The template hands it to `markdown`, in `src/site.rs`, which
turns it into HTML, and shows any HTML an author typed into it as text rather than running
it. `|safe` tells Askama that the result is HTML already:

```html
{% if let Some(body) = &post.body %}
    <div class="prose">{{ site::markdown(&post.prose(body))|safe }}</div>
{% endif %}
```

`post.prose(body)` puts in the address of any image an author placed in the text. Use
`|safe` only on HTML the site made. Askama escapes everything else by itself.

## 6. Let the compiler catch a mistake

The types come from the content model, so the compiler knows every field. In
`src/bin/posts.rs`, change `post.title` to `post.titel`. Your editor marks it straight away,
and so does the compiler:

```bash
cargo check
```

```
error[E0609]: no field `titel` on type `&coho_delivery::content::Entry<BlogPost>`
  --> src/bin/posts.rs:14:26
   |
14 |         let title = post.titel.as_deref().unwrap_or_default();
   |                          ^^^^^ unknown field
   |
help: a field with a similar name exists
```

Change it back to `post.title`.

A template is checked the same way. In `templates/post.html`, change `tag.name` to
`tag.nmae`, and run `cargo check` again:

```
error[E0609]: no field `nmae` on type `&coho_delivery::Entry<tag::Tag>`
  --> src/pages.rs:57:10
   |
57 | #[derive(Template)]
   |          ^^^^^^^^ unknown field
```

The line it gives is the struct whose template has the mistake, `PostPage`, not the line of
the template. The field's name says where to look. Change it back to `tag.name`.

The same goes for a field removed from a content type: once the types are regenerated
without it, every read of it fails to compile, rather than failing in production.

The site has tests as well. They ask for each page and check what comes back:

```bash
cargo test
```

They are in `tests/blog.rs`, with a stand-in for Coho, `tests/fake_coho/mod.rs`, that answers
from a small blog in `tests/fake_coho/content.json`. They need no network and no token, so
they run anywhere.

## 7. When the content model changes

Pull the types, regenerate `src/content`, and run the site again:

```bash
coho-codegen pull && coho-codegen generate
```

```bash
cargo run
```

In a build, check that the committed types still match the content model they were made
from:

```bash
coho-codegen check
```

```
Generated code is up to date.
```

It fails when `coho-ir.json` was pulled again and the types were not regenerated.

## Where to go from here

- **Make it yours.** The site's name is in `src/site.rs`, and the styles are in
  `static/site.css`. A post's `layout` field sets its width: `wide` and `landing` are wider.
- **Read more content** through `coho` in a handler. An author page, for example, would read
  `coho.team_member.by_slug(slug)`.
- **Publish it.** `cargo build --release` makes one file, `target/release/blog-site`, with
  the templates and the styles inside it. The client keeps each answer in memory for as long
  as Coho says it may be kept, and a preview is never cached. A published site reads released
  content with a delivery key, rather than `dev` with a token, set as the host's environment
  variables rather than `.env`. That is a later tutorial.

## If something goes wrong

- **`Coho: COHO_DELIVERY_URL is needed to read released content`:** no preview token reached
  the site, so it took the run for a release. Check `COHO_PREVIEW_TOKEN` in `.env`.
- **`Coho: COHO_ACCOUNT, COHO_PROJECT are needed to read a preview, since
  COHO_PREVIEW_TOKEN is set`:** set them in `.env` (page 2, step 6).
- **The page says `Something went wrong`:** the terminal running the site says why, on a line
  starting `ERROR`. `UNAUTHENTICATED` or `PROJECT_NOT_FOUND` means the token is wrong,
  expired, or revoked, or for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT`.
- **The page shows no posts, and no error:** check that `dev` has posts:
  `cargo run --bin posts` lists them.
- **`Address already in use`:** another program is using port 3000, perhaps an earlier run of
  this one. Stop it, or choose another port with `PORT=3001 cargo run`.
- **A change to a template or the styles does not show:** they are compiled into the program.
  Stop the site with **Ctrl+C**, and run `cargo run` again.

Next: [Images and downloads](04_IMAGES_AND_ASSETS.md).
