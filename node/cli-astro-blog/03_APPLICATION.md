# 3. Build the Astro blog

This page runs the blog, and walks through how it reads Coho. Astro builds a **static site**:
it reads the posts once, while it builds, and writes each page as a plain HTML file. A
visitor's request never reaches Coho, and the pages carry no JavaScript.

While you work, Astro's dev server does the same for one page at a time, on every request,
so an edit in Coho shows when you refresh.

You need the site from [Generate the TypeScript types](02_TYPESCRIPT_TYPES.md), with its
types generated from your project and its `.env` filled in.

The site came from [astro-blog-starter](../astro-blog-starter/README.md), whose layout,
styles, pages, and reads are already written. This page shows you where each is, so that
pages 4 to 6 can add to them.

## 1. Look at what is there

```
blog-site/
├── astro.config.mjs           Astro's settings
├── coho.config.json           where the content model is read from, and where its types go
├── coho-ir.json               the content model, as last pulled
├── .env                       which content the site reads, and with which token
└── src/
    ├── coho/                  the generated types: BlogPost, TeamMember, Tag, and their client
    ├── lib/
    │   ├── coho.ts            the site's Coho client, and the read of every post
    │   └── site.ts            the site's name, its locale, and how dates look
    ├── pages/
    │   ├── index.astro        the home page: the latest posts
    │   ├── posts/[slug].astro a post, with its author, its tags, and its related posts
    │   └── 404.astro          what an unknown address shows
    ├── layouts/Layout.astro   around every page: the header, the footer, and the title
    ├── components/
    │   ├── PostCard.astro     one post in a list
    │   └── Markdown.astro     a markdown field, such as a post's body
    └── styles/global.css      the styles
```

An `.astro` file has two parts. Between the `---` lines is TypeScript, which runs while the
page is built and never in the browser. Below them is the HTML it produces.

## 2. Run it

```bash
cd ~/workarea/blog-site
```

```bash
npm run dev
```

Open http://localhost:4321. You see the site's name and **Latest posts**, with both posts,
each with its date, its author, and its summary. The roundabout post is marked **Featured**.

The site reads the same `.env` as the script on page 2, so there is nothing more to set.

## 3. How the client gets there

`src/lib/coho.ts` creates one client, from the `COHO_*` values, for every page to import:

```ts
export const coho = createCoho(configFromEnv({
    COHO_URL: getSecret('COHO_URL'),
    COHO_ACCOUNT: getSecret('COHO_ACCOUNT'),
    …
}));
```

`getSecret` is Astro's. It reads a value from `.env`, or from a variable set where the site
is built, and refuses to compile into code that runs in the browser. That is what keeps the
token on your side.

## 4. List every post

Beside the client is `allPosts`, which both pages use:

```ts
export async function allPosts(): Promise<BlogPost[]>
{
    const posts: BlogPost[] = [];
    for (let offset = 0; ; offset += pageSize)
    {
        const page = await coho.blogPost.list({ order: '-publishedAt', depth: 1, limit: pageSize, offset });
        posts.push(...page.items);
        if (!page.hasMore) return posts;
    }
}
```

Coho returns a list a page at a time: 25 entries unless you ask for more, and at most 100.
`hasMore` says there is another page. A static site needs the whole list, because **a post
this misses gets no page at all**. With two posts it makes one
request, and with 101 it makes two.

`src/pages/index.astro` shows each post with the same markup. That is a **repeater**: a
`.map()` over the list.

```astro
{posts.map((post) => (
    <li><PostCard post={post} /></li>
))}
```

`src/components/PostCard.astro` is one post in the list. It names the author when the read
brought one:

```ts
const author = post.author && isResolved(post.author) ? post.author : undefined;
```

## 5. Give each post a page

Open a post. It shows its title, its author, and its body, with a box about the author.
`src/pages/posts/[slug].astro` makes every one of those pages. The brackets in its name mean
the address varies, so Astro asks the file which addresses to build:

```ts
export async function getStaticPaths()
{
    const posts = await allPosts();
    return posts.map((post) => ({ params: { slug: post._slug } }));
}
```

Then, for each one, the page reads its post:

```ts
const post = await coho.blogPost.bySlug(Astro.params.slug, { depth: 1 });
if (post === null) return Astro.rewrite('/404');
```

`getStaticPaths` already had the post in its hands, and Astro lets you pass it along as a
prop. That would save a request for each page, but the dev server calls `getStaticPaths`
once and keeps the answer, so the page would go on showing the post as it was when you first
opened it. Reading it here keeps `npm run dev` live.

The page has two more repeaters, one over each list the post links to:

```ts
const tags = post.tags?.filter(isResolved) ?? [];
const related = post.related?.filter(isResolved) ?? [];
```

```astro
{tags.map((tag) => <li>{tag.name}</li>)}
```

```astro
{related.map((other) => (
    <li><a href={`/posts/${other._slug}/`}>{other.title}</a></li>
))}
```

`filter(isResolved)` is there because a link does not always have an entry at its end: one of
the tags may have been deleted. It leaves those out, and gives you the tags themselves. The
Elm Street post shows the Drainage and Project notes tags, and links to the roundabout post.
The roundabout post has no related posts, so it has no **Related posts** section.

The post's body is markdown. `src/components/Markdown.astro` turns it into HTML, and shows
any HTML an author typed into it as text rather than running it.

## 6. See a change straight away

Leave the dev server running, and change a title. From `cli-astro-blog`:

```bash
coho entry put @elm-street-drainage --set 'title={"en-US":"What we found under Elm Street"}'
```

Refresh the post. The new title is there, because `dev` follows the trunk and the page reads
it again. Put it back:

```bash
coho entry put @elm-street-drainage --set 'title={"en-US":"What the drainage survey found under Elm Street"}'
```

One thing does need a restart. A post you **create** while the dev server is running appears
in the list at once, but its own page says **Not found**, because Astro is still using the
addresses it asked for earlier. Stop the server with Ctrl+C, and run `npm run dev` again.

## 7. Let the types catch a mistake

The types come from the content model, so TypeScript knows every field. In
`src/components/PostCard.astro`, change `{post.summary}` to `{post.sumary}`, and check the
site:

```bash
npm run check
```

```
src/components/PostCard.astro:23:31 - error ts(2551): Property 'sumary' does not exist on type 'BlogPost'. Did you mean 'summary'?

23     {post.summary && <p>{post.sumary}</p>}
                                 ~~~~~~
```

Change it back. The same goes for a field removed from a content type: once the types are
regenerated without it, every use of it fails the check, rather than leaving a gap in a page
in production.

`npm run check` also makes sure that `src/coho` matches the model it was made from, and
`npm run build` runs it first. `astro build` on its own does not check types.

## 8. When the content model changes

```bash
npm run types
```

It pulls the content types and rewrites `src/coho`. The dev server notices, so there is
nothing to restart.

## Where to go from here

- **Make it yours.** The site's name is in `src/lib/site.ts`, and the styles are in
  `src/styles/global.css`. A post's `layout` field sets its width: `wide` and `landing` are
  wider.
- **Read more content.** An author page, for example, would be
  `src/pages/authors/[slug].astro`, and read `coho.teamMember.bySlug(…)`.
- **Add some JavaScript, where a page needs it.** Astro can put a React, Vue, or Svelte
  component on a page. Read Coho in the `.astro` file, and pass the component what it needs
  as props: entries are plain data. Never import `src/lib/coho.ts` into code that runs in the
  browser.
- **Publish it.** [Page 7](07_RELEASE.md) builds the site from released content.

## If something goes wrong

- **`COHO_DELIVERY_URL, COHO_PROJECT, COHO_REF are needed to read released content`:** no
  preview token reached the site, so it took the run for a release. Check
  `COHO_PREVIEW_TOKEN` in `.env`, and that `.env` is in `blog-site`.
- **`COHO_ACCOUNT, COHO_PROJECT are needed to read a preview, since COHO_PREVIEW_TOKEN is
  set`:** set them in `.env` (page 2, step 3).
- **`UNAUTHENTICATED` or `PROJECT_NOT_FOUND`:** the token is wrong, expired, or revoked, or
  for another project. Also check `COHO_ACCOUNT` and `COHO_PROJECT`.
- **A new post's page says `Not found`:** restart `npm run dev` (step 6).
- **`Another astro dev server is already running`:** the site is running already, in another
  terminal. `npx astro dev stop` stops it, wherever it is.
- **The site is on port 4322, not 4321:** another program is using 4321, so Astro took the
  next free port. It prints the address it chose.
- **The page shows no posts, and no error:** check that `dev` has posts, with the script from
  page 2.
- **`src/coho: … differs from what the type model generates`:** `coho-ir.json` was pulled
  again and the types were not regenerated, or a generated file was edited. Run
  `npm run types`.

Next: [Images and downloads](04_IMAGES_AND_ASSETS.md).
