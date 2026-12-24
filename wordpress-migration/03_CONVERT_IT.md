# 3. Convert it

This takes the content out of WordPress and gives it types. It needs no Coho account, so you
can get it right before anything is loaded anywhere.

So far it covers the firm's portfolio: projects, offices, people, and sectors. That is where
the custom fields are, and custom fields are the hard part. Posts and pages come next.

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
  Elm Street culvert: related_projects[1]: It points to “Station Square”, which is not public (trash).
  Elm Street culvert: phases_0_tasks_0_deliverables_0_file: survey-data.zip: Coho does not keep application/zip. Put it somewhere else, and link to it.
  Weir Street roundabout: related_projects: 4 where the field takes 3. Left off: “Elm Street culvert”.
```

These are decisions, and a script should not make them. `data/report.html` lists every item,
with a link to its edit screen in WordPress. Fix what you can there, and run it again.

## Check

`make check` compares the result with [`expected/`](expected), which a person has read. Change
`convert.py` and it tells you which entries changed. If you meant it, `make expect` writes them
again, and the diff is what you review.
