# Astro blog starter

An Astro blog that reads its posts from Coho. The layout, the styles, the pages, and the
reads are done: give it a project, and it runs. `npm run dev` shows unreleased content as you
edit it, and `npm run build:prod` writes the released content as a static site, with no
JavaScript in it.

It is built for the content model in [cli-astro-blog](../cli-astro-blog/README.md), with the
`blogPost`, `teamMember`, and `tag` types. That tutorial walks through setting it up, step by
step, from [Generate the TypeScript types](../cli-astro-blog/02_TYPESCRIPT_TYPES.md) onwards.

```
astro-blog-starter/
├── coho.config.json           where the content model is read from, and where its types go
├── coho-ir.json               the content model, as last pulled
├── .env.example               the settings for dev: copy it to .env
├── .env.prod.example          the settings for a release: copy it to .env.prod
└── src/
    ├── coho/                  the generated types, and the client that reads them
    ├── lib/coho.ts            the site's Coho client, and the read of every post
    ├── lib/site.ts            the site's name, its locale, and how dates look
    ├── pages/                 the home page, a post, and what an unknown address shows
    ├── layouts/Layout.astro   around every page: the header, the footer, and the title
    ├── components/            one post in a list, and a markdown field
    └── styles/global.css      the styles
```

## In short

You need Node.js 22.23.4 or later.

1. Copy this folder to one of your own, and run `npm install`.
2. Put your account's and project's IDs, from `coho status`, in `coho.config.json`.
3. Copy `.env.example` to `.env`. Fill in the same two IDs, and a project token from
   `coho token create --role viewer`, as both `COHO_PREVIEW_TOKEN` and `COHO_TOKEN`.
4. `npm run types`, to generate the types from your project.
5. `npm run dev`, and open http://localhost:4321.

| Command | |
|---|---|
| `npm run dev` | The site, live, from the ref in `.env` |
| `npm run types` | Pulls the content model, and regenerates `src/coho` |
| `npm run check` | Checks the types, and that `src/coho` is up to date |
| `npm run build` | Checks, then builds the site into `dist`, from the variables that are set. What a host runs |
| `npm run build:prod` | The same, with the settings in `.env.prod` |
| `npm run preview` | Serves `dist`, as a host would |

## Good to know

- **A post missing from `allPosts` has no page.** Coho returns a list at most 100 entries at a
  time, so it reads every page of the list. Copy it for any other type you give pages to.
- **A new post needs a restart in development.** The dev server asks which addresses exist
  once. Edits to a post show on refresh.
- **A release needs a build.** The pages are written once, so build again after a promotion,
  or have a Coho webhook start the build:
  [Release the blog](../cli-astro-blog/07_RELEASE.md#9-have-coho-start-the-build).
- **Keep the credentials out of the browser.** Never give a `COHO_*` variable a `PUBLIC_`
  prefix, or import `src/lib/coho.ts` into a script or a component that runs there.
