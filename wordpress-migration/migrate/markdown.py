"""
HTML to Markdown, for the HTML a WordPress body really has. Small on purpose: a tag it does
not know is named in `unknown`, with its text kept, so the report can say so. A library that
quietly dropped it would look better and be worse.
"""

from __future__ import annotations

import re
from dataclasses import dataclass, field
from html.parser import HTMLParser
from typing import Callable

VOID = {"br", "hr", "img", "input", "source", "wbr"}
BLOCKS = {"p", "h1", "h2", "h3", "h4", "h5", "h6", "ul", "ol", "li", "blockquote", "hr", "div"}
INLINE = {"em", "i", "strong", "b", "a", "br", "code", "span"}


@dataclass
class Node:
    tag: str
    attributes: dict[str, str] = field(default_factory=dict)
    children: list["Node | str"] = field(default_factory=list)


class Tree(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.root = Node("root")
        self.open = [self.root]

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        node = Node(tag, {k: v or "" for k, v in attrs})
        self.open[-1].children.append(node)
        if tag not in VOID:
            self.open.append(node)

    def handle_endtag(self, tag: str) -> None:
        # A closing tag with no opening one is ignored, as a browser ignores it.
        for i in range(len(self.open) - 1, 0, -1):
            if self.open[i].tag == tag:
                del self.open[i:]
                return

    def handle_data(self, data: str) -> None:
        self.open[-1].children.append(data)


def to_markdown(html: str, link: Callable[[str], str] = lambda url: url) -> tuple[str, list[str]]:
    """The Markdown, and the tags that had no Markdown to become. [link] rewrites each address."""
    tree = Tree()
    tree.feed(html)
    tree.close()
    unknown: list[str] = []

    def inline(nodes: list[Node | str]) -> str:
        out = ""
        for node in nodes:
            if isinstance(node, str):
                out += escape(re.sub(r"\s+", " ", node))
                continue
            inside = inline(node.children)
            if node.tag in ("em", "i"):
                out += wrap(inside, "*")
            elif node.tag in ("strong", "b"):
                out += wrap(inside, "**")
            elif node.tag == "code":
                out += f"`{text_of(node)}`"
            elif node.tag == "br":
                out = out.rstrip(" ") + "\\\n"
            elif node.tag == "a" and node.attributes.get("href"):
                out += f"[{inside}]({link(node.attributes['href'])})"
            else:
                if node.tag not in INLINE:
                    unknown.append(node.tag)
                out += inside
        return out

    def blocks(nodes: list[Node | str]) -> list[str]:
        out: list[str] = []
        loose: list[Node | str] = []

        def settle() -> None:
            words = inline(loose).strip()
            if words:
                out.append(lead(words))
            loose.clear()

        for node in nodes:
            if isinstance(node, str) or node.tag not in BLOCKS:
                loose.append(node)
                continue
            settle()
            if node.tag == "p":
                words = inline(node.children).strip()
                out += [lead(words)] if words else []
            elif node.tag[0] == "h" and node.tag[1:].isdigit():
                out.append("#" * int(node.tag[1]) + " " + inline(node.children).strip())
            elif node.tag == "hr":
                out.append("---")
            elif node.tag == "blockquote":
                out.append("\n".join(f"> {line}".rstrip() for line in "\n\n".join(blocks(node.children)).split("\n")))
            elif node.tag in ("ul", "ol"):
                items = [n for n in node.children if isinstance(n, Node) and n.tag == "li"]
                rows = []
                for number, item in enumerate(items, int(node.attributes.get("start") or 1)):
                    mark = f"{number}. " if node.tag == "ol" else "- "
                    parts = blocks(item.children)
                    # A list may follow its words directly. A second paragraph needs a blank line.
                    body = "".join(("" if i == 0 else "\n" if re.match(r"- |\d+\. ", part) else "\n\n") + part for i, part in enumerate(parts))
                    rows.append(mark + re.sub(r"\n(?=[^\n])", "\n" + " " * len(mark), body))
                out.append("\n".join(rows))
            else:
                out += blocks(node.children)
        settle()
        return out

    return "\n\n".join(blocks(tree.root.children)), sorted(set(unknown))


def text_of(node: Node) -> str:
    return "".join(c if isinstance(c, str) else text_of(c) for c in node.children)


def wrap(inside: str, mark: str) -> str:
    """Emphasis with its spaces outside it, since Markdown reads `* this*` as an asterisk."""
    words = inside.strip()
    if not words:
        return inside
    before = inside[: len(inside) - len(inside.lstrip())]
    after = inside[len(inside.rstrip()):]
    return f"{before}{mark}{words}{mark}{after}"


def escape(text: str) -> str:
    """The characters Markdown would act on, wherever they stand. `snake_case` needs no help."""
    text = re.sub(r"([\\`*\[\]<])", r"\\\1", text)
    return re.sub(r"(?<!\w)_|_(?!\w)", r"\\_", text)


def lead(words: str) -> str:
    """A paragraph that starts like a list, a quote, or a heading, and is not one."""
    words = re.sub(r"^([#>+-])(?=\s|#|$)", r"\\\1", words)
    return re.sub(r"^(\d+)([.)])(?=\s)", r"\1\\\2", words)
