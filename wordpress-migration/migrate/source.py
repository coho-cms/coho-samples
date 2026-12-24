"""
The site as the extractor wrote it, and its custom fields as values.

A custom field is stored as a string under a name built from where it sits, such as
`phases_0_tasks_1_name`, so it can only be read with its definition in hand: "20230306" is a
date because a definition says so, and not because it looks like one. [Fields] walks the
definitions, and remembers every row it used. Whatever is left was put there by something
that is no longer on the site, or by a plugin for itself, and [Fields.left] says which rows
those are, so the report can.
"""

from __future__ import annotations

import html
import json
from dataclasses import dataclass
from pathlib import Path
from typing import Any
from urllib.parse import urlsplit


@dataclass(frozen=True)
class Ref:
    """A link to another item by its number, and the row it came from."""

    where: str
    id: int


@dataclass(frozen=True)
class Rich:
    """A value from an editor field: HTML, with its paragraphs."""

    where: str
    html: str


class Site:
    def __init__(self, path: Path) -> None:
        self.records = [json.loads(line) for line in path.read_text().splitlines()]
        self.info = next(r for r in self.records if r["kind"] == "site")
        self.groups = {r["key"]: r["fields"] for r in self.records if r["kind"] == "field_group"}
        self.posts = {r["id"]: r for r in self.records if r["kind"] == "post"}
        self.terms = {r["id"]: r for r in self.records if r["kind"] == "term"}
        self.attachments = {r["id"]: r for r in self.records if r["kind"] == "attachment"}
        self.host = urlsplit(self.info["address"]).netloc
        self.language = self.info["language"]
        # Every address a visitor could open. A link to anything else goes in the report.
        self.paths = {"/"} | {
            self.path_of(r) for r in [*self.posts.values(), *self.terms.values()]
            if r["url"] and r.get("status", "publish") == "publish"
        }

    def path_of(self, record: dict[str, Any]) -> str:
        return urlsplit(record["url"]).path or "/"


class Fields:
    """One item's custom fields, by its definitions."""

    # Rows WordPress keeps on an item for itself, and rows read by name elsewhere.
    KNOWN = {"_thumbnail_id", "_edit_lock", "_edit_last", "_fixture_key", "_wp_page_template"}

    def __init__(self, site: Site, record: dict[str, Any]) -> None:
        self.meta: dict[str, Any] = record["meta"]
        self.html: dict[str, str] = record["html"]
        self.used: set[str] = set()
        self.values: dict[str, Any] = {}
        for key in record["fields"]:
            self.values |= self._all(site.groups[key], "")

    def __getitem__(self, name: str) -> Any:
        return self.values[name]

    def _all(self, definitions: list[dict[str, Any]], prefix: str) -> dict[str, Any]:
        return {d["name"]: self._read(d, prefix + d["name"]) for d in definitions}

    def _read(self, definition: dict[str, Any], where: str) -> Any:
        self.used.add(where)
        raw = self.meta.get(where)
        kind = definition["type"]
        if kind == "group":
            values = self._all(definition.get("fields", []), f"{where}_")
            return values if any(v is not None for v in values.values()) else None
        if kind == "repeater":
            return [self._all(definition.get("fields", []), f"{where}_{i}_") for i in range(int(raw or 0))]
        if kind == "flexible_content":
            layouts = definition.get("layouts", {})
            return [(name, self._all(layouts[name], f"{where}_{i}_")) for i, name in enumerate(raw or [])]
        if kind in ("relationship", "gallery"):
            return [Ref(f"{where}[{i}]", int(one)) for i, one in enumerate(raw or [])]
        # A true or false that was never saved is false on the edit screen, and "0" is a number.
        if kind == "true_false":
            return raw == "1"
        if raw is None or raw == "":
            return [] if kind == "checkbox" else None
        if kind in ("post_object", "image", "file", "user"):
            return Ref(where, int(raw))
        if kind == "number":
            return int(raw) if float(raw).is_integer() else float(raw)
        if kind == "date_picker":
            # A day with no time and no zone. Midnight UTC, and the site has to print it in UTC.
            return f"{raw[:4]}-{raw[4:6]}-{raw[6:]}T00:00:00Z"
        if kind == "wysiwyg":
            return Rich(where, self.html.get(where, raw))
        if kind in ("text", "textarea", "color_picker", "email", "url"):
            return plain(raw)
        if kind in ("checkbox", "link"):
            return raw
        raise ValueError(f"{where} is a {kind}, which nothing here reads yet")

    def left(self) -> list[str]:
        """The rows nothing asked for, without the partner rows that only name a definition."""
        def is_partner(key: str, value: Any) -> bool:
            return key.startswith("_") and key[1:] in self.meta and str(value).startswith("field_")

        def is_empty_frame(key: str, value: Any) -> bool:
            # A cloned group leaves a row with its own name and nothing in it.
            return value == "" and f"_{key}" in self.meta

        return [
            key for key, value in self.meta.items()
            if key not in self.used and key not in self.KNOWN and not is_partner(key, value) and not is_empty_frame(key, value)
        ]


def plain(text: str) -> str:
    """Words from a field with no markup. WordPress keeps `&amp;` in some of them."""
    return html.unescape(text).strip()
