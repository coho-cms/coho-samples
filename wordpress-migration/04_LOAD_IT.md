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
  types               25 created     0 updated     0 unchanged
  category            13 created     0 updated     0 unchanged
  tag                 12 created     0 updated     0 unchanged
  office               3 created     0 updated     0 unchanged
  teamMember           5 created     0 updated     0 unchanged
  project             10 created     0 updated     0 unchanged
  sharedSection        1 created     0 updated     0 unchanged
  page                18 created     0 updated     0 unchanged
  blogPost            30 created     0 updated     0 unchanged
  siteNavigation       1 created     0 updated     0 unchanged
  redirect            44 created     0 updated     0 unchanged
  in all             162 created     0 updated     0 unchanged
15 files named in bodies are recorded.
137 entries read back as they were sent.
```

It all goes to a branch of its own, called `import/wordpress`. Look at it there, and merge it
when it is right. The command never guesses which project you meant, and will not load into a
version branch.

Run it again, and it writes nothing:

```
  in all               0 created     0 updated   162 unchanged
```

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

Thirty posts, eighteen pages, and ten projects, with their people, offices, pictures, menus, and
old addresses, and nothing in them that knows it came from WordPress. Which framework reads them is up to you.
[Next, we read them from Laravel](05_READ_IT_FROM_LARAVEL.md).
