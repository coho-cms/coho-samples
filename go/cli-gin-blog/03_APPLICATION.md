# 3. Build the Gin blog

This page runs the blog, and walks through how it reads Coho. A handler reads the posts
through the generated types, and templates list them and show each post with its author and
tags. The compiler catches a misspelled field, before the site ever calls Coho.

You need the app from [Generate the Go types](02_GO_TYPES.md), with its types generated
from your project and its `.env` filled in.

The app came from [gin-blog-starter](../gin-blog-starter/README.md), whose layout,
styles, pages and reads are already written. This page shows you where each is, so that
pages 4 to 6 can add to them.

```
~/workarea/
└── blog-site/   the app, from page 2
```

## 1. Look at what is there

```
blog-site/
├── coho.config.json     where the content model is read from, and where its Go goes
├── main.go              reads the settings, creates the Coho client, and starts the site
├── blog.go              the addresses, and the two pages' reads
├── site.go              the site's name, its locale, how dates look, and markdown as HTML
├── internal/content/    the generated types: BlogPost, TeamMember, Tag, and their client
├── templates/
│   ├── layout.html      around every page: the header, the footer and the title
│   ├── index.html       the home page: the latest posts
│   ├── card.html        one post in a list
│   ├── post.html        a post, with its author, its tags and its related posts
│   └── error.html       what an unknown address shows, and a failed read
├── static/site.css      the styles
├── cmd/posts/main.go    the posts command, from page 2
├── blog_test.go         the pages, tested against a Coho that is not there
├── fakecoho_test.go     the stand-in for Coho
└── testdata/            the small blog it answers from
```

The site keeps nothing of its own, so there is no database and no front-end build: its
content is Coho's, and its styles are one CSS file.

## 2. Run it

```bash
cd ~/workarea/blog-site
```

```bash
go run .
```

Open http://localhost:8080. You see the site's name and **Latest posts**, with both posts,
each with its date, its author and its summary. The roundabout post is marked **Featured**.

The site reads the same `.env` as the `posts` command on page 2, so there is nothing more
to set. Sharing one token between them is fine: they are the same app. The pages render on
the server, so the token never reaches a visitor's browser.

Gin prints a list of its routes and templates as it starts, because it is in debug mode.
That mode also reads the templates again on every request, so a change to one shows when you
refresh the page. A change to a `.go` file needs a restart: press Ctrl+C, then `go run .`
again.

## 3. How the client gets there

`main.go` creates one client when the site starts, from the `COHO_*` values in `.env`, and
gives it to the router:

```go
config, err := coho.ConfigFromEnv(os.Getenv)
if err != nil {
	log.Fatal(err)
}
```

```go
log.Fatal(newRouter(content.New(config)).Run(address))
```

`newRouter`, in `blog.go`, keeps it in a `blog` struct, and the pages are methods of that
struct. A client is safe to use from many requests at once, so one serves them all, and a
missing setting stops the site as it starts rather than on a visitor's first page:

```go
pages := &blog{coho: client}
router.GET("/", pages.index)
router.GET("/posts/:slug", pages.show)
```

## 4. List the posts

`index` in `blog.go` reads the posts, newest first:

```go
func (b *blog) index(c *gin.Context) {
	// Depth 1 follows each post's links one step, so a card can name its author.
	posts, err := b.coho.BlogPost.List(c.Request.Context(),
		coho.Order("-publishedAt"), coho.Limit(latest), coho.Depth(1))
	if err != nil {
		failed(c, err)
		return
	}
	c.HTML(http.StatusOK, "index.html", gin.H{"Posts": posts.Items})
}
```

Passing the request's context means that a visitor who gives up stops the read too.

`templates/index.html` shows each post with the same markup. That is a **repeater**: in a Go
template, a `range` over the list:

```html
{{range .Posts}}
    <li>{{template "card.html" .}}</li>
{{end}}
```

`templates/card.html` is one post in the list. It names the author through the link's
target:

```html
{{with .Author.Target}}· {{.FullName}}{{end}}
```

The post was read with `coho.Depth(1)`, so the target is the team member. Read with no
depth, it would be `nil`, and `with` would leave the author out rather than fail.

## 5. Show a post's tags and related posts

Open a post. It shows its title, its author and its body, with a box about the author.
`show` reads it by its slug, again with `coho.Depth(1)`, so its tags and related posts come
in the same request:

```go
post, err := b.coho.BlogPost.BySlug(c.Request.Context(), c.Param("slug"), coho.Depth(1))
if errors.Is(err, coho.ErrNotFound) {
	notFound(c)
	return
}
if err != nil {
	failed(c, err)
	return
}
```

A slug with no post is an error of its own, `coho.ErrNotFound`, so a page that does not
exist and a read that failed are never confused: one is a `404`, the other a `502`.

`templates/post.html` has two more repeaters, one over each list:

```html
{{range .Tags.Targets}}
    <li>{{.Name}}</li>
{{end}}
```

```html
{{range .}}
    <li><a href="/posts/{{.Slug}}">{{.Title}}</a></li>
{{end}}
```

The second is inside `{{with .Related.Targets}}`, which leaves the whole section out when
there are none. The Elm Street post shows the Drainage and Project notes tags, and links to
the roundabout post. The roundabout post has no related posts, so it has no **Related
posts** section.

`Targets` is there because a link does not always have an entry at its end. `.Tags` is a
list of links, and one of them may be to a deleted tag. `Targets` leaves those out, and gives
you the tags themselves.

The post's body is markdown. The template hands it to `markdown`, a function in `site.go`
that turns it into HTML, and leaves out any HTML an author typed into it:

```html
<div class="prose">{{markdown (.Prose .Body)}}</div>
```

## 6. Let the types catch a mistake

The types come from the content model, so the compiler knows every field. In `blog.go`, in
`show`, change `post.Summary` to `post.Sumary`. Your editor marks it straight away, and so
does the compiler:

```bash
go vet ./...
```

```
vet: ./blog.go:66:51: post.Sumary undefined (type *content.BlogPost has no field or method Sumary)
```

Change it back to `post.Summary`.

The compiler reads Go, not templates, so a mistake inside a template is caught by the tests
instead. In `templates/post.html`, change `{{.Name}}` to `{{.Nmae}}`, and run them:

```bash
go test ./...
```

```
Error #01: template: post.html:14:22: executing "post.html" at <.Nmae>: can't evaluate field Nmae in type *content.Tag
--- FAIL: TestAPostShowsItsAuthorItsTagsAndItsRelatedPosts (0.00s)
```

The tests in `blog_test.go` ask for each page and check what comes back, with a stand-in
for Coho, `fakecoho_test.go`, that answers from a small blog in `testdata/content.json`. They
need no network and no token, so they run anywhere. Change it back to `{{.Name}}`.

The same goes for a field removed from a content type: once the types are regenerated
without it, every use of it fails to compile or fails a test, rather than on a page in
production.

## 7. When the content model changes

`go generate` pulls the content types and rewrites `internal/content`. Restart the site to
use them.

In a build, check that the committed types still match the model they were made from:

```bash
go tool coho-codegen check
```

```
Generated code is up to date.
```

It fails when `coho-ir.json` was pulled again and the types were not regenerated.

## Where to go from here

- **Make it yours.** The site's name is in `site.go`, and the styles are in
  `static/site.css`. A post's `layout` field sets its width: `wide` and `landing` are wider.
- **Read more content** through the client in a handler. An author page, for example, would
  read `b.coho.TeamMember.BySlug(ctx, slug)`.
- **Publish it.** The client keeps each answer in memory for as long as Coho says it may, and
  a preview is never kept. A published site reads released content with a delivery key,
  rather than `dev` with a token, set as the host's environment variables rather than
  `.env`. The site needs its `templates` and `static` folders beside it, and `GIN_MODE=release`
  turns debug mode off. That is a later tutorial.

## If something goes wrong

- **`COHO_DELIVERY_URL is needed to read released content`, alone or with others:** no
  preview token reached the app, so it took the run for a release. Check
  `COHO_PREVIEW_TOKEN` in `.env`, and run the site from `blog-site`.
- **`COHO_ACCOUNT, COHO_PROJECT are needed to read a preview, since COHO_PREVIEW_TOKEN is
  set`:** set them in `.env` (page 2, step 6).
- **The page says `Something went wrong`:** the read failed. The terminal running the site
  says why, on the `Error #01` line under the request.
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND` there:** the token is wrong, expired or revoked,
  or for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT`.
- **A page stops partway down:** a template uses something that is not there. The terminal
  names the template and the line.
- **`html/template: pattern matches no files`:** the site was started from another folder. Its
  templates are read from where it runs, so start it in `blog-site`.
- **`bind: address already in use`:** something else is using port 8080, perhaps the site in
  another terminal. Stop that, or choose another port: `PORT=8090 go run .`
- **The page shows no posts, and no error:** check that `dev` has posts:
  `go run ./cmd/posts` lists them.

Next: [Images and downloads](04_IMAGES_AND_ASSETS.md).
