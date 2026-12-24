"""
What the site says on every page, as one entry.

In WordPress it is in several places: the site's name and tagline are settings, the phone number
is on an options page that a developer made, and the footer is widgets. Not all of it is
content. How a title is put together and how many columns the footer has are for the new site.
"""

from __future__ import annotations

import html
import re
from typing import TYPE_CHECKING, Any

from source import Fields, Site, plain

if TYPE_CHECKING:
    from convert import Converter, Item

# A field on the options page, and the one in siteSettings that it is now. Yours will have others.
FIELDS = {"phone": "phone", "enquiries_email": "email", "notice_on": "showNotice", "notice_text": "notice", "social_links": "socialLinks"}

# Widgets that hold words, and not the settings of a list.
WORDS = {"text", "custom_html", "block"}

# Widgets that WordPress comes with and that write themselves.
LISTS = {"recent-posts", "recent-comments", "archives", "categories", "pages", "tag_cloud", "calendar", "search", "meta", "rss"}


class Settings:
    def __init__(self, converter: Converter) -> None:
        self.converter = converter
        self.site: Site = converter.site

    def run(self) -> None:
        info = self.site.info
        if "settings" not in info:
            return
        words, own = self.converter.words, Fields(self.site, info["settings"])
        said = info.get("translations") or {}
        body = {
            name: words(plain(info[name])) | {tag: plain(text) for tag, strings in said.items() if (text := strings.get(name))} if info[name] else None
            for name in ("name", "tagline")
        } | self.options(own) | self.footer(info["widgets"])
        item = self.converter.add("singleton:siteSettings", "settings", "Site settings", "siteSettings", "site-settings", body)
        for name, value in own.values.items():
            if name not in FIELDS and value not in (None, [], False):
                item.note("reported", "ACF-07", f"options_{name}", "siteSettings has no field for it.")
        for name in own.left():
            item.note("excluded", "ACF-07", f"options_{name}", "No definition on the site answers to it, so nothing shows it.")
        self.not_content(info)

    def options(self, own: Fields) -> dict[str, Any]:
        """The options page. The model says which of its fields are words in a language."""
        body = {}
        for name, value in own.values.items():
            if name not in FIELDS or value is None:
                continue
            if name == "social_links":
                value = [self.converter.part("socialLinks", i, "socialLink", link) for i, link in enumerate(value)]
            field = next(f for f in self.converter.model["siteSettings"]["fields"] if f["id"] == FIELDS[name])
            body[FIELDS[name]] = self.converter.words(value) if field.get("localized") else value
        return body

    # WIDGETS
    # WIDGETS
    # WIDGETS

    def footer(self, widgets: list[dict[str, Any]]) -> dict[str, Any]:
        if not widgets:
            return {}
        item = self.converter.summary("site:widgets", "widgets", "The widgets", "site-widgets")
        body: dict[str, Any] = {}
        text: dict[str, list[str]] = {}
        said = {tag for widget in widgets for tag in widget.get("translations") or {} if widget["type"] in WORDS}
        for widget in widgets:
            kind, where = widget["type"], f"widget_{widget['type']}"
            if kind in LISTS:
                item.note("excluded", "NAV-02", where, "It is a list, or a box, that WordPress fills in. Whether there is one is the new site's to say.")
            elif kind not in WORDS:
                item.note("reported", "NAV-02", where, "There is no rule for this widget. Look at what it shows.")
            elif office := self.office(widget["html"]):
                item.note("adapted", "NAV-02", where, f"It is the address of “{plain(office['title'])}”, typed again. The settings point at the office, so there is one of it.")
                body["office"] = self.converter.entry_id("post", office["id"])
            elif words := self.words(item, widget, where):
                item.note("adapted", "NAV-02", where, "Its words are in the site's settings.")
                text.setdefault(self.site.language, []).append(words)
                for tag in sorted(said):
                    # One that nobody translated is in the site's own language on every page, as it was.
                    other = (widget.get("translations") or {}).get(tag)
                    text.setdefault(tag, []).append(self.words(item, widget | other, where) if other else words)
        return body | {"footerText": {tag: "\n\n".join(some) for tag, some in text.items()} or None}

    def words(self, item: Item, widget: dict[str, Any], where: str) -> str:
        title = f"<p><strong>{html.escape(plain(widget['title']))}</strong></p>" if plain(widget["title"]) else ""
        return self.converter.bodies.markdown(item, title + widget["html"], where)

    def office(self, source: str) -> dict[str, Any] | None:
        """The office whose address this is, if every line of it is a line of the address."""
        lines = {plain(line).lower() for line in re.split(r"<[^>]*>|\n", source)} - {""}
        for post in self.site.posts.values():
            if lines and post["type"] == "office" and ("post", post["id"]) in self.converter.targets:
                address = Fields(self.site, post)["address"] or {}
                if lines <= {str(value).lower() for value in address.values() if value}:
                    return post
        return None

    # NOT CONTENT
    # NOT CONTENT
    # NOT CONTENT

    def not_content(self, info: dict[str, Any]) -> None:
        if info["templates"]:
            item = self.converter.summary("site:titles", "title templates", "The SEO plugin's title templates", "site-title-templates")
            item.outcome = "excluded"
            item.note("excluded", "SEO-02", "wpseo_titles", "They make a title for a page that has none. The new site has a line in its layout for that, and copies would go stale.")
        if info["damaged_options"]:
            item = self.converter.summary("site:options", "options", "Options that cannot be read", "site-theme-options")
            for name in info["damaged_options"]:
                item.note("reported", "DATA-01", name, "It will not unserialize, so WordPress has been going on without it. Look at whether anybody misses it.")
