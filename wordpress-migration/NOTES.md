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
- **WordPress shrinks a large picture and calls the small one the file.** The original is beside
  it, and only the picture's metadata says so. Five of ours were smaller than what was uploaded.
- **A block's HTML has holes in it.** WordPress keeps the blocks inside a block apart from its
  own HTML, so a list read the easy way has no items.
- **Six tags became five.** One post had six where the field takes five, until "Drainage" and
  "drainage " turned out to be one tag. We had expected to have to drop one.
- **Slugs collide more than you would think.** WordPress lets a page, a category, a tag, and a
  sector share one. Seven items here needed another slug. Their addresses did not change.
- **An author is a login.** One is called admin and wrote eight posts, one never had a page, and
  one is "Tom O." where the team page says "Tom Okafor". Only the login's number matches them.
- **An address needs a list.** Coho reads an entry by id or by slug, and not by a field, so a
  site that keeps WordPress's addresses reads them all and keeps a list. Fine for this many.
- **A short link looks as if it works.** `/?p=106` showed the home page on the new site, with a
  200, so a check that only counts errors did not see it. It has a redirect now.
- **Laravel takes the slash off.** `redirect()`, `url()`, and the test client all remove one from
  the end of an address, and WordPress has one on every address.
- **A redirect rule can hide a page.** The plugin's rules come before the content, so a rule for
  an address that has a page means nobody has seen the page. A chain has to stop there too.
- **Most old addresses were never in the plugin.** It had 25 rules. The lists by author, stage,
  and format, an old slug, and the second half of a post needed 15 more, and nobody had made them.
- **A menu item with no title is normal.** WordPress keeps the label only if it differs from the
  page's own, so an empty one means "whatever the page is called".
- **A component can hold itself.** `navItem` has a list of `navItem`, so a menu can have more
  levels without a change to the model. Its label is localized, and the lists are not.
- **Elementor's copy of a page looks like the page.** `post_content` has every word, so a
  migration that reads it seems to work. The boxes, the questions, and the hero are gone, and the
  form is a shortcode in the middle of a paragraph.
- **An Elementor page has its title twice.** The page has one, and the first heading on it is the
  same words typed again. Keep both and the page has two first headings.
- **Elementor's rows outlive Elementor.** A page that went back to the ordinary editor still has
  them, out of date. `_elementor_edit_mode` says which of the two is shown.
- **Looking at a site changes it.** Elementor saves its styles, WordPress saves what it found out
  about a film, and the redirect plugin keeps a log. `make test` leaves those rows out.
- **One branch for all the drafts would be a trap.** Coho merges a branch, and not some of its
  entries, so the first draft to be finished would have waited for the last.
- **WordPress knows a draft's address and does not say.** `get_permalink` gives `/?p=6010`, and
  the edit screen shows the real one. `get_sample_permalink` is what the edit screen asks.
- **A draft has no date in GMT.** The column has zeros in it until the post is published. A
  program that reads it gets the year 0, or an error.
- **The same address was in the footer and on the office's page.** It was typed twice, and
  nothing in WordPress connects the two.
- **Point the site at a draft's branch and you have a preview.** We did not plan that. It is one
  setting, and no code.
- **A form is three things.** What it asks is content, checking the answers is code, and the
  answers are people's own details. WordPress has the first two in one row, with the address that
  the answers go to.
- **A redirect lost the thank-you.** Laravel took the slash off `/contact/`, the site sent the
  visitor to the address with one, and a message kept for one request was gone by the second.
- **A form that has been open since yesterday is a dead end.** Laravel answers 419 and what was
  typed is gone. Here it comes back, with a new token, and the visitor sends it again.
- **Laravel does not check a form's token in a test.** So a test of what happens when one has
  expired passes for the wrong reason, or fails for one, until the check is turned on.
- **Two posts that are one page do not agree.** Of the pairs here, some have another date, one has
  another picture, and one has a country that somebody translated. The words are the easy part.
- **The German half looks finished until it is one entry.** In WordPress a page with no
  translation is just not in the German menu. Side by side in one entry, the gaps show.
- **A translation can say more than the original.** The German careers page has a box that the
  English one has not. A page is a list of parts, so it is one more part, with no English in it.
- **Coho does not fill a gap with another language.** It leaves the field out. We had to choose
  for each kind of gap, and "show the English" was right for only a few of them.
- **The slug that got a number no longer needs one.** Anja's German page is `anja-vogt-2` because
  the English one had the name. It is one entry now, and only the old address still has the 2.
- **`/de/` went to the firm's real address.** Polylang keeps each language's home address in the
  database, so a copy of a site sends you to the original. Look for it on your own copy.
