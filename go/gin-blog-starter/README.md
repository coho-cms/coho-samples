# Gin blog starter

A Gin blog, ready to read its posts from Coho. The layout, the styles, the pages, the reads
and the Go types they read into are done. What is left is yours: your project's name, and a
token.

It is built for the content model in [cli-gin-blog](../cli-gin-blog/README.md), with the
`blogPost`, `teamMember` and `tag` types.
[Generate the Go types](../cli-gin-blog/02_GO_TYPES.md) and
[Build the Gin blog](../cli-gin-blog/03_APPLICATION.md) walk through setting it up, step by
step.

```
gin-blog-starter/
├── go.mod               the site's modules: Gin, Coho's delivery SDK, and its code generator
├── coho.config.json     where the content model is read from, and where its Go goes
├── coho-ir.json         the content model, as coho-codegen pull last read it
├── main.go              reads the settings, creates the Coho client, and starts the site
├── blog.go              the addresses, and the two pages' reads
├── site.go              the site's name, its locale, how dates look, and markdown as HTML
├── internal/content/    the types generated from the model: BlogPost, TeamMember, Tag, Client
├── templates/
│   ├── layout.html      around every page: the header, the footer and the title
│   ├── index.html       the home page: the latest posts
│   ├── card.html        one post in a list
│   ├── post.html        a post, with its author, its tags and its related posts
│   └── error.html       what an unknown address shows, and a failed read
├── static/site.css      the styles
├── blog_test.go         the pages, tested against a Coho that is not there
├── fakecoho_test.go     the stand-in for Coho
├── testdata/            the small blog it answers from
└── .env.example         the values the site reads
```

## In short

You need [Go](https://go.dev/dl/) 1.26 or later.

1. Copy this folder to where your site will live, such as `~/workarea/blog-site`. Copy
   the folder itself: `.env.example` and `.gitignore` are hidden in Finder, and selecting the
   files inside it leaves them behind.
2. Copy `.env.example` to `.env`, which git ignores. Fill in `COHO_ACCOUNT`, `COHO_PROJECT`,
   and a project token as both `COHO_PREVIEW_TOKEN` and `COHO_TOKEN`.
3. Put the same account and project in `coho.config.json`, or let
   `go tool coho-codegen init --url https://api.coho-cms.com --ref dev` fill them in from
   the token. Then read your content model and generate its Go types:

   ```bash
   go generate
   ```

4. Run it, and open http://localhost:8080:

   ```bash
   go run .
   ```

5. `go test ./...` runs the pages against a small blog in `testdata/content.json`, with no
   network and no token.

## Reading content

`main.go` creates one Coho client from the `COHO_*` values in `.env`, and every page shares
it:

```go
post, err := b.coho.BlogPost.BySlug(c.Request.Context(), c.Param("slug"), coho.Depth(1))
if errors.Is(err, coho.ErrNotFound) {
	notFound(c)
	return
}
```

`post` is a `*content.BlogPost`: `post.Title` is a `string`, `post.PublishedAt` a
`time.Time`, and `post.Author.Target` a `*content.TeamMember`, so an editor completes them
and the compiler checks them. Nothing in `internal/content` is written by hand. When the
content model changes, `go generate` reads it again and rewrites the types, and
`go tool coho-codegen check` fails a build whose types are behind the model.

The client keeps each answer in memory for as long as Coho says it may. A preview, which is
what a project token reads, is never kept, so a saved change shows on the next request.

## Released content

A preview reads `dev` or a branch live. To serve a release instead, clear
`COHO_PREVIEW_TOKEN`, set `COHO_REF` to a tag or an environment such as `prod`, and set
`COHO_DELIVERY_URL`, with `COHO_DELIVERY_KEY` unless the environment is public. No code
changes: which content the site reads is the deployment's choice.

On a host, set `GIN_MODE=release`, and keep the `templates` and `static` folders beside the
program. The site serves on `PORT` when the host sets it.
