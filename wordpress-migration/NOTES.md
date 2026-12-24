# Notes

What surprised us while building this, for whoever writes it up.

- **The import takes a type as Coho stores it, and `coho type put` takes it as you write it.**
  In a definition, `"traits": ["routable"]` is a name. The import wants an ID there, and says
  nothing when it gets a name: the type is saved without its trait, and the first entry that
  uses one of the trait's fields is refused. So the types go through the types API, and only
  the entries go through the import.
- **A relationship can point at the trash.** WordPress shows a list of one where the row says
  two, and nobody finds out until they count.
- **One name, two files.** The site has two drawings called `site-plan.pdf`, from March and
  September. Each asset's slug has its number in WordPress in it, so neither hides the other.
- **A repeater's items need IDs you make yourself.** Leave them out and Coho makes new ones on
  each load, so every load looks like a change.
- **Merging a second import works.** A change in WordPress and a change in Coho to the same
  entry both survive, and only a change to the same field is a conflict. Tried by hand on
  2026-12-23. `make drift` will make it repeatable.
