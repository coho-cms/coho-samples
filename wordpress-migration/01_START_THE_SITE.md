# 1. Start the site

```bash
make up
```

The first time, this downloads WordPress, MariaDB, and five plugins, each at one exact
version. Then it writes the site, which takes about ten seconds. Open http://localhost:8088.

To look behind it, sign in at http://localhost:8088/wp-admin as `admin`, with the password
`practice-only`. It only answers on your own machine.

## Who made this mess

Nobody did anything unreasonable. It took twelve years.

| Year | What happened | What it left |
|---|---|---|
| 2014 | The founders start a blog, on a theme of their own | Classic posts, and shortcodes that live in the theme |
| 2017 | The office manager takes over | Titles used twice, tables from Word, and the media library as a filing cabinet |
| 2019 | WordPress moves to blocks | Bodies that are half old and half new, and a notice reused on twelve pages |
| 2021 | An agency builds campaign pages | Elementor, Yoast, and 25 redirects, two of which chase each other |
| 2023 | A developer adds a portfolio | Three post types, repeaters inside repeaters, and an options page |
| 2024 | An office opens in Leipzig | A third address, and part of the site in German, where each translation is a post of its own |
| 2026 | The firm moves to Coho | You are here |

## Look around

Five places to start:

- [The gully pot](http://localhost:8088/2014/10/the-gully-pot-does-one-job/). There are square
  brackets in the text. Somebody mistyped a shortcode in 2014, and nobody has noticed.
- [The pipe table](http://localhost:8088/2017/03/how-much-water-fits-down-a-pipe/). It has
  merged cells, and Markdown does not.
- [Elm Street culvert](http://localhost:8088/projects/elm-street-culvert/). Every kind of
  custom field, on one page.
- [Is your road flooding?](http://localhost:8088/is-your-road-flooding/) Built in Elementor,
  so the page you see is not in the page's body.
- [Stellen](http://localhost:8088/de/stellen/). It is the careers page in German, and it has a
  box that the [English one](http://localhost:8088/careers/) does not.

[fixture/CONTENT.md](fixture/CONTENT.md) lists everything on the site, why it is there, and
what a migration can get wrong with it.

## See what WordPress stores

Every item has a key. Give it to `make item`, and you see its rows as they are in the
database:

```bash
make item KEY=project-elm-street-culvert
```

This is one repeater, with four milestones:

```
"milestones": "4",
"_milestones": "field_pr_milestones",
"milestones_0_date": "20230306",
"_milestones_0_date": "field_pr_ms_date",
"milestones_0_title": "Camera survey",
```

There is a count, then a row for each value, and beside each one a row that says which field it
belongs to. Dates are eight digits. Everything is text. You cannot tell from a value what it
is, which is why step 2 reads the field definitions.

## Start again

```bash
make reset
```

It gives you the same site each time: the same numbers, dates, and text. So break whatever you
like.

`make dump` writes the database and the uploads folder to `fixture/dist`, if you would rather
practice on a SQL file, as you might get from a client. `make stop` stops the site and keeps
it. `make down` removes it.

If port 8088 is taken, choose another: `WP_PORT=8090 make up`.

Next: [audit it](02_AUDIT_THE_SITE.md).
