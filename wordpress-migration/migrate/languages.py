"""
Translations, which are items of their own in WordPress and are one entry in Coho.

The extractor writes on each item what it is written in, and the number of each version of it.
One version leads: the one in the site's own language, or the oldest if there is none in it. The
entry has its ID, its slug, and every value that has no language, such as a date or a picture.
The others are converted as if they were alone, and then their words are put into that entry.

What the versions say differently, in a field that has only one value, cannot all be kept. It is
in the report, and the leader's is the one that stays.
"""

from __future__ import annotations

import json
import re
from typing import TYPE_CHECKING, Any

from source import Site

if TYPE_CHECKING:
    from convert import Converter, Item

Key = tuple[str, int]

# Fields where nobody chose for the versions to differ: it is when, and by whom, one was typed.
# A reader sees the leader's.
TYPED = {
    "publishedAt": "It has a date of its own, {theirs}, and an entry has one.",
    "author": "It was written by {theirs}, and an entry has one author.",
    "sortOrder": "It had a place of its own in the order, {theirs}, and an entry has one.",
}


class Languages:
    def __init__(self, converter: Converter) -> None:
        self.converter = converter
        self.site: Site = converter.site
        # Each version that is put into another's entry, and whose.
        self.leader: dict[Key, Key] = {}
        # Each version that is not finished, though the one it translates is out.
        self.unfinished: dict[Key, Key] = {}
        # What the plugin does not know the language of: a form has the language of the page it is on.
        self.spoken: dict[Key, str] = {}

    def of(self, kind: str, record: dict[str, Any]) -> str:
        return self.spoken.get((kind, record["id"])) or record.get("language") or self.site.language

    # WHO TRANSLATES WHOM
    # WHO TRANSLATES WHOM
    # WHO TRANSLATES WHOM

    def pair_up(self) -> None:
        from convert import TYPE_OF, is_public, is_waiting, later

        for kind, records in (("term", self.site.terms), ("post", self.site.posts)):
            for number, record in records.items():
                versions = record.get("translations") or {}
                # Once for each group: when it is the turn of the first of them.
                if record["type"] not in TYPE_OF or len(versions) < 2 or number != min(versions.values()):
                    continue
                there = {tag: records[n] for tag, n in versions.items() if n in records and not later(records[n])}
                out = {tag: r for tag, r in there.items() if is_public(r)}
                ready = out or {tag: r for tag, r in there.items() if is_waiting(r)}
                if not ready:
                    continue
                first = ready.get(self.site.language) or min(ready.values(), key=lambda r: r["id"])
                for one in there.values():
                    if one in ready.values() and one is not first:
                        self.leader[kind, one["id"]] = kind, first["id"]
                    elif one not in ready.values() and is_waiting(one):
                        self.unfinished[kind, one["id"]] = kind, first["id"]
        self.pair_forms()
        self.converter.same |= self.leader

    def pair_forms(self) -> None:
        """
        A form belongs to no language, as far as Polylang knows. If a page has one, and its
        translation has another that asks for the same things, the second is the first in translation.
        """
        for (kind, number) in [("post", n) for n, p in self.site.posts.items() if p["type"] != "wpcf7_contact_form"]:
            post = self.site.posts[number]
            for form in self.forms_on(post):
                if self.spoken.get(("post", form["id"])) != self.site.language:
                    self.spoken["post", form["id"]] = post.get("language") or self.site.language
        for one, first in [*self.leader.items()]:
            if one[0] != "post":
                continue
            theirs, ours = self.forms_on(self.site.posts[one[1]]), self.forms_on(self.site.posts[first[1]])
            for form, other in zip(theirs, ours) if len(theirs) == len(ours) else ():
                if form is not other and asks(form) == asks(other):
                    self.leader["post", form["id"]] = "post", other["id"]

    def forms_on(self, post: dict[str, Any]) -> list[dict[str, Any]]:
        text = post["content"] + str(post["meta"].get("_elementor_data") or "").replace('\\"', '"')
        names = re.findall(r'\[contact-form-7[^\]]*?\bid="?([0-9a-f]+)', text)
        return [form for name in names if (form := self.converter.forms.named({"id": name}))]

    # ONE ENTRY
    # ONE ENTRY
    # ONE ENTRY

    def join(self) -> None:
        """Put the words of each version into its leader's entry, which is then in both languages."""
        for (kind, number), (_, first) in self.leader.items():
            item, leader = self.converter.items.get(f"{kind}:{number}"), self.converter.items.get(f"{kind}:{first}")
            if not item or not item.entry or not leader or not leader.entry:
                continue
            language = self.of(kind, (self.site.posts if kind == "post" else self.site.terms)[number])
            item.note("adapted", "I18N-01", "the translation", f"It is not an entry of its own. It is “{leader.title}” in {language}.")
            Merge(self, item, language).body(leader.entry["type"], leader.entry["body"], item.entry["body"])
            item.into, item.entry, item.branch = leader.entry["slug"], None, ""

    def name(self, value: Any) -> str:
        """What a value is, for a person: the title of what an ID is for."""
        if isinstance(value, list):
            return ", ".join(self.name(v) for v in value) or "nothing"
        titles = {i.entry["id"]: f"“{i.title}”" for i in self.converter.items.values() if i.entry}
        return titles.get(value) or (value if isinstance(value, str) else json.dumps(value))


class Merge:
    """One version of an entry, put into another."""

    def __init__(self, languages: Languages, item: Item, language: str) -> None:
        self.languages, self.item, self.language = languages, item, language
        self.model = languages.converter.model

    def note(self, outcome: str, where: str, why: str) -> None:
        self.item.note(outcome, "I18N-02", where, why)

    def body(self, type_slug: str, ours: dict[str, Any], theirs: dict[str, Any], at: str = "") -> None:
        definition = self.model[type_slug]
        for field in [f for t in [*definition.get("traits", []), type_slug] for f in self.model[t]["fields"]]:
            name, where = field["id"], at + field["id"]
            our, their = ours.get(name), theirs.get(name)
            if field.get("localized"):
                if their:
                    ours[name] = (our or {}) | their
            elif field["type"] == "repeater":
                if our or their:
                    ours[name] = self.items(name, our or [], their or [], where)
            elif our != their:
                self.differ(where, our, their)

    def differ(self, where: str, ours: Any, theirs: Any) -> None:
        """A field with one value for every language, and two of them. The leader's stays."""
        say = self.languages.name
        if theirs is None:
            self.note("adapted", where, f"It had none, and the entry has {say(ours)}.")
        elif where in TYPED and ours is not None:
            self.note("adapted", where, f"{TYPED[where].format(theirs=say(theirs))} That is {say(ours)}.")
        elif isinstance(theirs, list) and isinstance(ours, list) and all(one in ours for one in theirs):
            self.note("adapted", where, f"It had {say(theirs)}, and the entry has {say(ours)}.")
        else:
            self.note("reported", where, f"It had {say(theirs)}, and an entry has one value for every language: {'none' if ours is None else say(ours)}. If they have to differ, the field has to be localized.")

    def items(self, repeater: str, ours: list[dict[str, Any]], theirs: list[dict[str, Any]], at: str) -> list[dict[str, Any]]:
        """
        Two lists of parts, as one. Parts of one kind that come in the same order are the same part.
        One that only the translation has is put where it was, with words in its language alone.
        """
        out: list[dict[str, Any]] = []
        our, their = 0, 0
        for i, j in [*in_order([alike(o) for o in ours], [alike(t) for t in theirs]), (len(ours), len(theirs))]:
            for one in ours[our:i]:
                if not self.has_words(one):
                    self.note("adapted", at, f"It did not have this part, a {one['_type']}, which has no words in it. A site shows it in every language.")
                out.append(one)
            out += [extra for n in range(their, j) if (extra := self.extra(repeater, theirs[n], n, at))]
            if i < len(ours):
                self.body(ours[i]["_type"], ours[i], theirs[j], f"{at}." if ours[i]["_type"] == "address" else f"{at}[{i}].")
                out.append(ours[i])
            our, their = i + 1, j + 1
        return out

    def has_words(self, part: dict[str, Any]) -> bool:
        return any(f.get("localized") for f in self.model[part["_type"]]["fields"])

    def extra(self, repeater: str, part: dict[str, Any], n: int, at: str) -> dict[str, Any] | None:
        if not self.has_words(part):
            self.note("reported", at, f"Only it had this part, a {part['_type']}, which has no words in it. It would show in every language, so it was left out.")
            return None
        self.note("adapted", at, f"Only it had this part, a {part['_type']}. It has words in {self.language} and in nothing else, so a site shows it in that language alone.")
        return part | {"_id": f"{repeater}-{self.language.split('-')[0]}-{n}"}


def alike(part: dict[str, Any]) -> tuple[str, str]:
    """What makes two parts the same part. A form's field has a name, and anything else goes by its kind."""
    return part["_type"], part["_id"] if part["_type"] == "formField" else ""


def in_order(a: list[Any], b: list[Any]) -> list[tuple[int, int]]:
    """The longest run of pairs, one from each list, that keeps the order of both."""
    best = [[0] * (len(b) + 1) for _ in range(len(a) + 1)]
    for i in range(len(a) - 1, -1, -1):
        for j in range(len(b) - 1, -1, -1):
            best[i][j] = best[i + 1][j + 1] + 1 if a[i] == b[j] else max(best[i + 1][j], best[i][j + 1])
    pairs, i, j = [], 0, 0
    while i < len(a) and j < len(b):
        if a[i] == b[j]:
            pairs.append((i, j))
            i, j = i + 1, j + 1
        elif best[i + 1][j] >= best[i][j + 1]:
            i += 1
        else:
            j += 1
    return pairs


def asks(form: dict[str, Any]) -> list[str]:
    """What a form asks for, by the names that nobody sees and nobody translates."""
    return re.findall(r"\[(\w+\*?\s+[^\s\]\"]+)", form["meta"].get("_form") or "")
