"""
What each thing in WordPress becomes in Coho. One function a type, to be read and changed.

It is a pure function of what was extracted: no network, no clock, and nothing random, so
the same site gives the same entries, and a second load writes nothing.
"""

from __future__ import annotations

import json
import re
import unicodedata
import uuid
from dataclasses import dataclass, field
from pathlib import Path
from typing import Any
from urllib.parse import parse_qs, urlsplit

from markdown import to_markdown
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

# The blocks whose HTML is words, and so is Markdown.
TEXT_BLOCKS = {"classic", "core/paragraph", "core/heading", "core/list"}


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
        # One space for every slug on a branch: types, entries, and assets.
        self.slugs: dict[str, str] = {slug: "a type" for slug in self.model}
        for source, kept in self.ledger.items():
            if kept.get("slug"):
                self.slugs[kept["slug"]] = source

    def run(self) -> list[Item]:
        self.claim()
        for term in self.site.terms.values():
            if term["type"] == "sector":
                self.convert("term", term, self.category)
            elif term["type"] == "project_stage":
                item = self.item("term", term)
                item.note("adapted", "TAX-03", "", "A fixed list, so it is a choice on the project and not an entry.")
        for post in self.site.posts.values():
            handler = {"team_member": self.team_member, "office": self.office, "project": self.project}.get(post["type"])
            if handler:
                self.convert("post", post, handler)
        self.name_them_apart()
        self.check()
        for item in self.items.values():
            item.settle()
        return list(self.items.values())

    # NAMES
    # NAMES
    # NAMES

    def entry_id(self, kind: str, number: int) -> str:
        return str(uuid.uuid5(NAMESPACE, f"wp:{self.site.host}:{kind}:{number}"))

    def slug_for(self, source: str, wanted: str, type_slug: str, number: int) -> str:
        """The WordPress slug if it is free, or the first name after it that is. Kept once given."""
        kept = self.ledger.get(source, {}).get("slug")
        if kept:
            return kept
        for candidate in (wanted, f"{wanted}-{slugify(type_slug)}", f"{wanted}-{number}"):
            if candidate and self.slugs.setdefault(candidate, source) == source:
                return candidate
        raise ValueError(f"no slug is free for {source}")

    def claim(self) -> None:
        """Slugs first, for everything, so that a link can be made to an item not yet converted."""
        types = {"sector": "category", "team_member": "teamMember", "office": "office", "project": "project"}
        self.targets: dict[tuple[str, int], tuple[str, str]] = {}
        for kind, records in (("post", self.site.posts), ("term", self.site.terms)):
            for number, record in records.items():
                type_slug = types.get(record["type"])
                if type_slug and record.get("status", "publish") == "publish" and not record.get("has_password"):
                    slug = self.slug_for(f"{kind}:{number}", slugify(record["slug"]), type_slug, number)
                    self.targets[kind, number] = (type_slug, slug)

    def name_them_apart(self) -> None:
        """An internal name is unique within its type. Every holder of a repeated one gets its number."""
        holders: dict[tuple[str, str], list[Item]] = {}
        for item in self.items.values():
            if item.entry:
                holders.setdefault((item.entry["type"], item.entry["body"]["_name"].lower()), []).append(item)
        for items in holders.values():
            for item in items if len(items) > 1 else []:
                item.entry["body"]["_name"] += f" (#{item.source.split(':')[1]})"
                item.note("adapted", "TYPE-01", "post_title", "Another item has this title, so its internal name has its number after it.")

    # ITEMS
    # ITEMS
    # ITEMS

    def item(self, kind: str, record: dict[str, Any]) -> Item:
        source = f"{kind}:{record['id']}"
        if source not in self.items:
            title = plain(record.get("title") or record.get("name") or "")
            self.items[source] = Item(source, record.get("type", kind), title, record["meta"].get("_fixture_key", ""))
        return self.items[source]

    def convert(self, kind: str, record: dict[str, Any], handler: Any) -> None:
        item = self.item(kind, record)
        status = record.get("status", "publish")
        if status == "trash":
            item.outcome = "excluded"
            item.note("excluded", "STATE-03", "post_status", "It is in the trash.")
            return
        if status == "private" or record.get("has_password"):
            item.outcome = "excluded"
            item.note("excluded", "STATE-02", "post_status", "It is not public. A person decides.")
            return
        if status != "publish":
            item.outcome = "reported"
            item.note("reported", "STATE-01", "post_status", f"It is {status}, which this does not load yet.")
            return
        fields = Fields(self.site, record)
        body = handler(item, record, fields)
        for key in fields.left():
            if key.startswith("_"):
                item.note("excluded", "ACF-05", key, "A plugin's note to itself.")
            else:
                item.note("excluded", "ACF-09", key, "No definition on the site answers to it, so nothing shows it.")
        for key in record["damaged"]:
            item.note("reported", "DATA-01", key, "It will not unserialize. Repair it in WordPress.")
        type_slug, slug = self.targets[kind, record["id"]]
        item.entry = {
            "id": self.entry_id(kind, record["id"]), "kind": "entry", "type": type_slug, "slug": slug,
            "body": {k: v for k, v in body.items() if v is not None and v != [] and v != ""},
        }

    def category(self, item: Item, term: dict[str, Any], f: Fields) -> dict[str, Any]:
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(term)),
            "name": self.words(item.title),
            "description": self.words(plain(term["description"])),
            "parent": self.link(item, "term", Ref("parent", term["parent"]) if term["parent"] else None),
            "color": f["color"],
            "icon": self.file(item, f["icon"], "image/"),
        }

    def team_member(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        if f["login"]:
            item.note("excluded", "USER-01", "login", "Says which login is this person. It matches authors to people, and is not content.")
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(post)),
            "fullName": item.title,
            "title": self.words(f["job_title"]),
            "disciplines": f["disciplines"],
            "bio": self.words(self.body(item, post)),
            "yearsExperience": f["years_experience"],
            "photo": self.file(item, self.thumbnail(post), "image/"),
        }

    def office(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        return {
            "_name": item.title,
            "path": self.words(self.site.path_of(post)),
            "title": self.words(item.title),
            "body": self.words(self.body(item, post)),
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
            "body": self.words(self.body(item, post)),
            "reference": f["reference"],
            "stage": stages[0] if stages else None,
            "featured": f["featured"],
            "startedAt": f["started_on"],
            "finishedAt": f["finished_on"],
            "publishedAt": post["date_gmt"].replace(" ", "T") + "Z",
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
        """A localized value. One language for now, and adding one changes nothing here."""
        return {self.site.language: text} if text else None

    def body(self, item: Item, post: dict[str, Any]) -> str:
        parts = []
        for block in post["blocks"]:
            if block["name"] not in TEXT_BLOCKS:
                item.note("reported", "BODY-02", block["name"], "No rule for this block yet. Its words were kept.")
            parts.append(self.markdown(item, Rich("post_content", block["html"])))
        return "\n\n".join(p for p in parts if p)

    def markdown(self, item: Item, rich: Rich | None) -> str:
        if not rich:
            return ""
        text, unknown = to_markdown(rich.html, lambda url: self.address_of(item, rich.where, url))
        for tag in unknown:
            item.note("reported", "BODY-02", rich.where, f"<{tag}> has no Markdown. Its words were kept.")
        return text

    def address_of(self, item: Item, where: str, url: str) -> str:
        """A link to the site itself loses the site: the path is what survives the move."""
        parts = urlsplit(url)
        if parts.netloc and parts.netloc != self.site.host or parts.scheme not in ("", "http", "https"):
            return url
        path = parts.path or "/"
        number = parse_qs(parts.query).get("p")
        if number and int(number[0]) in self.site.posts:
            path = self.site.path_of(self.site.posts[int(number[0])])
        if path not in self.site.paths:
            item.note("reported", "URL-02", where, f"It links to {path}, which nobody can open.")
        return path + (f"#{parts.fragment}" if parts.fragment else "")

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
        good = [(ref, one) for ref in refs if (one := self.link(item, kind, ref))]
        most = next(f for f in self.model[self.targets[tuple_of(item)][0]]["fields"] if f["id"] == name).get("max", len(good))
        if len(good) > most:
            where = good[0][0].where.split("[")[0]
            over = ", ".join(f"“{plain(self.site.posts[ref.id]['title'])}”" for ref, _ in good[most:])
            item.note("reported", "ACF-03", where, f"{len(good)} where the field takes {most}. Left off: {over}.")
        return [one for _, one in good[:most]]

    def thumbnail(self, post: dict[str, Any]) -> Ref | None:
        number = post["meta"].get("_thumbnail_id")
        return Ref("_thumbnail_id", int(number)) if number else None

    def file(self, item: Item, ref: Ref | None, accept: str | tuple[str, ...]) -> str | None:
        """The asset a file became, or nothing and a note. Only a file that something uses is uploaded."""
        if ref is None:
            return None
        found = self.site.attachments.get(ref.id)
        if not found:
            item.note("reported", "MEDIA-05", ref.where, f"It points to file {ref.id}, which is gone.")
            return None
        media = self.item("attachment", found)
        if media.asset is None and not media.notes:
            if found["parent_status"] == "private" or found["parent_has_password"]:
                media.note("reported", "MEDIA-05", "", "It belongs to a page that is not public. An asset is public to anybody with its address.")
            elif found["sha256"] is None:
                media.note("reported", "MEDIA-05", "", "The file is not on the disk.")
            elif found["media_type"] not in ASSET_TYPES:
                media.note("reported", "MEDIA-04", "", f"Coho does not keep {found['media_type']}. Put it somewhere else, and link to it.")
            else:
                name = slugify(Path(found["file"]).stem) or "file"
                media.asset = {
                    "file": found["file"], "sha256": found["sha256"], "title": plain(found["title"]) or None, "alt": plain(found["alt"]) or None,
                    "slug": self.slug_for(media.source, f"{name}-{ref.id}", "asset", ref.id),
                }
                same = sum(Path(a["file"]).name == Path(found["file"]).name for a in self.site.attachments.values())
                if same > 1:
                    media.note("adapted", "MEDIA-02", "the file name", f"{same} files are called {Path(found['file']).name}, so its slug has its number in it.")
        name = Path(found["file"]).name
        if media.asset is None:
            item.note("reported", media.notes[0]["pattern"], ref.where, f"{name}: {media.notes[0]['why']}")
            return None
        if not found["media_type"].startswith(accept):
            item.note("reported", "MEDIA-04", ref.where, f"{name} is {found['media_type']}, which this field does not take.")
            return None
        if self.asset_ids is None:
            return f"asset:{media.asset['slug']}"
        return self.asset_ids[ref.id]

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
            problems += [f"{item.source} ({item.title}): {p}" for p in refusals(self.model, item.entry["type"], item.entry["body"])]
            problems += [f"{item.source} ({item.title}): {p}" for p in self.leftovers(item.entry["body"])]
            for path in item.entry["body"]["path"].values():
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
