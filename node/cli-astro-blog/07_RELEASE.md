# 7. Release the blog

So far the site has read `dev`: the newest saved content on the trunk, read live through
Coho with a project token. That is right while you work, since every change shows at once. A
published site needs the opposite: content that changes only when you decide to release it.

This page releases the blog. You tag the trunk, which fixes its content as a release, and
promote the tag to `prod`. You create a delivery key that can read `prod` and nothing else,
and build the site with it. Then you release a change and roll it back, and have Coho start a
build each time, so that publishing content and publishing the site are one step.

```
v0.0.x  the trunk ──── dev    live: the newest saved content, read through Coho
   │                          with a project token, by npm run dev
   └── v0.0.1  a tag ── prod  fixed: the content as it was when tagged, read from
                              Coho's delivery service with a delivery key, by
                              npm run build:prod
```

You need the site from [Build the Astro blog](03_APPLICATION.md), with the posts, images,
citations, and gallery of pages 4 to 6. The `coho` commands run from anywhere; they use the
project and ref that `coho status` shows, which should be `blog-sample` and `v0.0.x`.

## 1. Tag a release

A tag is a fixed point on a version branch. The trunk, `v0.0.x`, keeps changing as you
write to it, and `dev` with it. A tag never changes: it holds the content as it was when
you cut it. Cut the first one:

```bash
coho tag create v0.0.1 --branch v0.0.x --validate -m "First release: posts, authors, tags and a gallery"
```

```
tag     v0.0.1
branch  v0.0.x
at      214
```

`at` is the point on the trunk the tag holds, as a sequence number, not a time. Yours
differs.

`--validate` checks every entry at that point against its type first, and tags nothing if
one fails. Every write was checked when it was made, but a type changed later does not
check the entries it already has, so a release is the place to check them all. `-m` is the
release notes, which `coho tag list` shows beside each tag.

A tag's content never changes, since it is the record of what was released. Its release
notes can be revised, and a tag that no environment is running or would roll back to can
be deleted, but its name is never used again. The name is yours to choose: `v0.0.1`,
`2026.11.1` and `launch` are all fine.

## 2. Promote it to prod

Tagging releases nothing yet. What a site reads is an **environment**, a name that points
at a tag, and `prod` points at nothing until you promote one to it:

```bash
coho promote prod v0.0.1 -m "First release of the blog"
```

The first time a tag is promoted, Coho builds its snapshot, the copy of its content that
delivery serves. The CLI shows `snapshot not ready; waiting…` while it builds, then:

```
environment  prod
tier         prod
target       v0.0.1
previous     -
warning: SKIPPED_TIER: 'v0.0.1' has not been promoted to any 'qa' or 'stage' environment
```

The warning is expected. The project has four environments in order, `dev`, `qa`, `stage`
and `prod`, and a team would promote a tag to `qa` and `stage` to check it before `prod`.
Each needs a permission of its own, so whoever may tag a release need not be able to
publish it. Skipping them is allowed, so a hotfix can go straight out, and the
promotion is kept in `prod`'s history with its reason, the `-m`.

`coho env list` shows where each environment points: `dev` at the trunk, `prod` at
`v0.0.1`.

## 3. Create a delivery key for prod

The site has read `dev` with a project token, through Coho itself. A published site reads
from Coho's **delivery service** instead: built for visitors' traffic, serving only
released content, and reading it with a **delivery key**. A delivery key cannot read `dev`,
a branch or anything unreleased, so a leaked one gives away only what the site already
shows.

Create one that can read `prod` and nothing else, and that expires in a year:

```bash
coho key create --label "blog-site prod" --ref prod --expires-in-days 365
```

```
id  01a2…
label  blog-site prod
refs  prod
expires  2027-11-07T09:00:00Z
Delivery key
coho_dk_AbCdEf…
This delivery key is shown once and cannot be retrieved again.
```

The key is the line under `Delivery key`, starting `coho_dk_`. As with the project token on
page 1, Coho keeps only a hash of it, so copy it now. Only the project's owner can create
delivery keys, and you are the owner of the project you created.

Read the posts with it, as page 1 did with the token. Put the project ID and the key in
shell variables first; `coho status` shows the ID:

```bash
PROJECT=<project-id>
KEY=<the coho_dk_ key>
```

```bash
curl -s -H "Authorization: Bearer $KEY" \
    "https://delivery.coho-cms.com/v1/projects/$PROJECT/prod/entries?type=blogPost&depth=1&locale=en-US" \
    | jq -r '.roots[] as $id | .entries[$id].fields.title'
```

[`jq`](https://jqlang.org/) picks the titles out of the answer: macOS 15 and later have it,
and `brew install jq` or your distribution's packages install it elsewhere. Without it,
leave out the last line to see the whole answer.

There are three titles: the two posts, and the gallery, which is a kind of post. The answer
has the same shape as the preview's on page 1, with `roots` and `entries`, and `locale`
gives each localized field in that locale, as there. The address has no account in it, and
names `prod` where the preview named `dev`.

## 4. Create `.env.prod`

The site reads its settings from the environment, so the same code reads `dev` on your
machine and `prod` in a release. Page 2 put `dev`'s settings in `.env`. Put `prod`'s in a
file of their own:

```bash
cd ~/workarea/blog-site
```

```bash
cp .env.prod.example .env.prod
```

Open `.env.prod`, and fill in the project ID and the delivery key:

```
COHO_DELIVERY_URL=https://delivery.coho-cms.com
COHO_PROJECT=<project-id>
COHO_REF=prod
COHO_LOCALE=en-US
COHO_DELIVERY_KEY=<delivery-key>

COHO_PREVIEW_TOKEN=
```

`COHO_DELIVERY_URL` and `COHO_DELIVERY_KEY` take the place of `COHO_URL` and
`COHO_PREVIEW_TOKEN`. There is no `COHO_ACCOUNT`, since a delivery address names only the
project. The empty `COHO_PREVIEW_TOKEN=` matters: Astro reads `.env` in every build, and the
token there would make the site read `dev`. A value in `.env.prod` replaces the one in
`.env`, and an empty one counts as not set.

The site's code does not change. `configFromEnv`, in `src/lib/coho.ts`, reads released
content when it finds no preview token. The key is a secret, and the site's `.gitignore`
keeps `.env.prod` out of git.

## 5. Build the release

```bash
npm run build:prod
```

```
Generated code is up to date.
…
- 0 errors
…
 generating static routes
  ├─ /404.html (+6ms)
  ├─ /posts/civil-works-from-above/index.html (+7ms)
  ├─ /posts/elm-street-drainage/index.html (+4ms)
  ├─ /posts/roundabout-second-opinion/index.html (+6ms)
  ├─ /index.html (+2ms)
✓ Completed in 45ms.
[build] ✓ Completed in 157ms.
[build] 5 page(s) built in 208ms
[build] Complete!
```

That checked the types, as on page 3, and then ran `astro build --mode prod`. The mode is what
makes Astro read `.env.prod`, on top of `.env`. It read every post from `prod`, and wrote the
whole site into `dist`:

```
dist/
├── index.html
├── 404.html
└── posts/
    ├── civil-works-from-above/index.html
    ├── elm-street-drainage/index.html
    └── roundabout-second-opinion/index.html
```

That folder **is** the site. It holds no JavaScript, no delivery key, and no trace of Coho but
the addresses of the images, which come from Coho's CDN. Any host that serves files can serve
it, and it stays up whatever happens to the server that built it.

## 6. Look at it

```bash
npm run preview
```

It serves `dist` as a host would, at http://localhost:4321, or on the next port if
`npm run dev` is using that one. Open the address it prints. It is the same blog, read from
`prod`.

## 7. Release a change

Change the Elm Street post's summary on the trunk:

```bash
coho entry put @elm-street-drainage --set 'summary={"en-US":"Released in v0.0.2."}'
```

`npm run dev` shows it straight away. The built site does not, for two reasons: `prod` still
points at `v0.0.1`, which never changes, and the pages in `dist` are already written. So a
release of a static site is two steps. Release the content:

```bash
coho tag create v0.0.2 --branch v0.0.x --validate -m "Rewrite the Elm Street summary"
```

```bash
coho promote prod v0.0.2 --expected v0.0.1 -m "Elm Street summary"
```

`--expected v0.0.1` promotes only if `prod` still points at `v0.0.1`, so a release
someone else made in the meantime is never overwritten by accident.

Then build the site from it, and look again:

```bash
npm run build:prod
```

```bash
npm run preview
```

## 8. Roll back

`v0.0.2` turns out to be a mistake. Point `prod` back at what it pointed at before:

```bash
coho rollback prod -m "Back to v0.0.1"
```

```
prod: v0.0.2 → v0.0.1
Roll back? [y/N]: y
environment  prod
tier         prod
target       v0.0.1
previous     v0.0.2
```

`v0.0.2` is still a tag, and `coho promote prod v0.0.2` would release it again. Nothing is lost.
`coho env history prod` lists every move, with its reason and who made it.

The built site needs `npm run build:prod` once more, to be written from `v0.0.1`. Forgetting
that is easy, and it would leave the mistake on the site. The next step removes it.

## 9. Have Coho start the build

Once the site is on a host, the second step should run by itself. Coho can tell the host
whenever `prod` moves, with a **webhook**. It sends `environment.promoted` only once delivery
is serving the new release, so a build it starts always reads the new content. A rollback
sends it too.

First, put the site on a host. Push `blog-site` to a repository of your own, connect it, and
give the host:

- **the build command**, `npm run build`, and **the output folder**, `dist`
- **the variables** in `.env.prod`, as its own secret settings: `COHO_DELIVERY_URL`,
  `COHO_PROJECT`, `COHO_REF`, `COHO_LOCALE`, and `COHO_DELIVERY_KEY`. There is no `.env` on
  the host, so it needs no `COHO_PREVIEW_TOKEN`, and `npm run build` needs no mode
- **Node.js** 22.23.4 or later

Then connect the two, whichever way the host works.

### A host with build hooks

Netlify, Cloudflare Pages, and Vercel each give you a secret address that starts a build when
something posts to it. They call it a build hook or a deploy hook. Create one in the site's
settings on the host, and give its address to Coho:

```bash
coho webhook create --url "<the build hook's address>" --event environment.promoted \
    --ref prod --description "Rebuild the blog"
```

`--ref prod` leaves out promotions to `qa` and `stage`. The command prints a signing secret,
which a build hook has no use for: what protects the hook is that nobody else knows its
address.

### GitHub Actions

If a workflow builds and deploys the site, Coho can start it directly. Add the event to the
workflow, beside the push that starts it now:

```yaml
name: Publish the blog

on:
  push:
    branches: [main]
  repository_dispatch:
    types: [environment.promoted]

jobs:
  publish:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v5
      - uses: actions/setup-node@v5
        with:
          node-version: 24
          cache: npm
      - run: npm ci
      - run: npm run build
        env:
          COHO_DELIVERY_URL: https://delivery.coho-cms.com
          COHO_PROJECT: ${{ vars.COHO_PROJECT }}
          COHO_REF: prod
          COHO_LOCALE: en-US
          COHO_DELIVERY_KEY: ${{ secrets.COHO_DELIVERY_KEY }}
      # Your host's own step goes here, to publish the dist folder.
```

Set `COHO_PROJECT` as a variable and `COHO_DELIVERY_KEY` as a secret in the repository's
settings. Then create the webhook, with a GitHub token that can write to the repository's
contents. `--token -` asks for it to be piped in, which keeps it out of your shell's history:

```bash
gh auth token | coho webhook create --github <owner>/<repository> --token - \
    --event environment.promoted --ref prod --description "Rebuild the blog"
```

`gh auth token` is the token the GitHub CLI signed in with, which is quick to try but can do
more than this needs. For a site you keep, create a fine-grained token for the one
repository. GitHub runs a workflow like this only from the repository's default branch.

### Try it

```bash
coho webhook list
```

```bash
coho promote prod v0.0.2 -m "Elm Street summary, again"
```

A build starts on the host within a few seconds, and the new summary is on the site when it
finishes. `coho webhook deliveries <webhook-id>` shows what Coho sent, and what the host
answered.

## Where to go from here

- **Preview a branch on the host.** A second site on the host, with `COHO_REF=dev` and a
  preview token in place of the delivery key, shows unreleased content to people who do not
  have the code. It is static too, so it needs a webhook of its own, for `entries.changed`.
  Keep it behind the host's password, since it shows drafts.
- **Generate from the release.** `npx coho-codegen pull --ref v0.0.2 && npx coho-codegen
  generate` takes the types from the tag, so what you commit matches what `prod` serves.
- **Give every deployment its own key.** `coho key list` shows the keys, and
  `coho key revoke <id>` stops one within a few seconds, without touching the others.
- **Use the pipeline.** Promote each tag to `qa` and `stage` before `prod`, and give the
  people who check releases the `maintainer` or `release_manager` role.

## If something goes wrong

- **`tag create` fails with `TAG_CONTENT_INVALID`:** it lists the entries that fail, and
  what is wrong with each. Nothing was tagged: correct them on the trunk, and tag again.
- **`tag create` fails with `REF_NAME_TAKEN`:** a tag has that name, or had it: a deleted
  tag's name is never used again. Choose the next name: `coho tag list` shows the ones in use.
- **`promote` gives up with `SNAPSHOT_NOT_READY`:** the snapshot took longer to build than
  the CLI waits. Run the same command again: the build carries on in the meantime.
- **`promote` fails with `ENVIRONMENT_MOVED`:** `prod` no longer points where `--expected`
  says. `coho env show prod` shows where it does.
- **`key create` or `webhook create` fails with `FORBIDDEN`:** only the project's owner can
  create delivery keys and webhooks. Ask the owner, or have them grant you the `owner` role.
- **`set COHO_PREVIEW_TOKEN to preview unreleased content, or COHO_DELIVERY_KEY to read
  released content, not both`:** `.env.prod` is missing the `COHO_PREVIEW_TOKEN=` line, or
  your shell has `COHO_PREVIEW_TOKEN` set. Check with `echo $COHO_PREVIEW_TOKEN`.
- **`COHO_DELIVERY_URL, COHO_PROJECT are needed to read released content`:** fill them in in
  `.env.prod`, or in the host's settings.
- **`KEY_REQUIRED`:** `COHO_DELIVERY_KEY` is empty.
- **`PROJECT_NOT_FOUND`:** the key is wrong, expired, or revoked, for another project, or not
  for this ref, such as a key for `prod` reading `v0.0.1` directly. Delivery answers them all
  the same way on purpose, so a guessed key learns nothing. Check `COHO_DELIVERY_KEY` and
  `COHO_PROJECT`, and `coho key list`.
- **`REF_NOT_FOUND`:** nothing is promoted to `prod` (`coho env show prod`), or `COHO_REF` is
  misspelled.
- **The built site shows `dev`'s content:** it was built with `npm run build`, which reads
  `.env`. On your own machine, build with `npm run build:prod`.
- **The site still shows the old content after a promotion:** it has not been built since. Run
  `npm run build:prod`, or look at `coho webhook deliveries <webhook-id>` and at the host's
  list of builds.
- **`webhook create` fails with `WEBHOOK_URL_REFUSED`:** the address is not public. Coho cannot
  reach your own machine, so a webhook needs a host.
- **GitHub accepted the event, and no workflow ran:** the workflow is not on the repository's
  default branch, or its `types` does not name `environment.promoted`.
