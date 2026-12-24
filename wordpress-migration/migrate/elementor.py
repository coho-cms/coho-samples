"""
A page made with Elementor, as the same kinds of section that any other page has.

Elementor keeps a page as a tree, in one row beside it: sections, columns in them, and widgets
in those. The body that WordPress has is a copy with the widgets run together, for its search.
So this reads the tree. A widget that says something becomes a section or words, and what only
says how it looked stays behind.

There is a function here for each widget this site used. The audit counts the ones on yours:
add the ones used often, and build a page that nothing else is like by hand.
"""

from __future__ import annotations

import html
import json
from typing import TYPE_CHECKING, Any, Iterator

from forms import SHORTCODE
from markdown import to_text
from source import Ref, plain

if TYPE_CHECKING:
    from bodies import Bodies
    from convert import Item

ROW = "_elementor_data"

# Widgets with nothing to say.
SPACE = {"spacer", "divider"}

# Settings that every widget can have, and that say nothing.
FRAME = {"_id", "id"}


def is_built(record: dict[str, Any]) -> bool:
    """Elementor's rows stay on a page that went back to the ordinary editor. The mode says which is shown."""
    meta = record["meta"]
    return bool(meta.get(ROW)) and meta.get("_elementor_edit_mode") == "builder"


class Elementor:
    def __init__(self, bodies: Bodies) -> None:
        self.bodies = bodies
        self.to = bodies.to

    def components(self, item: Item, post: dict[str, Any]) -> list[tuple[str, dict[str, Any]]] | None:
        """The page's sections, or None if Elementor does not draw it."""
        if not is_built(post):
            return None
        data = post["meta"][ROW]
        try:
            tree = json.loads(data) if isinstance(data, str) else data
        except ValueError:
            item.note("reported", "BODY-10", ROW, "It is not whole, and cannot be read. The words are from the body, run together.")
            return None
        item.note("adapted", "BODY-10", "post_content", "It is a copy that Elementor makes for search. The sections are from its own data.")
        out: list[tuple[str, dict[str, Any]]] = []
        for element in tree:
            for component, values in self.top(item, element):
                # Boxes that stood side by side are one list of them.
                if component == "feature" and out and out[-1][0] == "featureList":
                    into = out[-1][1]["features"]
                    into.append(self.to.part("features", len(into), "feature", values))
                elif component == "feature":
                    out.append(("featureList", {"features": [self.to.part("features", 0, "feature", values)]}))
                else:
                    out.append((component, values))
        return out

    # THE TREE
    # THE TREE
    # THE TREE

    def top(self, item: Item, element: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        """One section. With a picture behind it and a heading on it, it is a hero."""
        settings = settings_of(element)
        behind = settings.get("background_image") or {}
        widgets = list(self.widgets(item, element))
        heading = next((w for w in widgets if w.get("widgetType") == "heading"), None)
        if not behind.get("id") or heading is None:
            if behind.get("id"):
                item.note("excluded", "BODY-10", "background_image", "A picture behind some words, for how it looked.")
            for widget in widgets:
                yield from self.widget(item, widget)
            return

        rest = [each for w in widgets if w is not heading for each in self.widget(item, w)]
        words = []
        while rest and rest[0][0] == "richText":
            words.append(rest.pop(0)[1]["body"])
        self.looks(item, heading, {"title", "header_size"})
        yield "hero", {
            "heading": to_text(settings_of(heading).get("title", "")) or item.title,
            "text": "\n\n".join(words),
            "image": self.to.file(item, Ref("background_image", int(behind["id"])), "image/"),
        }
        yield from rest

    def widgets(self, item: Item, element: dict[str, Any]) -> Iterator[dict[str, Any]]:
        """The widgets in the order a phone would show them: down the first column, and then the next."""
        if element["elType"] == "widget":
            yield element
            return
        if len(element["elements"]) > 1 and all(e["elType"] == "column" for e in element["elements"]):
            self.once(item, "excluded", "columns", "They were side by side. How many across is the new site's to say.")
        for inner in element["elements"]:
            yield from self.widgets(item, inner)

    # WIDGETS
    # WIDGETS
    # WIDGETS

    def widget(self, item: Item, element: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        name, s = element.get("widgetType", ""), settings_of(element)
        if s.get("__dynamic__"):
            item.note("reported", "BODY-10", f"{ROW} {name}", "Some of it was filled in from somewhere else as the page was drawn. Look at the page.")
        rule = getattr(self, "on_" + name.replace("-", "_"), None)
        if name in SPACE:
            self.once(item, "excluded", name, "Space on the page, with nothing in it.")
        elif rule:
            yield from rule(item, element, s)
        else:
            item.note("reported", "BODY-10", f"{ROW} {name}", "There is no rule for this widget. What words it had were kept.")
            yield from self.words(item, "".join(f"<p>{text}</p>" for text in texts(s)))

    def words(self, item: Item, source: str) -> Iterator[tuple[str, dict[str, Any]]]:
        if SHORTCODE.search(source):
            yield from self.bodies.around_forms(item, source, ROW)
        elif text := self.bodies.markdown(item, source, ROW):
            yield "richText", {"body": text}

    def on_heading(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        self.looks(item, element, {"title", "header_size", "link"})
        size, title = s.get("header_size", "h2"), s.get("title", "")
        if size == "h1" and to_text(title) == item.title:
            item.note("adapted", "BODY-10", "the heading", "It was the title again. The title is a field, and the site shows it.")
            return
        # A page has one first heading, and it is the title. Some are not headings at all, but large.
        tag = {"h1": "h2"}.get(size, size if size in ("h2", "h3", "h4", "h5", "h6") else "p")
        yield from self.words(item, f"<{tag}>{linked(title, s)}</{tag}>")

    def on_text_editor(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        self.looks(item, element, {"editor"})
        yield from self.words(item, s.get("editor", ""))

    def on_button(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        """A link, as a button in the block editor is. It goes with the words it stood under."""
        self.looks(item, element, {"text", "link"})
        yield from self.words(item, f"<p>{linked(s.get('text', ''), s)}</p>")

    def on_image(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        self.looks(item, element, {"image", "caption_source", "caption", "link", "link_to"})
        image = s.get("image") or {}
        found = self.to.site.attachments.get(int(image.get("id") or 0), {})
        caption = {"custom": s.get("caption", ""), "attachment": found.get("caption", "")}.get(s.get("caption_source", ""), "")
        number = f'class="wp-image-{image["id"]}" ' if image.get("id") else ""
        # The file's own alternative text is found with the file, where one that is only a file name is noticed.
        picture = f'<img {number}src="{html.escape(image.get("url", ""))}" alt="{html.escape(plain(image.get("alt") or ""))}">'
        yield from self.words(item, f"<figure>{linked(picture, s)}{f'<figcaption>{caption}</figcaption>' if caption else ''}</figure>")

    def on_icon_box(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        self.looks(item, element, {"title_text", "description_text"})
        yield "feature", {"heading": to_text(s.get("title_text", "")), "text": to_text(s.get("description_text", ""))}

    def on_accordion(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        """Questions and answers. That they opened one at a time was the widget's idea."""
        self.looks(item, element, {"tabs"})
        yield "questionList", {"questions": [
            self.to.part("questions", tab.get("_id", i), "question", {
                "question": to_text(tab.get("tab_title", "")), "answer": self.bodies.markdown(item, tab.get("tab_content", ""), ROW),
            })
            for i, tab in enumerate(s.get("tabs") or [])
        ]}

    on_toggle = on_accordion

    def on_testimonial(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        self.looks(item, element, {"testimonial_content", "testimonial_name", "testimonial_job"})
        who = [to_text(s.get(key, "")) for key in ("testimonial_name", "testimonial_job")]
        yield "pullQuote", {"words": to_text(s.get("testimonial_content", "")), "attribution": ", ".join(w for w in who if w) or None}

    def on_shortcode(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        yield from self.words(item, s.get("shortcode", ""))

    def on_html(self, item: Item, element: dict[str, Any], s: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        item.note("adapted", "BODY-10", "html", "Raw HTML, and it is Markdown now. Its colors and classes are gone.")
        yield from self.words(item, s.get("html", ""))

    # NOTES
    # NOTES
    # NOTES

    def looks(self, item: Item, element: dict[str, Any], kept: set[str]) -> None:
        """Every setting that a rule did not use. One that goes somewhere, or holds a list, was more than looks."""
        name = element["widgetType"]
        for key, value in settings_of(element).items():
            if key in kept or key in FRAME or key.startswith("__") or not value:
                continue
            if isinstance(value, dict) and value.get("url") or isinstance(value, list) and any(isinstance(v, dict) for v in value):
                item.note("reported", "BODY-10", f"{name} {key}", f"It was not moved. It said {json.dumps(value, ensure_ascii=False)[:200]}")
            else:
                self.once(item, "excluded", f"{name} {key}", "How it looked. The new site decides that.")

    def once(self, item: Item, outcome: str, where: str, why: str) -> None:
        if not any(n["where"] == where for n in item.notes):
            item.note(outcome, "BODY-10", where, why)


def settings_of(element: dict[str, Any]) -> dict[str, Any]:
    """PHP writes an empty one as a list."""
    return element.get("settings") or {}


def linked(inside: str, s: dict[str, Any]) -> str:
    url = (s.get("link") or {}).get("url")
    return f'<a href="{html.escape(url)}">{inside}</a>' if url else inside


def texts(value: Any, key: str = "") -> Iterator[str]:
    """The words in settings that nothing here knows: the ones under a name that says so."""
    if isinstance(value, dict):
        for k, v in value.items():
            yield from texts(v, k)
    elif isinstance(value, list):
        for v in value:
            yield from texts(v, key)
    elif isinstance(value, str) and value.strip() and any(key == w or key.endswith(f"_{w}") for w in ("title", "text", "content", "description", "caption", "editor")):
        yield value
