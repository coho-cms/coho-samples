# 3. Convert it

This takes the content out of WordPress and gives it types. It needs no Coho account, so you
can get it right before anything is loaded anywhere.

It covers the posts, the pages, the terms, and the firm's portfolio. Menus, drafts, the three
pages made with Elementor, and the site's settings come next, and until then the report counts
them as not handled.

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
| `[contact-form-7]` | Nothing, and a line in the report: a form is not content |
| Any other | Its words are kept, the brackets go, and it is in the report |

Your site has shortcodes of its own. Add a rule for each one that the audit lists.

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
78 converted, 34 adapted, 27 reported, 7 excluded
  The gully pot does one job: [/spall_qoute]: Nothing answers to this name. It said [/spall_qoute]. The words around it were kept.
  Fog: the image: It is on photos.example.net, and could go at any time. It still points there.
  Client area: post_status: It is not public, so it was left behind. A person decides.
  Elm Street culvert: related_projects[1]: It points to “Station Square”, which is not public (trash).
  Weir Street roundabout: related_projects: 4 where the field takes 3. Left off: “Elm Street culvert”.
```

These are some of the 27. They are decisions, and a script should not make them. `data/report.html` lists every item,
with a link to its edit screen in WordPress. Fix what you can there, and run it again.

## Check

`make check` compares the result with [`expected/`](expected), one file for each entry, short
enough to read. Three of the posts are also in the blog samples, typed in by hand, and they have
to come out the same. Change `convert.py` or `bodies.py` and it tells you which entries changed. If you meant it, `make expect` writes them
again, and the diff is what you review.
