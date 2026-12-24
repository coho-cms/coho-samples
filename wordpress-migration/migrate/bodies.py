"""
What a WordPress body becomes. A post is an article, so all of it becomes one Markdown value.
A page is put together from parts, so its parts become components, in the order they were in.

What a body says about how it looks stays behind: columns, sides, widths, and colors were for
the theme. What it says is kept, and anything with no rule here is in the report by name.
"""

from __future__ import annotations

import html
import re
from pathlib import Path
from typing import TYPE_CHECKING, Any, Iterator
from urllib.parse import urlsplit

from elementor import Elementor
from forms import SHORTCODE
from markdown import to_markdown, to_text
from source import Ref, plain

if TYPE_CHECKING:
    from convert import Converter, Item

# Blocks whose saved HTML says everything, so that Markdown can too.
STATIC = {
    "classic", "core/paragraph", "core/heading", "core/list", "core/image", "core/quote", "core/pullquote", "core/table",
    "core/gallery", "core/group", "core/columns", "core/buttons", "core/separator", "core/shortcode", "core/html", "core/media-text",
}

# What the theme did with a block that a site can do again without being told here.
LOOKS = {
    "core/gallery": "Its columns were for the theme. The pictures are here, in order.",
    "core/media-text": "The picture stood beside the words. It is above them now.",
}

# Words saved as UTF-8 and read as Windows-1252. Each character that this happens to, by what it turns into.
GARBLED = {
    garbled: right
    for right in "‘’“”–—…•éèêëàâäáíîïóôöúûüñçßÉÈÀÖÜÄ£©®°½\u00a0"
    # The second form is where the last byte means nothing in Windows-1252, and was dropped.
    for garbled in {right.encode().decode("cp1252", "replace").replace("\ufffd", mark) for mark in ("", right.encode()[-1:].decode("latin-1"))}
}


class Bodies:
    def __init__(self, converter: Converter) -> None:
        self.to = converter
        self.site = converter.site

    # A POST
    # A POST
    # A POST

    def article(self, item: Item, post: dict[str, Any]) -> str:
        parts = []
        for block in post["blocks"]:
            if block["name"] == "core/embed":
                parts.append(f"<{block['attributes']['url']}>")
                continue
            if block["name"] not in STATIC:
                item.note("reported", "BODY-02", f"wp:{short(block)}", "No rule for this block in an article. What words it had were kept.")
            parts.append(self.block(item, block))
        return "\n\n".join(p for p in parts if p)

    # A PAGE
    # A PAGE
    # A PAGE

    def sections(self, item: Item, post: dict[str, Any]) -> list[dict[str, Any]]:
        """Words that follow one another are one section, however many blocks they were."""
        found = Elementor(self).components(item, post)
        if found is None:
            found = [each for block in post["blocks"] for each in self.component(item, block)]
        out: list[tuple[str, dict[str, Any]]] = []
        for component, values in found:
            if component == "richText" and out and out[-1][0] == "richText":
                out[-1][1]["body"] += "\n\n" + values["body"]
            else:
                out.append((component, values))
        return [self.to.section_of(i, component, values) for i, (component, values) in enumerate(out)]

    def component(self, item: Item, block: dict[str, Any]) -> Iterator[tuple[str, dict[str, Any]]]:
        name, attributes = block["name"], block["attributes"]
        if name == "core/block":
            yield "sharedSectionLink", {"section": self.to.link(item, "post", Ref("wp:block", int(attributes["ref"])))}
        elif name == "core/cover":
            inside = block["inner"]
            heading = next((b for b in inside if b["name"] == "core/heading"), None)
            rest = [self.block(item, b) for b in inside if b is not heading]
            self.looks(item, block, {"url", "id"})
            yield "hero", {
                "heading": to_text(heading["html"]) if heading else item.title,
                "text": "\n\n".join(r for r in rest if r),
                "image": self.to.file(item, Ref("wp:cover", int(attributes["id"])), "image/") if attributes.get("id") else None,
            }
        elif name == "core/latest-posts":
            self.looks(item, block, {"postsToShow", "categories"})
            only = attributes.get("categories") or []
            yield "contentList", {"contentType": "blogPost", "count": attributes.get("postsToShow", 5), "category": self.category(item, block, [c["id"] for c in only])}
        elif name == "core/query" and attributes.get("query", {}).get("postType", "post") == "post":
            query = attributes["query"]
            for key in sorted(k for k, v in query.items() if v and k not in ("perPage", "postType", "taxQuery", "inherit", "order", "orderBy", "pages", "offset")):
                item.note("reported", "BODY-07", f"wp:query {key}", f"The list was narrowed by {key}, and there is no field for it.")
            if (query.get("order", "desc"), query.get("orderBy", "date")) != ("desc", "date"):
                item.note("reported", "BODY-07", "wp:query order", "It was not the newest first, and there is no field for it.")
            yield "contentList", {"contentType": "blogPost", "count": query.get("perPage"), "category": self.category(item, block, (query.get("taxQuery") or {}).get("category", []))}
        elif name == "acf/call-to-action":
            data = attributes["data"]
            link = data.get("link") or {}
            yield "callToAction", {
                "heading": plain(data["heading"]), "text": plain(data.get("text", "")), "linkLabel": plain(link.get("title", "")),
                "linkUrl": self.to.address_of(item, "wp:acf/call-to-action", link["url"]) if link.get("url") else None,
            }
        else:
            if name not in STATIC:
                item.note("reported", "BODY-02", f"wp:{short(block)}", "No component for this block yet. What words it had were kept.")
            if SHORTCODE.search(block["html"]):
                yield from self.around_forms(item, block["html"])
                return
            words = self.block(item, block)
            if words:
                yield "richText", {"body": words}

    def around_forms(self, item: Item, source: str, where: str = "body") -> Iterator[tuple[str, dict[str, Any]]]:
        """A form is a section of its own, so what is before it is one, and what is after it is another."""
        at = 0
        for found in SHORTCODE.finditer(source):
            if words := self.markdown(item, source[at:found.start()], where):
                yield "richText", {"body": words}
            if link := self.to.forms.link(item, attributes_of(found[1]), "[contact-form-7]" if where == "body" else where):
                yield "formLink", link
            at = found.end()
        if words := self.markdown(item, source[at:], where):
            yield "richText", {"body": words}

    def category(self, item: Item, block: dict[str, Any], numbers: list[int]) -> str | None:
        """A list by category holds the category's number, which means nothing outside this database."""
        if len(numbers) > 1:
            item.note("reported", "BODY-07", f"wp:{short(block)} category", f"It lists {len(numbers)} categories, and the field takes one.")
        return self.to.link(item, "term", Ref(f"wp:{short(block)}", int(numbers[0]))) if numbers else None

    def looks(self, item: Item, block: dict[str, Any], kept: set[str]) -> None:
        left = sorted(k for k in block["attributes"] if k not in kept)
        if left:
            item.note("excluded", "BODY-07", f"wp:{short(block)} {', '.join(left)}", "How it looked. The new site decides that.")

    # HTML
    # HTML
    # HTML

    def block(self, item: Item, block: dict[str, Any]) -> str:
        if block["name"] in LOOKS:
            item.note("adapted", "BODY-02", f"wp:{short(block)}", LOOKS[block["name"]])
        if block["name"] == "core/html":
            item.note("adapted", "BODY-02", "wp:html", "Raw HTML, and it is Markdown now. Any classes in it are gone.")
        return self.markdown(item, block["html"])

    def markdown(self, item: Item, source: str, where: str = "body") -> str:
        done = to_markdown(
            self.shortcodes(item, self.repair(item, source, where), where),
            link=lambda url: self.to.address_of(item, where, url),
            image=lambda attributes: self.picture(item, attributes),
        )
        for tag in done.unknown:
            item.note("reported", "BODY-02", where, f"<{tag}> has no Markdown. Its words were kept.")
        if done.plainer:
            item.note("adapted", "BODY-04", "the caption", "It had emphasis or a link in it. Its words are the picture's title now, and a title is only words.")
        if done.flattened:
            item.note("adapted", "BODY-08", "the table", "It had merged cells. Each one is filled in now, and the styles from Word are gone.")
        return done.text

    def repair(self, item: Item, source: str, where: str) -> str:
        fixed = re.sub("|".join(sorted(map(re.escape, GARBLED), key=len, reverse=True)), lambda m: GARBLED[m[0]], source)
        if fixed != source:
            item.note("adapted", "DATA-02", where, "Some of its characters were saved in one encoding and read in another. They are right again.")
        return fixed

    def picture(self, item: Item, attributes: dict[str, str]) -> tuple[str, str] | None:
        """The post's own alternative text goes with the picture. The file's stays on the file."""
        url, alt = html.unescape(attributes.get("src", "")), attributes.get("alt", "").strip()
        number = re.search(r"\bwp-image-(\d+)", attributes.get("class", ""))
        found = int(number[1]) if number and int(number[1]) in self.site.attachments else self.site.file_at(url)
        if found is None:
            if self.site.is_here(url):
                item.note("reported", "MEDIA-05", "the image", f"{urlsplit(url).path} is not in the media library. It was left out.")
                return None
            item.note("reported", "MEDIA-05", "the image", f"It is on {urlsplit(url).netloc}, and could go at any time. It still points there.")
            return url, alt
        media = self.to.stored(item, Ref("the image", found), "image/")
        if not media:
            return None
        if plain(self.site.attachments[found]["alt"]) and not media.asset["alt"]:
            item.note("reported", "MEDIA-03", "the image", f"The file's own alternative text is “{plain(self.site.attachments[found]['alt'])}”, which is a file name.")
        if not alt and media.asset["alt"]:
            alt = media.asset["alt"]
            item.note("adapted", "MEDIA-03", "the image's alt text", "It had none here, so it has the file's.")
        return f"asset:{media.asset['slug']}", alt

    # SHORTCODES
    # SHORTCODES
    # SHORTCODES

    def shortcodes(self, item: Item, source: str, where: str = "body") -> str:
        """Each one that is known becomes the HTML it stood for. No bracket is left as words."""
        if "<!--nextpage-->" in source:
            item.note("adapted", "BODY-09", "<!--nextpage-->", "It was in pages. It is in one piece now.")

        # An address alone on a line is a film or a post, because WordPress looks it up and says so.
        source = re.sub(r"<p>\s*(https?://[^\s<]+)\s*</p>", lambda m: self.embed(m[1]), source)
        # A shortcode that stands alone was given a paragraph, which is not part of it.
        source = re.sub(r"<p>\s*(\[(\w[\w-]*)[^\]]*\](?:(?:(?!</p>).)*\[/\2\])?)\s*</p>", r"\1", source, flags=re.S)

        def whole(name: str, rule: Any) -> None:
            nonlocal source
            source = re.sub(rf"\[{name}([^\]]*)\](.*?)\[/{name}\]", lambda m: rule(attributes_of(m[1]), m[2]), source, flags=re.S)

        def single(name: str, rule: Any) -> None:
            nonlocal source
            source = re.sub(rf"\[{name}((?:\s[^\]]*)?)\]", lambda m: rule(attributes_of(m[1])), source)

        whole("caption", self.caption)
        whole("embed", lambda attributes, inside: self.embed(inside.strip()))
        whole("spall_quote", self.quote)
        single("gallery", lambda attributes: self.gallery(item, attributes))
        single("spall_phone", lambda attributes: self.phone(item))
        single("contact-form-7", lambda attributes: self.form(item, attributes, "[contact-form-7]" if where == "body" else where))
        return re.sub(r"\[(/?)([A-Za-z][\w-]*)((?:\s[^\]]*)?)\]", lambda m: self.stray(item, m), source)

    def embed(self, url: str) -> str:
        return f'<p><a href="{url}">{url}</a></p>'

    def caption(self, attributes: dict[str, str], inside: str) -> str:
        picture, words = re.match(r"\s*((?:<a [^>]*>)?\s*<img[^>]*>\s*(?:</a>)?)(.*)", inside, re.S).groups()
        return f"<figure>{picture}<figcaption>{words.strip()}</figcaption></figure>"

    def quote(self, attributes: dict[str, str], inside: str) -> str:
        who = f"<cite>{attributes['who']}</cite>" if attributes.get("who") else ""
        return f"<blockquote><p>{inside}</p>{who}</blockquote>"

    def gallery(self, item: Item, attributes: dict[str, str]) -> str:
        """It holds numbers, and WordPress prints each file's own caption under it."""
        item.note("adapted", "BODY-04", "[gallery]", LOOKS["core/gallery"])
        out = ""
        for number in re.findall(r"\d+", attributes.get("ids", "")):
            found = self.site.attachments.get(int(number))
            if not found:
                item.note("reported", "MEDIA-05", "[gallery]", f"It names file {number}, which is gone.")
                continue
            caption = f"<figcaption>{found['caption']}</figcaption>" if found["caption"] else ""
            out += f'<figure><img class="wp-image-{number}" alt="{html.escape(plain(found["alt"]))}">{caption}</figure>'
        return out

    def phone(self, item: Item) -> str:
        item.note("adapted", "BODY-05", "[spall_phone]", "It printed the number from the site's settings. The number is written in now.")
        return html.escape(str(self.site.info["settings"]["meta"]["phone"]))

    def form(self, item: Item, attributes: dict[str, str], where: str) -> str:
        item.note("reported", "APP-02", where, f"A form was here: “{attributes.get('title', '')}”. This is only words, so put the form on a page, and link to it.")
        return ""

    def stray(self, item: Item, found: re.Match[str]) -> str:
        """Something in brackets with no rule. If it was ever a shortcode it goes, and is reported."""
        closes, name, rest = found.groups()
        if not (closes or name in self.site.info["shortcodes"] or "=" in rest):
            return found[0]
        why = "Nothing answers to this name." if name not in self.site.info["shortcodes"] else "It opens and never closes, or there is no rule for it."
        item.note("reported", "BODY-05", f"[{closes}{name}]", f"{why} It said {html.unescape(found[0])}. The words around it were kept.")
        return ""


def short(block: dict[str, Any]) -> str:
    return block["name"].removeprefix("core/")


def attributes_of(text: str) -> dict[str, str]:
    """WordPress may have made the quotation marks curly on the way in."""
    return {k: v for k, v in re.findall(r"""([\w-]+)=["'“”]([^"'“”]*)["'“”]""", text)}


def before_more(post: dict[str, Any]) -> str | None:
    """What an old post showed on the list of posts, which is all there is where nobody wrote an excerpt."""
    all_of_it = "".join(b["html"] for b in post["blocks"])
    return to_text(all_of_it.split("<!--more")[0]) if "<!--more" in all_of_it else None
