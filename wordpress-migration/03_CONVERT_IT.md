# 3. Convert it

This takes the content out of WordPress and gives it types. It needs no Coho account, so you
can get it right before anything is loaded anywhere.

It covers the posts, the pages, the terms, the firm's portfolio, the menus, the redirects, the
site's settings, the contact form, the second language, and what is not published yet.

```bash
make extract
make check
make report
```

## Extract

`make extract` writes `data/site.jsonl`, one line for each thing on the site, and copies the
files beside it. It decides nothing. It runs inside WordPress because the database alone does
not say what its rows mean:

```
phases_0_tasks_1_name    Search the records
started_on               20230306
```

The first is the name of the second task in the first phase. The second is a date only because
a field definition says so. The extractor writes the definitions down too, and after that
nothing needs WordPress.

It leaves out logins, passwords, and comments.

## The types

The model is in [`types/`](types), and you should read it before the code. It says what a
project *is*: a reference, a stage, a contract value, a team. It does not say which template
draws it, or how many columns the photos are in.

| In WordPress | In Coho |
|---|---|
| A post type with custom fields | A content type |
| A flexible content layout | A component, in a repeater |
| A repeater, inside a repeater, inside a repeater | The same |
| A relationship to other posts | A reference |
| A taxonomy that people add to, such as sectors | A type of its own |
| A taxonomy that is a fixed list, such as stages | A choice |
| A group cloned into two fields | One component, used twice |
| A block used on many pages | An entry of its own, and the pages point at it |
| A list that builds itself, such as the latest posts | A component with the list's settings |
| An author, who is a login | A person |
| The menus | One entry, with items inside items |
| The options page, the tagline, and the footer | One entry, `siteSettings` |
| A draft, or a post with a day set | An entry on a branch of its own |
| A redirect rule | An entry, with an old address and a new one |

## Bodies

A body is where content and presentation are most mixed, and there are two rules for it, in
[`migrate/bodies.py`](migrate/bodies.py):

- **A post is an article**, so all of it becomes one Markdown value. A picture in it is
  `![alt](asset:culvert-4046)`, which names the file and not an address or a size.
- **A page is made of parts**, so each part becomes a component, in the order they were in.

What a body says about how it looks stays behind. Three columns, a picture on the left, and a
wide template were instructions to a theme. The new site will have its own ideas.

A shortcode is a call to code that may be gone, so every one of them needs a rule:

| In the body | What it becomes |
|---|---|
| `[caption]` and `[gallery]` | Pictures, with their captions |
| `[embed]`, or an address alone on a line | The address, alone on a line |
| `[spall_quote]`, from the theme | A quotation |
| `[spall_phone]`, from the theme | The phone number |
| `[contact-form-7]`, on a page | A section that points at the form, which is an entry |
| `[contact-form-7]`, in an article | Nothing, and a line in the report: an article is only words |
| Any other | Its words are kept, the brackets go, and it is in the report |

Your site has shortcodes of its own. Add a rule for each one that the audit lists.

## Forms

Contact Form 7 keeps a form as a post, and a page names it by number. A form is three things,
and only the first is content:

| Of the form | Where it goes |
|---|---|
| What it asks, what the button says, and what it says afterwards | An entry of the type `form`, which both of its pages point at |
| Checking the answers and sending them | The new site, in [step 5](05_READ_IT_FROM_LARAVEL.md#the-form) |
| The answers | Not Coho. They are people's names and addresses, and they go to whoever answers them |

The address that the answers went to is in the report and not in the entry, so that nobody who
edits words can send people's details somewhere else.

[`migrate/forms.py`](migrate/forms.py) reads seven kinds of field, such as text, email, and date.
Anything else, such as a menu to choose from, a box to tick, or a file, is in the report with its
label. Look for a box that asks for consent, because the new form needs that too. Another form
plugin keeps its forms its own way, and needs its own reader.

## Pages made with Elementor

A page builder is the same problem with more of it. Elementor keeps a page as JSON in a row
called `_elementor_data`: sections, columns in them, and widgets in those. The body that
WordPress has is a copy with the widgets run together, made for search. If you convert the
body, you get all the words and none of the parts.

So [`migrate/elementor.py`](migrate/elementor.py) reads the JSON, and makes the same sections
that any other page has:

| In Elementor | In Coho |
|---|---|
| A section with a picture behind it and a heading on it | `hero` |
| Icon boxes, side by side | `featureList` |
| An accordion | `questionList` |
| A testimonial | `pullQuote` |
| A heading, words, a picture, or a button | `richText`, together with what is next to it |
| A shortcode or raw HTML | What it is in any other body |
| Columns, alignment, colors, and space | Nothing. They said how it looked |
| Any other widget | Its words are kept, and it is in the report |

The new site needs nothing for Elementor. These three pages are pages now, and an editor who
opens one cannot tell which plugin it was made with.

There is a rule for each widget that this site used. The audit counts the ones on yours. Add
a rule for each one that is on many pages. A page that is like no other is quicker to build
again by hand, and there are usually a few.

## Menus

A WordPress menu item is a post, and what it links to is a number in a row beside it. In Coho
both menus are one entry, `siteNavigation`, and an item points at the page itself. Rename the
page, or move it, and the menu follows. An item has a label only if somebody typed one, and
an address only if there is no entry to point at, as for `/projects/`.

Three of the seventeen items did not come: one points at a page with a password, one at a
brochure that went years ago, and one at a project in the trash, which WordPress had been hiding.

## Old addresses

Every entry keeps its address, in `path`. The rest need a redirect, and they come from two
places. Some are the redirect plugin's 25 rules:

| The rule | What it becomes |
|---|---|
| `/jobs/` to `/careers/` | The same |
| `/surveys/` to `/drainage-surveys/`, which goes to another page | One step, straight to the page |
| `/visit/` to `/visitors/`, which goes back to `/visit/` | Nothing, and a line in the report |
| Everything under `/portfolio/`, by a pattern | One for each of the ten projects it could reach |
| `/competition/`, which says that it is gone | One with no new address, so the site can say so too |

The others were never written down. WordPress sends an old slug on by itself, answers at
`/?p=106`, and makes a list for each author, stage, and post format. An author's list goes to
that person's page now, and the rest go to the whole list.

They are entries, of a type called `redirect`, and not a file for the web server. So the next
front end has them as well, and an editor who moves a page can add one. If you have many
thousands, or your host has a good place for them, write them there from the same data.

The rules in [`migrate/redirects.py`](migrate/redirects.py) read the Redirection plugin's table.
Yoast, Rank Math, and web servers keep theirs elsewhere, and need a few lines of their own in
the extractor.

## Settings

What a WordPress site says on every page is in several places. Its name and tagline are in
Settings, the phone number is on an options page that a developer made, and the footer is
widgets. The parts that are content become one entry, `siteSettings`:

| In WordPress | In `siteSettings` |
|---|---|
| The name and the tagline | The same |
| The options page: phone, email, notice, and social links | A field each |
| A text widget with the office's address typed into it | A reference to the office |
| A widget with the small print | `footerText` |
| A widget that lists the latest posts | Nothing. The new site decides whether it has one |
| The SEO plugin's title templates | Nothing. They are a line in the new site's layout |
| An option that is damaged | Nothing, and a line in the report |

The address is the one to look at. It was typed in twice, so one day the firm would have moved
and only one of them would have changed.

The names on your options page are your own. Put them in `FIELDS`, in
[`migrate/settings.py`](migrate/settings.py), and add a field to the type for each. One that is
not there is in the report.

## Two languages

Polylang makes each translation a post of its own, with its own number, slug, date, and
picture, and a row that says which posts are the same page. In Coho they are **one entry**, and
each field that is words has a value for each language:

```json
"title": { "en-US": "Careers", "de-DE": "Stellen" },
"path":  { "en-US": "/careers/", "de-DE": "/de/stellen/" }
```

The slug is one for both, and `path` is not, so every German address stays as it was. A post
that was only ever in German is an entry with only German in it, and is as good as any other.

Two posts can disagree about more than words. A date, a category, or a picture has one value in
Coho, so the site's own language wins:

| The German one | What happens |
|---|---|
| Has another date, author, or place in the order | The English one's is kept, and the report says so |
| Has another picture, or another category | The same, but it needs a person. If they have to differ, localize the field |
| Has a part that the English one does not | The part comes, with words only in German |
| Is still a draft | It is left behind, and the English page has no German until somebody finishes it |
| Says `Deutschland` where the English says `Germany` | One value. The address has no language in this model |

The menus are joined in the same way. An item that is only in the German menu is in the report,
because one menu is for every language, and the site hides an item whose page is not in the
language. A form's questions are matched by their names, so an answer means the same in both.

[`migrate/languages.py`](migrate/languages.py) does this. It reads what the extractor wrote, so
another plugin needs changes only in the extractor. WPML keeps the same facts in a table of its
own, and we have not tried it.

## What is not published yet

Six things on the site are drafts, are waiting for somebody to approve them, or have a day set.
In WordPress they are among the published ones, with a status. In Coho **each is on a branch of
its own**, and the branch's name says what the status was:

```
draft/how-many-gullies-is-too-many
pending/our-team
scheduled/2030-12-02-before-the-frost
```

So nothing unfinished can be published by accident, and each can be finished, looked at, and
merged by itself. Merging it is what publishing it was. [Step 4](04_LOAD_IT.md) makes the
branches.

Three things are different, and the report says so for each:

- **Coho has no timer.** WordPress would have published a scheduled post by itself. Here
  somebody merges it on the day, so put the day in a calendar.
- **A draft has no real date.** WordPress sets it when the post is published. The entry has the
  date on the draft, so change `publishedAt` before you merge it.
- **The month in a draft's address is the draft's**, for the same reason. Look at `path` too.

A draft with too little in it to be a post stays in WordPress, and is in the report. Before you
start, go through the drafts and delete the ones that nobody will finish. Old sites have a lot.

A private page, or one with a password, is not a draft. It is left behind, for a person to decide.

## Convert

[`migrate/convert.py`](migrate/convert.py) has one function a type. This is the file to change
for your own site. It reads one file and writes nothing to Coho, and the same input always
gives the same output, down to the IDs. That is what makes it safe to run again.

Each item ends one of four ways:

| | |
|---|---|
| **converted** | It is all there |
| **adapted** | It is there in another form, and the report says how |
| **reported** | Something needs a person |
| **excluded** | It was left behind on purpose, and the report says why |

A row that no definition claims is always in the report. Nothing is dropped in silence.

## Report

```
128 converted, 91 adapted, 36 reported, 12 excluded
  The gully pot does one job: [/spall_qoute]: Nothing answers to this name. It said [/spall_qoute]. The words around it were kept.
  Fog: the image: It is on photos.example.net, and could go at any time. It still points there.
  Client area: post_status: It is not public, so it was left behind. A person decides.
  Elm Street culvert: related_projects[1]: It points to “Station Square”, which is not public (trash).
  Weir Street roundabout: related_projects: 4 where the field takes 3. Left off: “Elm Street culvert”.
```

These are some of the 36. They are decisions, and a script should not make them. `data/report.html` lists every item,
with a link to its edit screen in WordPress. Fix what you can there, and run it again.

It ends with the old addresses that nothing answers at. Here there are two, both for tags that
nothing had.

## Check

`make check` compares the result with [`expected/`](expected), one file for each entry, short
enough to read, with the drafts in a folder of their own. Three of the posts are also in the blog samples, typed in by hand, and they have
to come out the same. Change `convert.py` or `bodies.py` and it tells you which entries changed. If you meant it, `make expect` writes them
again, and the diff is what you review.
