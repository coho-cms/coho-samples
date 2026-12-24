# 4. Load it

You need a Coho account and the [`coho` CLI](../INSTALLING.md), signed in. Make an empty
project for this, and do not use one that has something in it.

```bash
coho login
coho project create spall-ravel
make load PROJECT=spall-ravel
make verify PROJECT=spall-ravel
```

```
Made the branch import/wordpress, from v0.0.x.
32 files uploaded, and 0 there already.
  types               34 created     0 updated     0 unchanged
  category            13 created     0 updated     0 unchanged
  tag                 12 created     0 updated     0 unchanged
  office               3 created     0 updated     0 unchanged
  teamMember           5 created     0 updated     0 unchanged
  project             10 created     0 updated     0 unchanged
  sharedSection        1 created     0 updated     0 unchanged
  form                 1 created     0 updated     0 unchanged
  page                21 created     0 updated     0 unchanged
  blogPost            32 created     0 updated     0 unchanged
  siteNavigation       1 created     0 updated     0 unchanged
  siteSettings         1 created     0 updated     0 unchanged
  redirect            50 created     0 updated     0 unchanged
  in all             184 created     0 updated     0 unchanged
17 files named in bodies are recorded.
150 entries read back as they were sent.
```

It all goes to a branch of its own, called `import/wordpress`. Look at it there, and merge it
when it is right. The command never guesses which project you meant, and will not load into a
version branch.

Run it again, and it writes nothing:

```
  in all               0 created     0 updated   184 unchanged
```

## Then the drafts

```bash
make drafts PROJECT=spall-ravel
```

```
  draft/how-many-gullies-is-too-many               made
  draft/office-news-3                              made
  pending/it-was-the-hill                          made
  pending/our-team                                 made
  scheduled/2030-12-02-before-the-frost            made
  scheduled/2030-12-20-closed-until-january        made
6 made
```

Each branch is made from `import/wordpress`, and has one entry more than it does. Finish a draft
on its branch, and merge the branch when it is ready. The published content has to be merged
first, because a draft links to it.

People work on these, so the command never changes one that is there. If a draft changes in
WordPress and you want the new one, delete its branch and run this again. Coho will not delete
`import/wordpress` while there are branches made from it, so deal with the drafts first.

## Rehearse it, and then do it again

You do not have to freeze WordPress while people check the result. Merge the import, let your
editors start work in Coho, and leave WordPress running. When something changes there, extract,
load onto the same branch, and merge again.

We tried this on Elm Street. After the first merge:

| | Changed in WordPress | Changed in Coho | After the second merge |
|---|---|---|---|
| Contract value | 184,000 to 201,500 | | 201,500, from WordPress |
| Summary | | rewritten | the editor's words, kept |
| Title | changed | changed | a conflict, on that field, for a person to settle |

Two rules make it work:

- **Merge from the import branch, and never into it.** A load replaces whole entries, so an
  editor's change that got onto that branch would be overwritten by the next one.
- **A body is one value.** If somebody edits a body in WordPress and somebody else edits it in
  Coho, that is a conflict, even if they changed different paragraphs.

The import does not delete. If something is taken off the WordPress site after you load it, it
stays in Coho until you delete it.

## What you have now

Thirty-two posts, twenty-one pages, some of them in two languages, and ten projects, with their people, offices, pictures, menus,
settings, and old addresses, and nothing in them that knows it came from WordPress. Which framework reads them is up to you.
[Next, we read them from Laravel](05_READ_IT_FROM_LARAVEL.md).
