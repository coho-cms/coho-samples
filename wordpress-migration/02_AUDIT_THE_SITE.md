# 2. Audit it

Before you decide where anything goes, find out what there is.

```bash
make audit
```

It counts everything: types, statuses, blocks, shortcodes, custom fields, files, links, menus,
redirects, and what is broken. It only reads, sends nothing anywhere, and prints no login,
email address, or password. It does print a title or a slug that is used twice, and on a page
about a person that is their name.

## What to look for

**Shortcodes, and where their code is.**

```
  shortcodes
    contact-form-7: uses 3, code plugin contact-form-7, closed_without_opening 0
    spall_qoute: uses 0, code nothing registers it, closed_without_opening 1
    spall_quote: uses 4, code theme spall-2014, closed_without_opening 0
```

`spall_quote` is in the theme, so it stops working the day the theme goes. `spall_qoute` never
worked.

**Blocks with no saved HTML.** WordPress builds these when somebody opens the page. If you copy
the page's HTML, you get what it said that day.

**Values with no field.**

```
  values_with_no_field
    project: old_budget 9
```

Somebody deleted a field, and WordPress kept what was in it. Nine projects have a budget that
no screen shows. Do not carry it over by accident.

**Names that collide.** WordPress lets a page, a category, a tag, and a sector share a slug.
Here, eight slugs are used more than once. In Coho a slug is unique on a branch, so decide now
which one keeps it.

**Files that are not as private as they look.**

```
  on_a_page_that_is_not_public: 1027
```

File 1027 is on a private page. The page is private, and the file is not: anybody with its
address can download it today. That is worth knowing whether you move or not.

**Links by address.** The bodies hold `http`, `https`, `www`, a staging site, and a page by its
number. They all mean this site, and they all have to be found.

## On your own site

The audit is [one file](audit/coho-audit.php), and it needs only
[WP-CLI](https://wp-cli.org), WordPress 6.5 or later, and PHP 8.0 or later. Copy it to the server, and run it from the site's folder:

```bash
wp --require=coho-audit.php coho audit
```

To keep the numbers, ask for JSON. After the migration, these are what you check the result
against:

```bash
wp --require=coho-audit.php coho audit --format=json > audit.json
```

If you have only a database dump and an uploads folder, restore them into a WordPress on your
own machine and run it there. It is better to do this on a copy anyway.
