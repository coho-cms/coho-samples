"""
What each thing in WordPress becomes in Coho. One function a type, to be read and changed.

It is a pure function of what was extracted: no network, no clock, and nothing random, so
the same site gives the same entries, and a second load writes nothing.
"""

from __future__ import annotations

import html
import json
import re
import unicodedata
import uuid
from collections import Counter
from dataclasses import dataclass, field
from datetime import datetime, timezone
from pathlib import Path
from typing import Any
from urllib.parse import parse_qs, urlsplit
from zoneinfo import ZoneInfo

from bodies import Bodies, before_more
from elementor import is_built
from forms import Forms
from languages import Languages
from markdown import to_text
from menus import Menus
from redirects import Redirects
from settings import Settings
from source import Fields, Ref, Rich, Site, plain

# Never change this: every ID in Coho is made from it.
NAMESPACE = uuid.UUID("7d0c5f0e-3b52-5a57-9f0a-6d2f3c1b8e44")
TYPES = Path(__file__).resolve().parent.parent / "types"

# From worst to best. An item is as good as the worst thing that happened to it.
OUTCOMES = ("reported", "adapted", "converted")

# What Coho keeps as an asset. Anything else needs another home.
ASSET_TYPES = {
    "image/png", "image/jpeg", "image/gif", "image/webp", "image/avif", "image/heic", "image/svg+xml",
    "video/mp4", "video/quicktime", "video/webm", "audio/mpeg", "audio/wav", "application/pdf",
}

# What to call the ones that are often met.
WORDS_FOR = {
    "application/zip": "zip files",
    "application/msword": "Word documents",
    "application/vnd.openxmlformats-officedocument.wordprocessingml.document": "Word documents",
    "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet": "Excel workbooks",
}

# The type that each kind of thing becomes, in the order they get to choose a slug.
TYPE_OF = {
    "sector": "category", "category": "category", "post_tag": "tag", "team_member": "teamMember", "office": "office",
    "project": "project", "wp_block": "sharedSection", "page": "page", "post": "blogPost",
    "wpcf7_contact_form": "form",
}

# Accounts that are not a person. What they posted has no author, rather than a wrong one.
NOT_PEOPLE = {"admin"}

# A category that WordPress gives to a post when nobody chose one.
NO_CATEGORY = {"uncategorized"}


@dataclass
class Item:
    """One thing in WordPress, what became of it, and why."""

    source: str
    type: str
    title: str
    key: str = ""
    outcome: str = ""
    notes: list[dict[str, str]] = field(default_factory=list)
    entry: dict[str, Any] | None = None
    asset: dict[str, Any] | None = None
    # The branch it waits on, if it was not published. What everybody can see has none.
    branch: str = ""
    # The slug of the entry that this is a translation in, when it has none of its own.
    into: str = ""
    # The files it uses, by number.
    files: set[int] = field(default_factory=set)

    def note(self, outcome: str, pattern: str, where: str, why: str) -> None:
        self.notes.append({"outcome": outcome, "pattern": pattern, "where": where, "why": why})

    def settle(self) -> None:
        worst = [o for o in OUTCOMES if any(n["outcome"] == o for n in self.notes)]
        self.outcome = self.outcome or (worst[0] if worst else "converted")


def definitions() -> dict[str, dict[str, Any]]:
    """The model in types/, by slug, in the order the files are numbered."""
    return {p.stem.split("-", 1)[1]: json.loads(p.read_text()) for p in sorted(TYPES.glob("*.json"))}


def slugify(text: str) -> str:
    ascii_only = unicodedata.normalize("NFKD", text).encode("ascii", "ignore").decode()
    return re.sub(r"[^a-z0-9]+", "-", ascii_only.lower()).strip("-")


class Converter:
    def __init__(self, site: Site, assets: dict[int, str] | None = None, ledger: dict[str, Any] | None = None) -> None:
        self.site = site
        self.asset_ids = assets
        self.ledger = ledger or {}
        self.model = definitions()
        self.items: dict[str, Item] = {}
        self.bodies = Bodies(self)
        self.forms = Forms(self)
        self.languages = Languages(self)
        # What the item being converted is written in.
        self.language = site.language
        # Things that are one thing: a tag typed twice, a login with a page about its owner, and a translation.
        self.same: dict[tuple[str, int], tuple[str, int]] = {}
        # One space for every slug on a branch: types, entries, and assets.
        self.slugs: dict[str, str] = {slug: "a type" for slug in self.model}
        # Coho gives the one entry of a singleton its slug, so nothing else may have it.
        self.slugs |= {hyphens(slug): f"singleton:{slug}" for slug, d in self.model.items() if d.get("singleton")}
        # Links by number that were in a body: "p=106", and the post it is.
        self.by_number: dict[str, int] = {}
        # What is left for a later part, for the report to count.
        self.waiting: Counter[str] = Counter()
        for source, kept in self.ledger.items():
            if kept.get("slug"):
                self.slugs[kept["slug"]] = source

    def run(self) -> list[Item]:
        self.claim()
        self.people()
        for term in self.site.terms.values():
            if term["type"] in ("project_stage", "post_format"):
                self.fixed_list(term)
            elif term["type"] in TYPE_OF and not self.left_out(term):
                self.convert("term", term, self.tag if term["type"] == "post_tag" else self.category)
        handlers = {
            "team_member": self.team_member, "office": self.office, "project": self.project,
            "wp_block": self.shared_section, "page": self.page, "post": self.blog_post,
        }
        for post in self.site.posts.values():
            if post["type"] in handlers and not later(post):
                self.convert("post", post, handlers[post["type"]])
            elif post["type"] == "elementor_library":
                self.template(post)
        self.forms.run()
        self.languages.join()
        self.name_them_apart()
        Menus(self).run()
        Settings(self).run()
        Redirects(self).run()
        self.check()
        for item in self.items.values():
            item.settle()
        return list(self.items.values())

    # NAMES
    # NAMES
    # NAMES

    def entry_id(self, kind: str, number: int | str) -> str:
        while (kind, number) in self.same:
            kind, number = self.same[kind, number]
        return str(uuid.uuid5(NAMESPACE, f"wp:{self.site.host}:{kind}:{number}"))

    def slug_for(self, source: str, wanted: str, type_slug: str, number: int) -> str:
        """The WordPress slug if it is free, or the first name after it that is. Kept once given."""
        kept = self.ledger.get(source, {}).get("slug")
        if kept:
            return kept
        for candidate in (wanted, f"{wanted}-{hyphens(type_slug)}", f"{wanted}-{number}"):
            if candidate and self.slugs.setdefault(candidate, source) == source:
                return candidate
        raise ValueError(f"no slug is free for {source}")

    def claim(self) -> None:
        """Slugs first, for everything, so that a link can be made to an item not yet converted."""
        self.targets: dict[tuple[str, int], tuple[str, str]] = {}
        # The same for what is not published. Nothing links to one of these, since it may never be there.
        self.unpublished: dict[tuple[str, int], tuple[str, str]] = {}
        self.wanted: dict[str, tuple[str, str]] = {}
        self.languages.pair_up()
        self.pair_up()
        everything = [("term", r) for r in self.site.terms.values()] + [("post", r) for r in self.site.posts.values()]
        for wordpress, type_slug in TYPE_OF.items():
            for kind, record in everything:
                if record["type"] == wordpress and is_public(record) and not later(record) and (kind, record["id"]) not in self.same:
                    if kind == "term" and self.why_not(record):
                        continue
                    self.take(kind, record["id"], type_slug, self.wanted_slug(record))
        # After everything that is published, so that a draft never has a slug that a page needs.
        for post in self.site.posts.values():
            if post["type"] in TYPE_OF and is_waiting(post) and not later(post) and ("post", post["id"]) not in self.same.keys() | self.languages.unfinished.keys():
                slug = self.slug_for(f"post:{post['id']}", self.wanted_slug(post), TYPE_OF[post["type"]], post["id"])
                self.unpublished["post", post["id"]] = (TYPE_OF[post["type"]], slug)
        for one, other in self.same.items():
            while other in self.same:
                other = self.same[other]
            for known in (self.targets, self.unpublished):
                if other in known:
                    known[one] = known[other]

    def take(self, kind: str, number: int, type_slug: str, wanted: str) -> None:
        source = f"{kind}:{number}"
        slug = self.slug_for(source, wanted, type_slug, number)
        self.targets[kind, number] = (type_slug, slug)
        self.wanted[source] = (wanted, slug)

    def wanted_slug(self, record: dict[str, Any]) -> str:
        """A page's is its whole path, since two pages may share the end of one."""
        if record["type"] == "page" and not self.site.is_the("front_page", record):
            return slugify(self.site.path_of(record))
        # A slug in another script is kept percent-encoded, and the title may have a word to use.
        # A draft may have none yet, and WordPress says what it would be.
        slug = record["slug"] or self.site.path_of(record).strip("/").rpartition("/")[2]
        return slugify(slug if "%" not in slug else record["title"]) or f"{hyphens(TYPE_OF[record['type']])}-{record['id']}"

    def note_slug(self, item: Item, record: dict[str, Any]) -> None:
        if item.source not in self.wanted:
            return
        wanted, slug = self.wanted[item.source]
        if wanted != record["slug"]:
            item.note("adapted", "URL-01", "post_name", f"Its slug is {slug} now. Its address is in path, and has not changed.")
        if slug != wanted:
            item.note("adapted", "URL-01", wanted, f"Something else has this slug, so this one is {slug}.")

    def pair_up(self) -> None:
        """Tags whose names differ only by a space or a capital are one tag, the oldest of them."""
        first: dict[str, int] = {}
        for number, term in self.site.terms.items():
            # A translation goes where the one it translates goes.
            if term["type"] == "post_tag" and ("term", number) not in self.same:
                name = " ".join(plain(term["name"]).lower().split())
                if name in first:
                    self.same["term", number] = ("term", first[name])
                first.setdefault(name, number)
        self.alike = {n for name, n in first.items() if f"{name}s" in first or name.endswith("s") and name[:-1] in first}

    def why_not(self, term: dict[str, Any]) -> str | None:
        while ("term", term["id"]) in self.languages.leader:
            term = self.site.terms[self.languages.leader["term", term["id"]][1]]
        if term["type"] == "category" and term["slug"] in NO_CATEGORY:
            return "It means that nobody chose a category."
        if term["type"] == "post_tag" and term["count"] == 0:
            return "Nothing has it."
        return None

    def name_them_apart(self) -> None:
        """An internal name is unique within its type. Every holder of a repeated one gets its number."""
        holders: dict[tuple[str, str], list[Item]] = {}
        for item in self.items.values():
            if item.entry:
                holders.setdefault((item.entry["type"], item.entry["body"]["_name"].lower()), []).append(item)
        for items in holders.values():
            # What is on a branch of its own gives way, so that a draft changes nothing that is published.
            published = [i for i in items if not i.branch]
            for item in [i for i in items if i.branch or len(published) > 1] if len(items) > 1 else []:
                item.entry["body"]["_name"] += f" (#{item.source.split(':')[1]})"
                item.note("adapted", "TYPE-01", "title", "Another item has this title, so its internal name has its number after it.")

    # ITEMS
    # ITEMS
    # ITEMS

    def item(self, kind: str, record: dict[str, Any]) -> Item:
        source = f"{kind}:{record['id']}"
        if source not in self.items:
            title = plain(record.get("title") or record.get("name") or "")
            self.items[source] = Item(source, record.get("type", kind), title, record["meta"].get("_fixture_key", ""))
        return self.items[source]

    def summary(self, source: str, kind: str, title: str, key: str) -> Item:
        """An item for a thing that is many things, such as a plugin's rules, to hold the notes on them."""
        self.items[source] = Item(source, kind, title, key)
        return self.items[source]

    def add(self, source: str, kind: str, title: str, type_slug: str, slug: str, body: dict[str, Any]) -> Item:
        """An entry for something that has no post or term of its own in WordPress."""
        slug = self.slug_for(source, slug, type_slug, len(self.items))
        item = self.items[source] = Item(source, kind, title, slug)
        where, _, name = source.partition(":")
        item.entry = {
            "id": self.entry_id(where, name), "kind": "entry", "type": type_slug, "slug": slug,
            "body": {"_name": title} | {k: v for k, v in body.items() if v is not None and v != []},
        }
        return item

    def paths(self) -> dict[str, str]:
        """Every address that an entry has, and the entry's ID. What waits on a branch is at no address yet."""
        return {path: number for (number, _), path in self.places().items()}

    def places(self) -> dict[tuple[str, str], str]:
        """Where an entry is in each language, by its ID and the language."""
        return {(i.entry["id"], tag): path for i in self.items.values() if i.entry and not i.branch for tag, path in i.entry["body"].get("path", {}).items()}

    def later_paths(self) -> set[str]:
        return {self.site.path_of(p) for p in self.site.posts.values() if later(p) and p["url"]}

    def lost(self) -> list[str]:
        """Every old address that nothing answers at, for a person to look at."""
        found = self.paths().keys() | self.later_paths() | self.site.lists | {
            i.entry["body"]["from"] for i in self.items.values() if i.entry and i.entry["type"] == "redirect"
        }
        return sorted(self.site.paths - found)

    def fixed_list(self, term: dict[str, Any]) -> None:
        item = self.item("term", term)
        if term["type"] == "post_format":
            item.outcome = "excluded"
            item.note("excluded", "TYPE-03", "", "It told the old theme to draw a post another way.")
        else:
            item.note("adapted", "TAX-03", "", "A fixed list, so it is a choice on the project and not an entry.")

    def template(self, post: dict[str, Any]) -> None:
        """What Elementor keeps for itself: the colors and fonts it drew with, and parts to use again."""
        item = self.item("post", post)
        if post["meta"].get("_elementor_template_type") == "kit":
            item.outcome = "excluded"
            item.note("excluded", "BODY-10", "", "The colors and fonts that Elementor drew with. The new site has its own.")
        else:
            item.note("reported", "BODY-10", "", "A part that Elementor used on other pages. If it has words that matter, make it a shared section.")

    def left_out(self, term: dict[str, Any]) -> bool:
        """Whether a term makes no entry, with its reason noted. A tag has notes of its own first."""
        item, number = self.item("term", term), term["id"]
        twice = {one: to for one, to in self.same.items() if one[0] == "term" and one not in self.languages.leader}
        others = [n for (_, n), (_, to) in twice.items() if to == number]
        if ("term", number) in twice or others:
            names = ", ".join(repr(self.site.terms[n]["name"]) for n in others or [self.same["term", number][1]])
            item.note("adapted", "TAX-01", "name", f"One tag with {names}. Everything that had either has the one that is left.")
        if number in self.alike:
            item.note("reported", "TAX-01", "name", "Another tag has nearly this name. Are they one? A program cannot say.")
        why = self.why_not(term)
        if why:
            item.outcome = "excluded"
            item.note("excluded", "TAX-01", "the term", why)
        return why is not None or ("term", number) in twice

    def people(self) -> None:
        """An author is a login in WordPress, and a person in Coho."""
        pages = {int(p["meta"]["login"]): n for n, p in self.site.posts.items() if p["type"] == "team_member" and is_public(p) and p["meta"].get("login") and ("post", n) not in self.same}
        for number, user in self.site.users.items():
            source = f"user:{number}"
            item = self.items[source] = Item(source, "user", plain(user["name"]), user["meta"].get("_fixture_key", ""))
            if number in pages:
                self.same["user", number] = ("post", pages[number])
                self.targets["user", number] = self.targets["post", pages[number]]
            elif user["name"] in NOT_PEOPLE:
                item.note("adapted", "USER-01", "post_author", f"Not a person. Its {user['posts']} posts have no author now.")
            elif user["posts"] == 0:
                item.outcome = "excluded"
                item.note("excluded", "USER-01", "", "It has written nothing.")
            else:
                item.note("adapted", "USER-01", "post_author", "There is no page about them, so the entry has a name and nothing else.")
                self.take("user", number, "teamMember", slugify(item.title))
                item.entry = {
                    "id": self.entry_id("user", number), "kind": "entry", "type": "teamMember", "slug": self.targets["user", number][1],
                    "body": {"_name": item.title, "path": {tag: self.site.path_of({"url": url}) for tag, url in user["pages"].items()}, "fullName": item.title},
                }

    def convert(self, kind: str, record: dict[str, Any], handler: Any) -> None:
        item = self.item(kind, record)
        status = record.get("status", "publish")
        if status == "trash":
            item.outcome = "excluded"
            item.note("excluded", "STATE-03", "post_status", "It is in the trash.")
            return
        if (kind, record["id"]) in self.languages.unfinished:
            first = self.site.posts[self.languages.unfinished[kind, record["id"]][1]]
            item.outcome = "reported"
            item.note("reported", "I18N-01", "post_status", f"It is “{plain(first['title'])}” in {self.languages.of(kind, record)}, and it is not published. That one is out, so it was left behind. Put the words in its entry, on a branch, when they are ready.")
            return
        if is_waiting(record):
            self.wait(item, record)
        elif not is_public(record):
            # The status of a page with a password is publish, so this cannot ask that alone.
            item.outcome = "reported"
            item.note("reported", "STATE-02", "post_status", "It is not public, so it was left behind. A person decides.")
            return
        fields = Fields(self.site, record)
        self.language = self.languages.of(kind, record)
        body = handler(item, record, fields)
        self.language = self.site.language
        if old := fields.raw("_wp_old_slug"):
            item.note("adapted", "URL-03", "_wp_old_slug", f"Its address used to end in {old}. That one redirects.")
        for count, where, why in (
            (record.get("autosaves"), "the autosave", "Words that somebody typed and never published."),
            (record.get("revisions", 0) - record.get("autosaves", 0), "the revisions", "What it used to say. Keep the WordPress backup for that."),
        ):
            if count:
                item.note("excluded", "STATE-03", where, why)
        self.note_slug(item, record)
        for key in fields.left():
            if key.startswith("_yoast"):
                item.note("excluded", "SEO-03", key, "A setting of the SEO plugin, with no field here.")
            elif key.startswith("_"):
                item.note("excluded", "ACF-05", key, "A plugin's note to itself.")
            else:
                item.note("excluded", "ACF-09", key, "No definition on the site answers to it, so nothing shows it.")
        for key in record["damaged"]:
            item.note("reported", "DATA-01", key, "It will not unserialize. Repair it in WordPress.")
        type_slug, slug = self.type_and_slug(kind, record["id"])
        item.entry = {
            "id": self.entry_id(kind, record["id"]), "kind": "entry", "type": type_slug, "slug": slug,
            "body": {k: v for k, v in body.items() if v is not None and v != [] and v != ""},
        }

    def type_and_slug(self, kind: str, number: int) -> tuple[str, str]:
        return self.targets.get((kind, number)) or self.unpublished[kind, number]

    def wait(self, item: Item, post: dict[str, Any]) -> None:
        """
        What is not published goes on a branch of its own, and its status is the branch's name. The
        branch is merged when it is ready, which is what publishing it was.
        """
        while ("post", post["id"]) in self.languages.leader:
            # A translation waits where the one it translates does.
            post = self.site.posts[self.languages.leader["post", post["id"]][1]]
        slug = self.unpublished["post", post["id"]][1]
        if post["status"] == "future":
            item.branch = f"scheduled/{post['date'][:10]}-{slug}"
            item.note("adapted", "STATE-01", "post_status", f"It was to appear by itself on {post['date'][:16]}. Coho has no timer, so it waits on {item.branch} for somebody to merge it.")
        else:
            item.branch = f"{post['status']}/{slug}"
            item.note("adapted", "STATE-01", "post_status", f"It is not published, so it waits on {item.branch}.")
            if re.match(r"/\d{4}/", self.site.path_of(post)):
                item.note("adapted", "STATE-01", "the address", "The month in it is the draft's. WordPress would use the one it is published in, so look at path before you merge it.")

    def when(self, item: Item, post: dict[str, Any]) -> str:
        """A date in UTC. A draft has only the site's own time, because WordPress sets the other when it is published."""
        if not post["date_gmt"].startswith("0000"):
            return post["date_gmt"].replace(" ", "T") + "Z"
        item.note("adapted", "STATE-04", "post_date_gmt", "It has none until it is published. This is the date on the draft, so change it before you merge.")
        # An offset, such as +02:00, is what a site has when nobody chose a city.
        zone = self.site.info["time_zone"]
        local = datetime.fromisoformat(post["date"] + zone) if zone[0] in "+-" else datetime.fromisoformat(post["date"]).replace(tzinfo=ZoneInfo(zone))
        return local.astimezone(timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")

    def category(self, item: Item, term: dict[str, Any], f: Fields) -> dict[str, Any]:
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(term)),
            "name": self.words(item.title),
            "description": self.words(plain(term["description"])),
            "parent": self.link(item, "term", Ref("parent", term["parent"]) if term["parent"] else None),
            "color": f.values.get("color"),
            "icon": self.file(item, f.values.get("icon"), "image/"),
        }

    def tag(self, item: Item, term: dict[str, Any], f: Fields) -> dict[str, Any]:
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(term)),
            "name": item.title,
            "description": plain(term["description"]),
        }

    def shared_section(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        """A block used on many pages. It stays one thing, and the pages point at it."""
        return {"_name": item.title, "title": self.words(item.title), "body": self.words(self.bodies.article(item, post))}

    def page(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        if is_built(post):
            f.raw("_elementor_data")
        template = f.raw("_wp_page_template")
        if template and template != "default":
            item.note("excluded", "TYPE-03", "_wp_page_template", f"It was drawn with {template}. How a page is drawn is the new site's to say.")
        if self.site.is_the("posts_page", post):
            item.note("excluded", "BODY-07", "body", "WordPress lists the posts here, and has never shown this body.")
            sections = [row("sections", 0, "contentList", contentType="blogPost")]
        else:
            sections = self.bodies.sections(item, post)
        return {
            "_name": item.title or first_words(post) or f"No title ({post['id']})",
            "path": self.words(self.site.path_of(post)),
            "title": self.title(item, post),
            "parent": self.link(item, "post", Ref("post_parent", post["parent"]) if post["parent"] else None),
            "sortOrder": post["order"],
            "image": self.file(item, self.thumbnail(post), "image/"),
            "sections": sections,
        } | self.seo(item, f)

    def blog_post(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        summary = plain(post["excerpt"])
        if not summary and (summary := before_more(post) or ""):
            item.note("adapted", "BODY-09", "<!--more-->", "What came before it is the summary now, and is still in the body.")
        tags = post["terms"].get("post_tag", [])
        for t in tags:
            if ("term", t) in self.same:
                kept = self.same["term", t][1]
                both = " It had both." if kept in tags else ""
                item.note("adapted", "TAX-01", "tags", f"{self.site.terms[t]['name']!r} is {self.site.terms[kept]['name']!r} now.{both}")
        chosen = [t for t in post["terms"].get("category", []) if ("term", t) in self.targets]
        return {
            "_name": item.title or first_words(post) or f"No title ({post['id']})",
            "path": self.words(self.site.path_of(post)),
            "title": self.title(item, post),
            "summary": self.words(summary),
            "body": self.words(self.bodies.article(item, post)),
            "layout": "standard",
            "publishedAt": self.when(item, post),
            "author": self.entry_id("user", post["author"]) if ("user", post["author"]) in self.targets else None,
            "categories": self.links(item, "categories", "term", [Ref(f"category[{i}]", t) for i, t in enumerate(chosen)]),
            "tags": self.links(item, "tags", "term", [Ref(f"post_tag[{i}]", t) for i, t in enumerate(tags)]),
            "featured": post["id"] in self.site.info["sticky"] or None,
            "image": self.file(item, self.thumbnail(post), "image/"),
        } | self.seo(item, f)

    def title(self, item: Item, post: dict[str, Any]) -> dict[str, str] | None:
        title = item.title
        if not title:
            title = first_words(post)
            item.note("adapted", "TYPE-01", "title", "It had none, so it has its own first words.")
        most = self.most("title", TYPE_OF[post["type"]])
        if len(title) > most:
            item.note("reported", "TYPE-01", "title", f"{len(title)} characters, and the field takes {most}. It was cut short, and the whole of it is its internal name.")
            title = title[:most].rpartition(" ")[0].rstrip(" ,;:") + "…"
        return self.words(title)

    def seo(self, item: Item, f: Fields) -> dict[str, Any]:
        """What somebody wrote for a search engine. What a template made, the new site makes for itself."""
        out: dict[str, Any] = {}
        for key, name in (("_yoast_wpseo_title", "seoTitle"), ("_yoast_wpseo_metadesc", "seoDescription")):
            text = plain(f.raw(key) or "")
            words = re.sub(r"(\s*%%\w+%%)+\s*$", "", text)
            if words != text:
                item.note("adapted", "SEO-02", key, "Its ending came from a template, for the site's name. The new site adds its own.")
            most = self.most(name, "seo")
            if len(words) > most:
                item.note("reported", "SEO-01", key, f"{len(words)} characters, and the field takes {most}. Left empty. It said: {words}")
            elif "%%" in words:
                item.note("reported", "SEO-02", key, f"Part of a template is in the middle of it. Left empty. It said: {words}")
            else:
                out[name] = self.words(words)
        if canonical := f.raw("_yoast_wpseo_canonical"):
            item.note("reported", "SEO-03", "_yoast_wpseo_canonical", f"It tells search engines to read {canonical} in its place. There is no field for that.")
        if f.raw("_yoast_wpseo_meta-robots-noindex") == "1":
            out["noIndex"] = True
        return out

    def team_member(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        if f["login"]:
            item.note("excluded", "USER-01", "login", "Says which login is this person. It matches authors to people, and is not content.")
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(post)),
            "fullName": item.title,
            "title": self.words(f["job_title"]),
            "disciplines": f["disciplines"],
            "bio": self.words(self.bodies.article(item, post)),
            "yearsExperience": f["years_experience"],
            "photo": self.file(item, self.thumbnail(post), "image/"),
        }

    def office(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(post)),
            "title": self.words(item.title),
            "body": self.words(self.bodies.article(item, post)),
            "headOffice": f["is_head_office"],
            "phone": f["phone"],
            "address": self.address("address", f["address"]),
            "postalAddress": self.address("postalAddress", f["postal_address"]),
            "image": self.file(item, self.thumbnail(post), "image/"),
        }

    def address(self, name: str, group: dict[str, Any] | None) -> list[dict[str, Any]]:
        """A group is one of something. Here that is a repeater that takes one item."""
        return [row(name, 0, "address", **group)] if group else []

    def project(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        hero, thumbnail = f["hero_image"], self.thumbnail(post)
        if hero and thumbnail and hero.id != thumbnail.id:
            item.note("adapted", "ACF-04", "_thumbnail_id", "The hero image is the one kept. The featured image is another.")
        stages = [self.site.terms[i]["slug"] for i in post["terms"].get("project_stage", [])]
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(post)),
            "title": self.words(item.title),
            "summary": self.words(plain(post["excerpt"])),
            "body": self.words(self.bodies.article(item, post)),
            "reference": f["reference"],
            "stage": stages[0] if stages else None,
            "featured": f["featured"],
            "startedAt": f["started_on"],
            "finishedAt": f["finished_on"],
            "publishedAt": self.when(item, post),
            "contractValue": f["contract_value"],
            "sortOrder": post["order"],
            "office": self.link(item, "post", f["office"]),
            "team": self.links(item, "team", "post", f["team"]),
            "sectors": self.links(item, "sectors", "term", [Ref(f"sector[{i}]", t) for i, t in enumerate(post["terms"].get("sector", []))]),
            "relatedProjects": self.links(item, "relatedProjects", "post", f["related_projects"]),
            "image": self.file(item, hero or thumbnail, "image/"),
            "drawing": self.file(item, f["drawing"], "application/pdf"),
            "photos": [a for a in (self.file(item, ref, "image/") for ref in f["photos"]) if a],
            "milestones": [
                row("milestones", i, "milestone", date=m["date"], title=self.words(m["title"]), done=m["done"])
                for i, m in enumerate(f["milestones"])
            ],
            "phases": [self.phase(item, i, p) for i, p in enumerate(f["phases"])],
            "sections": [self.section(item, i, layout, values) for i, (layout, values) in enumerate(f["sections"])],
        }

    def phase(self, item: Item, i: int, phase: dict[str, Any]) -> dict[str, Any]:
        """Three lists, one inside another. Coho takes five."""
        return row("phases", i, "phase", name=self.words(phase["name"]), tasks=[
            row("tasks", j, "task", name=self.words(task["name"]), deliverables=[
                row("deliverables", k, "deliverable", name=self.words(d["name"]), file=self.file(item, d["file"], ("application/pdf", "image/")))
                for k, d in enumerate(task["deliverables"])
            ])
            for j, task in enumerate(phase["tasks"])
        ])

    def section(self, item: Item, i: int, layout: str, v: dict[str, Any]) -> dict[str, Any]:
        """A layout is a component, and the order they are in is the order of the list."""
        if layout == "text":
            return row("sections", i, "richText", body=self.words(self.markdown(item, v["body"])))
        if layout == "quote":
            return row("sections", i, "pullQuote", words=self.words(v["words"]), attribution=self.words(v["who"]))
        if layout == "photo_strip":
            return row("sections", i, "imageGallery", images=[a for a in (self.file(item, ref, "image/") for ref in v["photos"]) if a])
        if layout == "call_to_action":
            link = v["link"] or {}
            return row(
                "sections", i, "callToAction", heading=self.words(v["heading"]), text=self.words(v["text"]),
                linkLabel=self.words(plain(link.get("title", ""))),
                linkUrl=self.words(self.address_of(item, f"sections_{i}_link", link["url"])) if link.get("url") else None,
            )
        raise ValueError(f"no component for the layout {layout}")

    # VALUES
    # VALUES
    # VALUES

    def words(self, text: str | None) -> dict[str, str] | None:
        """A localized value, in the language of the item being converted."""
        return {self.language: text} if text else None

    def markdown(self, item: Item, rich: Rich | None) -> str:
        return self.bodies.markdown(item, rich.html, rich.where) if rich else ""

    def address_of(self, item: Item, where: str, url: str) -> str | None:
        """
        A link to the site itself loses the site: the path is what survives the move. A link to
        a file becomes the asset, and a link to a file that did not move becomes nothing.
        """
        url = html.unescape(url)
        parts = urlsplit(url)
        if parts.scheme not in ("", "http", "https") or not self.site.is_here(url):
            return url
        if parts.path.startswith(self.site.uploads):
            number = self.site.file_at(url)
            if number is None:
                item.note("reported", "MEDIA-05", where, f"It links to {parts.path}, which is not in the media library.")
                return None
            media = self.stored(item, Ref(where, number), "")
            return f"asset:{media.asset['slug']}" if media else None
        path = parts.path or "/"
        number = parse_qs(parts.query).get("p") or parse_qs(parts.query).get("page_id")
        if number and int(number[0]) in self.site.posts:
            path = self.site.path_of(self.site.posts[int(number[0])])
            self.by_number[parts.query] = int(number[0])
        if path not in self.site.paths:
            item.note("reported", "URL-02", where, f"It links to {path}, which nobody can open.")
        return path + (f"#{parts.fragment}" if parts.fragment else "")

    def most(self, name: str, type_slug: str) -> int:
        return next(f for f in self.model[type_slug]["fields"] if f["id"] == name)["max"]

    def section_of(self, index: int, component: str, values: dict[str, Any]) -> dict[str, Any]:
        """A section from a body."""
        return self.part("sections", index, component, values)

    def part(self, repeater: str, index: int, component: str, values: dict[str, Any]) -> dict[str, Any]:
        """An item of a repeater. The model says which of its values are words in a language."""
        localized = {f["id"] for f in self.model[component]["fields"] if f.get("localized")}
        return row(repeater, index, component, **{k: self.words(v) if k in localized else v for k, v in values.items()})

    def link(self, item: Item, kind: str, ref: Ref | None) -> str | None:
        if ref is None:
            return None
        if (kind, ref.id) in self.targets:
            return self.entry_id(kind, ref.id)
        there = (self.site.posts if kind == "post" else self.site.terms).get(ref.id)
        why = f"It points to “{plain(there['title'])}”, which is not public ({there['status']})." if there else f"It points to {kind} {ref.id}, which is gone."
        item.note("reported", "ACF-03", ref.where, why)
        return None

    def links(self, item: Item, name: str, kind: str, refs: list[Ref]) -> list[str]:
        """Every link that still goes somewhere, up to as many as the field takes."""
        good = list({one: (ref, one) for ref in reversed(refs) if (one := self.link(item, kind, ref))}.values())[::-1]
        most = next(f for f in self.model[self.type_and_slug(*tuple_of(item))[0]]["fields"] if f["id"] == name).get("max", len(good))
        if len(good) > most:
            where = good[0][0].where.split("[")[0]
            records = self.site.posts if kind == "post" else self.site.terms
            over = ", ".join(f"“{plain(records[ref.id].get('title') or records[ref.id]['name'])}”" for ref, _ in good[most:])
            item.note("reported", "ACF-03", where, f"{len(good)} where the field takes {most}. Left off: {over}.")
        return [one for _, one in good[:most]]

    def thumbnail(self, post: dict[str, Any]) -> Ref | None:
        number = post["meta"].get("_thumbnail_id")
        return Ref("_thumbnail_id", int(number)) if number else None

    def file(self, item: Item, ref: Ref | None, accept: str | tuple[str, ...]) -> str | None:
        """The ID of the asset that a file became, for a field."""
        media = self.stored(item, ref, accept) if ref else None
        if not media:
            return None
        if self.asset_ids is None:
            return f"asset:{media.asset['slug']}"
        # A file that only a draft uses is on the draft's branch, so it is missing while another is loaded.
        return self.asset_ids[ref.id] if not item.branch else self.asset_ids.get(ref.id, "")

    def stored(self, item: Item, ref: Ref, accept: str | tuple[str, ...]) -> Item | None:
        """The file as an asset, or nothing and a note. Only a file that something uses is uploaded."""
        found = self.site.attachments.get(ref.id)
        if not found:
            item.note("reported", "MEDIA-05", ref.where, f"It points to file {ref.id}, which is gone.")
            return None
        media = self.item("attachment", found)
        if media.asset is None and not media.notes:
            media.branch = item.branch
            self.keep(media, found)
        item.files.add(ref.id)
        if not item.branch:
            media.branch = ""
        name = Path(found["original"]).name
        if media.asset is None:
            item.note("reported", media.notes[0]["pattern"], ref.where, f"{name}: {media.notes[0]['why']}")
            return None
        # An icon stands beside the name it is for, so a reader who cannot see it misses nothing.
        if found["media_type"].startswith("image/") and not plain(found["alt"]) and ref.where != "icon" and not any(n["where"] == "alt" for n in media.notes):
            media.note("reported", "MEDIA-03", "alt", "It has no alternative text, and it is more than decoration here.")
        if not found["media_type"].startswith(accept):
            item.note("reported", "MEDIA-04", ref.where, f"{name} is {found['media_type']}, which this field does not take.")
            return None
        return media

    def keep(self, media: Item, found: dict[str, Any]) -> None:
        if found["parent_status"] == "private" or found["parent_has_password"]:
            media.note("reported", "MEDIA-05", "", "It belongs to a page that is not public. An asset is public to anybody with its address.")
        elif found["sha256"] is None:
            media.note("reported", "MEDIA-05", "", "The file is not on the disk.")
        elif found["media_type"] not in ASSET_TYPES:
            media.note("reported", "MEDIA-04", "", f"Coho does not keep {WORDS_FOR.get(found['media_type'], found['media_type'])}. Put it somewhere else, and link to it.")
        else:
            path = Path(found["original"])
            alt = plain(found["alt"])
            media.asset = {
                "file": found["original"], "sha256": found["sha256"], "title": plain(found["title"]) or None, "alt": alt or None,
                "slug": self.slug_for(media.source, f"{slugify(path.stem) or 'file'}-{found['id']}", "asset", found["id"]),
            }
            if re.fullmatch(r"(DSC|IMG|DSCN|P|PXL)[_-]?\d+", alt, re.I) or alt in (path.name, path.stem):
                media.asset["alt"] = None
                media.note("reported", "MEDIA-03", "alt", f"Its alternative text was “{alt}”, which is a file name. Left empty, for somebody who can see it.")
            same = sum(Path(a["original"]).name == path.name for a in self.site.attachments.values())
            if same > 1:
                media.note("adapted", "MEDIA-02", "the file name", f"{same} files are called {path.name}, so its slug has its number in it.")

    # CHECKS
    # CHECKS
    # CHECKS

    def check(self) -> None:
        """What Coho would refuse, said here with the item's name, and what it would not notice."""
        problems: list[str] = []
        paths: dict[str, str] = {}
        for item in self.items.values():
            if not item.entry:
                continue
            refused = refusals(self.model, item.entry["type"], item.entry["body"])
            if refused and item.branch:
                # Somebody stopped halfway. That is what a draft is, and not a mistake in here.
                item.entry, item.branch, item.outcome = None, "", "reported"
                item.note("reported", "STATE-01", "post_status", f"There is not enough of it to load: {', '.join(refused)}. It was left behind.")
                continue
            problems += [f"{item.source} ({item.title}): {p}" for p in refused]
            problems += [f"{item.source} ({item.title}): {p}" for p in self.leftovers(item.entry["body"])]
            for path in item.entry["body"].get("path", {}).values() if not item.branch else []:
                if path in paths:
                    problems.append(f"{item.source} and {paths[path]} both have the path {path}")
                paths[path] = item.source
        if problems:
            raise SystemExit("Not converted:\n  " + "\n  ".join(problems))

    def leftovers(self, body: dict[str, Any]) -> list[str]:
        """What must never get through, whatever a rule above forgot."""
        never = {
            "the site's own address": re.escape(self.site.host), "an uploads address": "wp-content/uploads",
            "a block's comment": "<!-- /?wp:", "an HTML entity": r"&(amp|lt|gt|quot|nbsp|#\d+|#x[0-9a-fA-F]+);",
        }
        return [f"{what} is still in {text[:80]!r}" for what, pattern in never.items() for text in strings(body) if re.search(pattern, text)]


def is_public(record: dict[str, Any]) -> bool:
    return record.get("status", "publish") == "publish" and not record.get("has_password")


def is_waiting(record: dict[str, Any]) -> bool:
    """Whether somebody means to publish it: a draft, one to be approved, or one with a day set."""
    return record.get("status") in ("draft", "pending", "future") and not record.get("has_password")


def later(record: dict[str, Any]) -> str | None:
    """What this does not handle yet, by name. The report counts it, and nothing pretends it moved."""
    # A page is made of parts, and so is an Elementor page. A post here is one body, and it is not.
    return f"Elementor {record['type']}" if is_built(record) and record["type"] != "page" else None


def first_words(post: dict[str, Any]) -> str:
    if not post["blocks"]:
        return ""
    return re.split(r"(?<=[.!?])\s", to_text(post["blocks"][0]["html"]))[0].rstrip(".")


def hyphens(type_slug: str) -> str:
    return re.sub(r"(?=[A-Z])", "-", type_slug).lower()


def strings(value: Any) -> list[str]:
    if isinstance(value, (dict, list)):
        return [s for v in (value.values() if isinstance(value, dict) else value) for s in strings(v)]
    return [value] if isinstance(value, str) else []


def tuple_of(item: Item) -> tuple[str, int]:
    kind, number = item.source.split(":")
    return kind, int(number)


def row(repeater: str, index: int, component: str, /, **values: Any) -> dict[str, Any]:
    """
    An item in a repeater, with an ID made from its place. Without one Coho would make a new
    ID on every load, and no second load would ever be a quiet one.
    """
    return {"_id": f"{repeater}-{index}", "_type": component} | {k: v for k, v in values.items() if v is not None and v != []}


def refusals(model: dict[str, dict[str, Any]], type_slug: str, body: dict[str, Any], at: str = "") -> list[str]:
    """The rules in types/ that a body breaks."""
    definition = model[type_slug]
    fields = {f["id"]: f for t in definition.get("traits", []) for f in model[t]["fields"]} | {f["id"]: f for f in definition["fields"]}
    out = [f"{at}{name} is not a field of {type_slug}" for name in body if name not in fields and not name.startswith("_")]
    for name, f in fields.items():
        value = body.get(name)
        if value is None:
            if f.get("required"):
                out.append(f"{at}{name} is required")
            continue
        most, least = f.get("max"), f.get("min")
        if f["type"] in ("text", "longText"):
            for text in value.values() if f.get("localized") else [value]:
                if most and len(text) > most:
                    out.append(f"{at}{name} is {len(text)} characters, and takes {most}")
        elif f["type"] in ("choice", "multichoice"):
            for one in value if f["type"] == "multichoice" else [value]:
                if one not in f["values"]:
                    out.append(f"{at}{name} does not take {one!r}")
        elif f["type"] == "repeater":
            for i, inner in enumerate(value):
                if inner["_type"] not in f["of"]:
                    out.append(f"{at}{name} does not take a {inner['_type']}")
                out += refusals(model, inner["_type"], inner, f"{at}{name}[{i}].")
        elif f["type"] in ("number", "integer") and least is not None and value < least:
            out.append(f"{at}{name} is {value}, and takes {least} or more")
        if isinstance(value, list) and most and len(value) > most:
            out.append(f"{at}{name} has {len(value)}, and takes {most}")
    return out
