"""
The words of a form, as an entry that pages point at.

Contact Form 7 keeps a form as a post, and a page names it by number in a shortcode. What the
form asks is content. Checking the answers and sending them on is a program, and the answers are
people's own details, so neither goes into Coho: the new site does the one and keeps none of the
other. Another form plugin keeps its forms its own way, and needs its own [Forms.entry].
"""

from __future__ import annotations

import re
from typing import TYPE_CHECKING, Any

from markdown import to_text
from source import Fields, Site

if TYPE_CHECKING:
    from convert import Converter, Item

# The shortcode, with the paragraph that WordPress may have put around it.
SHORTCODE = re.compile(r"(?:<p>\s*)?\[contact-form-7([^\]]*)\](?:\s*</p>)?")

# One field in the plugin's own notation: [text* your-name autocomplete:name].
TAG = re.compile(r"\[(\w+)(\*?)((?:\s[^\]]*)?)\]")

KINDS = {"text": "text", "textarea": "paragraph", "email": "email", "tel": "phone", "url": "address", "number": "number", "date": "date"}

# What a field can say about how it is drawn.
LOOKS = {"class", "id", "size", "tabindex", "autocomplete", "rows", "cols"}


class Forms:
    def __init__(self, converter: Converter) -> None:
        self.converter = converter
        self.site: Site = converter.site
        # The ones that some page has. Nobody can fill in any other.
        self.used: set[int] = set()
        # The ones with no field of a kind that is here, such as a form that only takes a file.
        self.empty: set[int] = set()

    def named(self, attributes: dict[str, str]) -> dict[str, Any] | None:
        """The form that a shortcode names: by its number, or by the start of its hash, which is what the plugin writes now."""
        name = attributes.get("id", "")
        for number, post in self.site.posts.items():
            if post["type"] == "wpcf7_contact_form" and name and (str(number) == name or len(name) >= 7 and str(post["meta"].get("_hash", "")).startswith(name)):
                return post
        return None

    def link(self, item: Item, attributes: dict[str, str], where: str) -> dict[str, Any] | None:
        """What a page has where the shortcode was."""
        form = self.named(attributes)
        if form is None or ("post", form["id"]) not in self.converter.targets:
            item.note("reported", "APP-02", where, f"It names a form, “{attributes.get('title', '')}”, which is gone.")
            return None
        if not any(tag[1] in KINDS for tag in TAG.finditer(form["meta"].get("_form") or "")):
            self.empty.add(form["id"])
            item.note("reported", "APP-02", where, f"It names a form, “{form['title']}”, that did not move.")
            return None
        self.used.add(form["id"])
        item.note("adapted", "APP-02", where, "It points at the form, which is an entry now. The new site checks the answers and sends them.")
        return {"form": self.converter.entry_id("post", form["id"])}

    def run(self) -> None:
        for number, post in self.site.posts.items():
            if post["type"] != "wpcf7_contact_form" or ("post", number) not in self.converter.targets:
                continue
            if number in self.used:
                self.converter.convert("post", post, self.entry)
            elif number in self.empty:
                self.converter.item("post", post).note("reported", "APP-02", "the form", "None of its fields is of a kind that the type has. Add the kind, or build the form by hand.")
            else:
                item = self.converter.item("post", post)
                item.outcome = "excluded"
                item.note("excluded", "APP-02", "the form", "No page has it, so nobody can fill it in.")

    def entry(self, item: Item, post: dict[str, Any], f: Fields) -> dict[str, Any]:
        words, source = self.converter.words, f.raw("_form") or ""
        fields, button, at = [], "", 0
        for tag in TAG.finditer(source):
            # The words before a field are its label, whether or not they are in a <label>.
            label, at = to_text(source[at:tag.start()]), tag.end()
            kind, star, rest = tag.groups()
            if kind == "submit":
                button = "".join(re.findall(r'"([^"]*)"', rest)[:1])
                if label:
                    item.note("reported", "APP-02", "_form", f"There were words above the button, and there is no field for them: “{label}”.")
            elif kind in KINDS and rest.split():
                name, *options = rest.split()
                self.options(item, name, options)
                fields.append(self.converter.part("fields", name, "formField", {"label": label or name.replace("-", " ").capitalize(), "kind": KINDS[kind], "required": bool(star)}))
            else:
                item.note("reported", "APP-02", "_form", f"There is no kind of field for {tag[0]}, so the form does not have it. Its label was “{label}”.")
        if after := to_text(source[at:]):
            item.note("reported", "APP-02", "_form", f"There were words under the button, and there is no field for them: “{after}”.")
        messages = f.raw("_messages") or {}
        self.sending(item, f)
        item.note("adapted", "APP-02", "the form", "What it asks is an entry. Checking the answers and sending them is the new site's work.")
        return {
            "_name": item.title, "title": words(item.title), "fields": fields, "submitLabel": words(button or "Send"), "thanks": words(messages.get("mail_sent_ok")),
        }

    def options(self, item: Item, name: str, options: list[str]) -> None:
        left = [o for o in options if o.partition(":")[0] not in LOOKS]
        if left:
            item.note("reported", "APP-02", f"_form {name}", f"It also said {' '.join(left)}, and there is no field for that.")

    def sending(self, item: Item, f: Fields) -> None:
        mail, copy = f.raw("_mail") or {}, f.raw("_mail_2") or {}
        for key in ("_locale", "_hash"):
            f.raw(key)
        item.note(
            "adapted", "APP-02", "_mail",
            f"It sent the answers to {mail.get('recipient', 'nobody')}, as “{mail.get('subject', '')}”. That is a setting of the new site, ENQUIRIES_TO, so that nobody who edits words can change where people's details go.",
        )
        if copy.get("active"):
            item.note("reported", "APP-02", "_mail_2", "It sent the visitor a copy too, and the new site does not.")
        if more := (f.raw("_additional_settings") or "").strip():
            item.note("reported", "APP-02", "_additional_settings", f"It had settings of its own: {more}")
