# 2. Generate the Go types

Now we'll give a Gin app convenient access to the content: a Go struct for each content
type, generated from the types themselves, and a client that reads entries into them. In
Go they go straight into the app, as a package of its own under `internal/content`. There is
no separate module to build or publish.

This step in the tutorial copies a Gin app, generates its types from `dev`, and writes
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

The app starts from [gin-blog-starter](../gin-blog-starter/README.md): Gin, with Coho's
delivery SDK, and a blog's pages already written. Page 3 is about those pages. This page
uses only the app around them.

Copy it to a folder of its own, outside this repository, such as `~/workarea`. From the
folder you cloned the samples into:

```bash
cp -R coho-samples/go/gin-blog-starter ~/workarea/blog-site
cd ~/workarea/blog-site
```

Copy the folder itself, not the files selected inside it. Two of them, `.env.example` and
`.gitignore`, are hidden in Finder, and a copy made that way leaves them behind.

Give it its settings file, and download its modules:

```bash
cp .env.example .env
```

```bash
go mod download
```

`.env` holds the app's settings and its tokens, and the app's `.gitignore` keeps it out of
git. Among the modules is `github.com/coho-cms/coho-delivery-sdk-go`, which is three things
in one: the client that reads content, functions for templates that show images and
downloads, and the code generator. `go.mod` lists the generator as a tool of the app's, so
`go tool coho-codegen` runs it, at the version the app uses, with nothing to install.

## 3. Point it at your project

```bash
go tool coho-codegen init --url https://api.coho-cms.com --ref dev
```

The first run takes a moment, while Go builds the tool. Then it asks for the project token
from step 1. Paste it; it is not shown as you do. Coho says which account and project the
token is for, and the app is set up for them:

```
Updated coho.config.json.
It reads blog-sample, in <your account>, with the token in .env.

Next:
  go tool coho-codegen pull
  go tool coho-codegen generate
```

`coho.config.json` says where the content model comes from and where its Go goes. It holds
no secret, so it is committed with the app:

```json
{
  "url": "https://api.coho-cms.com",
  "account": "<account-id>",
  "project": "<project-id>",
  "ref": "dev",
  "typeModel": "coho-ir.json",
  "outDir": "internal/content"
}
```

The token went into `.env`, as `COHO_TOKEN`.

## 4. Generate the types

Fetch the content types from `dev`, and generate the app's Go types from them:

```bash
go tool coho-codegen pull
```

```bash
go tool coho-codegen generate
```

`pull` writes the content types to `coho-ir.json`, and `generate` writes a Go file for each
into `internal/content`. The starter came with both, made from this tutorial's content model,
so that it runs before it has a project. Now they are made from yours.

`generate` warns that the types came from a branch, whose types can change. That is
expected while you develop: the Go types follow `dev`, so they change when `dev` does. It is
a reminder for later. When you deploy the site, generate from a tag, so a deployed version
always means the same types.

Open `internal/content/blogpost.go`. Every field of the content type is a field of the
struct:

```go
type BlogPost struct {
	coho.Entry

	// Empty where the locale has no translation.
	Title string `json:"title,omitzero"`
	…
	PublishedAt time.Time              `json:"publishedAt"`
	Author      coho.Link[*TeamMember] `json:"author,omitzero"`
	Tags        coho.Links[*Tag]       `json:"tags,omitzero"`
	…
}
```

`coho.Entry` is what every entry has: its `ID`, its `Slug`, and its `Type`. Beside the file
are `teammember.go`, `tag.go`, and `coho.go`, the client that reads them. Nothing in
`internal/content` is written by hand, and it is committed with the app, so a deployment
needs no token to build. From here on, one command does both steps:

```bash
go generate
```

It runs the two `//go:generate` lines in `main.go`.

## 5. Write your own code

Try the client with a small command of the app's own. Create the file `cmd/posts/main.go`,
in two new folders, `cmd` and `posts`. It lists the blog posts, newest first, with each
one's author, from whichever ref the app is given:

```go
// Command posts lists the blog posts, newest first.
package main

import (
	"context"
	"fmt"
	"log"
	"os"

	coho "github.com/coho-cms/coho-delivery-sdk-go"
	"github.com/joho/godotenv"

	"blog-site/internal/content"
)

func main() {
	_ = godotenv.Load()
	config, err := coho.ConfigFromEnv(os.Getenv)
	if err != nil {
		log.Fatal(err)
	}
	client := content.New(config)

	// Depth 1 brings each post's author, tags, and related posts in the same request.
	posts, err := client.BlogPost.List(context.Background(), coho.Order("-publishedAt"), coho.Depth(1))
	if err != nil {
		log.Fatal(err)
	}

	fmt.Printf("Blog posts on %s:\n\n", config.Ref)
	for _, post := range posts.Items {
		author := "no author"
		if post.Author.Target != nil {
			author = post.Author.Target.FullName
		}
		fmt.Printf("  %s  %s, by %s\n", post.PublishedAt.Format("2006-01-02"), post.Title, author)
		fmt.Printf("              %s\n\n", post.Summary)
	}
}
```

`godotenv.Load` reads `.env` into the environment, and `coho.ConfigFromEnv` reads the
`COHO_*` values from there. `client.BlogPost` reads blog posts, and there is one such reader
for each content type. The types are generated, so your editor completes `post.Title`, and a
misspelled field such as `post.Titel` does not compile.

`post.Author` is a link, and `post.Author.Target` is the team member at the end of it. The
target is `nil` when the post has no author, or when Coho did not follow the link, in which
case `post.Author.Reason` says why.

## 6. Say where dev is

The app needs a credential to read `dev`. Create a project token for it, rather than
reusing the generator's `COHO_TOKEN`. They could be the same token, but the generator's is
only needed where types are generated, while this one goes wherever the app runs, so each
can be revoked without breaking the other:

```bash
coho token create --role viewer --label "blog-site preview"
```

Copy the token from under `Project token`, as before.

Open `.env`. Fill in the three values that are empty, with the `account` and `project` that
`init` wrote into `coho.config.json`, and with the token. `coho status` shows the same two
IDs, beside `account` and `project`, while the CLI is on this project.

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

From `blog-site`, where `.env` is:

```bash
go run ./cmd/posts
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
COHO_REF=feature/spring-update go run ./cmd/posts
```

The Elm Street post now shows `Rewritten on a branch.` Run the command from step 7 again:
`dev` still shows `The corrected summary.` If you are a developer working on your own branch
for a while, set `COHO_REF` to your branch in `.env` until you're done.

If a branch changes a content type, generate the Go types from it too:

```bash
go tool coho-codegen pull --ref feature/spring-update && go tool coho-codegen generate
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

Generating into the app is the short path, and right for one site. When several Go apps
read the same project, generate the types into a module of their own instead, outside any
`internal` folder, and have each app require it. `outDir` in `coho.config.json` says where
the files go, and `package` what the package is called when it is not the folder's name.

## If something goes wrong

- **`cp: .env.example: No such file or directory`:** the starter's hidden files were not
  copied. Copy `.env.example` and `.gitignore` from `coho-samples/go/gin-blog-starter`
  into `blog-site`.
- **`go: no such tool "coho-codegen"`:** the command was run outside `blog-site`. The tool
  belongs to the app's `go.mod`, so it runs only there.
- **`go.mod requires go >= 1.26`:** your Go is older, and is set not to download a newer one.
  Install the current version from [go.dev/dl](https://go.dev/dl/).
- **`init` says `Coho refused the token`:** with `401`, the token is mistyped, revoked or
  expired: create another. With `404`, check `--url`: it is Coho's own address. Nothing is
  written when the token is refused, so run it again as it was.
- **`init` says `a project token starts coho_pt_`:** what was pasted is not a project
  token. Copy the line under `Project token` (step 1).
- **`pull` says `COHO_TOKEN is not set`:** `init` was run without a token. Set `COHO_TOKEN`
  in `.env` to the token from step 1.
- **`pull` fails with `401` or `403`:** check `COHO_TOKEN` in `.env`. It must be a project
  token for this project.
- **`package blog-site/cmd/posts is not in std`, or `directory not found`:** the file from
  step 5 is not at `cmd/posts/main.go` in `blog-site`, or the command was run from another
  folder.
- **`COHO_DELIVERY_URL is needed to read released content`, alone or with others:** no
  preview token reached the app, so it took the run for a release. Check
  `COHO_PREVIEW_TOKEN` in `.env` (step 6), and run the command from `blog-site`, where
  `.env` is.
- **`COHO_ACCOUNT is needed to read a preview, since COHO_PREVIEW_TOKEN is set`, or
  another value:** set it in `.env` (step 6).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT` in `.env`.
- **`REF_NOT_FOUND` on the branch:** check the branch name in `COHO_REF` against
  `coho branch list`.
- **A change to `.env` has no effect:** a variable of the same name is set in your terminal,
  and wins. `env | grep COHO_` shows them, and `unset` removes one.

Next: [Build the Gin blog](03_APPLICATION.md).
