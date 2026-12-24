"""
The menus, as one entry that the site reads for every page.

WordPress keeps a menu item as a post, and what it links to as rows on that post: a type, and a
number. Here an item points at the entry, so a page that is renamed or moved is still in the
menu, by its new name. An item has an address only when there is no entry to point at.
"""

from __future__ import annotations

from typing import TYPE_CHECKING, Any

from source import Site, plain

if TYPE_CHECKING:
    from convert import Converter, Item

# What says where an item goes. Any other row on it says how the old theme drew it.
LINK = {"_menu_item_type", "_menu_item_object", "_menu_item_object_id", "_menu_item_menu_item_parent", "_menu_item_url"}


class Menus:
    def __init__(self, converter: Converter) -> None:
        self.converter = converter
        self.site: Site = converter.site

    def run(self) -> None:
        places = {number: place for place, number in self.site.info["menus"].items()}
        fields = {f["id"] for f in self.converter.model["siteNavigation"]["fields"]}
        body: dict[str, Any] = {}
        translated = {n for menus in (self.site.info.get("translated_menus") or {}).values() for n in menus.values()}
        for term in self.site.terms.values():
            if term["type"] != "nav_menu":
                continue
            if term["id"] in translated:
                continue
            menu, place = self.converter.item("term", term), places.get(term["id"])
            rows = self.rows(term["id"])
            if place in fields:
                body[place] = self.menu(place, rows)
                continue
            if place is None:
                menu.outcome = "excluded"
                menu.note("excluded", "NAV-01", "", "The theme puts it nowhere, so it is on no page.")
            else:
                menu.note("reported", "NAV-01", "", f"The theme puts it in “{place}”, and siteNavigation has no field of that name.")
            for one in rows:
                item = self.converter.item("post", one)
                item.outcome = "excluded"
                item.note("excluded", "NAV-01", "the item", "Its menu did not move.")
        for tag, menus in (self.site.info.get("translated_menus") or {}).items():
            for place, number in menus.items():
                self.translation(tag, place, number, body.get(place, []))
        if body:
            self.converter.add("singleton:siteNavigation", "menus", "Site navigation", "siteNavigation", "site-navigation", body)

    def rows(self, menu: int) -> list[dict[str, Any]]:
        return sorted((p for p in self.site.posts.values() if menu in p["terms"].get("nav_menu", [])), key=lambda p: p["order"])

    def translation(self, tag: str, place: str, number: int, ours: list[dict[str, Any]]) -> None:
        """
        The menu in the same place, for another language. There is one menu now, and each item is
        in the languages that its entry is in, so what is left to move is any label of its own.
        """
        menu = self.converter.item("term", self.site.terms[number])
        menu.note("adapted", "NAV-01", "the menu", f"It was the menu in “{place}” for {tag}. There is one for every language now.")
        every = [one for top in ours for one in [top, *top.get("items", [])]]
        met = []
        for post in self.rows(number):
            item = self.converter.item("post", post)
            link = self.link(item, post)
            item.title = item.title or (self.name(post) or "A menu item")
            if link is None:
                continue
            same = next((one for one in every if link and all(one.get(k) == v for k, v in link.items() if k != "label")), None)
            if same is None:
                item.note("reported", "I18N-02", "the item", f"Only the {tag} menu has it. A menu is for every language now, so it was left out. If you want it, add it, and it is in every language that its page is in.")
                continue
            met.append(same)
            item.note("adapted", "I18N-01", "the item", "It is the same item as the one in the other language.")
            if label := plain(post["title"]):
                same.setdefault("label", {})[tag] = label
        places = self.converter.places()
        titles = {i.entry["id"]: i.title for i in self.converter.items.values() if i.entry}
        if more := [titles[one["entry"]] for one in every if one not in met and (one.get("entry"), tag) in places]:
            menu.note("adapted", "I18N-02", "the menu", f"It did not have {', '.join(more)}. The new menu does, since there is a page for each in {tag}.")

    def menu(self, place: str, rows: list[dict[str, Any]]) -> list[dict[str, Any]]:
        top: list[dict[str, Any]] = []
        kept: dict[int, dict[str, Any]] = {}
        for post in rows:
            item = self.converter.item("post", post)
            link = self.link(item, post)
            item.title = item.title or (self.name(post) or "A menu item")
            for key, value in post["meta"].items():
                if key.startswith("_menu_item_") and key not in LINK and value not in ("", [""], []):
                    item.note("excluded", "NAV-01", key, "How the old theme drew it.")
            if link is None:
                continue
            # An item whose parent did not come moves up, as it does in WordPress.
            above = kept.get(int(post["meta"]["_menu_item_menu_item_parent"]))
            repeater = "items" if above else place
            values = {"label": plain(post["title"]) or None} | link
            made = kept[post["id"]] = self.converter.part(repeater, post["id"], "navItem", values)
            (above.setdefault("items", []) if above else top).append(made)
        return top

    def name(self, post: dict[str, Any]) -> str:
        """What it is called when nobody gave it a label: the name of what it links to."""
        meta = post["meta"]
        number = int(meta["_menu_item_object_id"])
        if meta["_menu_item_type"] == "post_type_archive":
            return plain(self.site.info["archives"].get(meta["_menu_item_object"], {}).get("name", ""))
        there = (self.site.terms if meta["_menu_item_type"] == "taxonomy" else self.site.posts).get(number, {})
        return plain(there.get("title") or there.get("name") or "")

    def link(self, item: Item, post: dict[str, Any]) -> dict[str, Any] | None:
        """Where an item goes, or nothing and a note."""
        meta = post["meta"]
        kind, number = meta["_menu_item_type"], int(meta["_menu_item_object_id"])
        if kind in ("post_type", "taxonomy"):
            where = "post" if kind == "post_type" else "term"
            if (where, number) in self.converter.targets:
                return {"entry": self.converter.entry_id(where, number)}
            there = (self.site.posts if where == "post" else self.site.terms).get(number)
            if there and there.get("status") == "trash":
                item.outcome = "excluded"
                item.note("excluded", "NAV-01", "the item", f"It points to “{self.name(post)}”, which is in the trash. WordPress has been hiding it.")
            elif there:
                item.note("reported", "NAV-01", "the item", f"It points to “{self.name(post)}”, which did not move. So the menu does not have it.")
            else:
                item.note("reported", "NAV-01", "the item", f"It points to {where} {number}, which is gone.")
            return None
        if kind == "post_type_archive":
            archive = self.site.info["archives"].get(meta["_menu_item_object"])
            if archive:
                item.note("adapted", "NAV-01", "the item", "It is a list that the site makes, with no entry, so it has an address.")
                return {"address": self.site.path_of(archive)} | ({} if post["title"] else {"label": plain(archive["name"])})
            item.note("reported", "NAV-01", "the item", f"It lists every {meta['_menu_item_object']}, and nothing makes that list now.")
            return None

        url = meta["_menu_item_url"]
        if url in ("", "#"):
            item.note("adapted", "NAV-01", "the item", "It went nowhere, and was there for what is under it. It is a label with no link.")
            return {}
        if not self.site.is_here(url):
            return {"address": url}
        path = self.site.path_of({"url": url})
        if path in (paths := self.converter.paths()):
            item.note("adapted", "NAV-01", "the item", "Its address was typed in, and there is an entry at it. It points at the entry.")
            return {"entry": paths[path]}
        if path in self.site.lists:
            return {"address": path}
        item.note("reported", "NAV-01", "the item", f"It links to {path}, which nobody can open. So the menu does not have it.")
        return None
