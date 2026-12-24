"""
HTML to Markdown, for the HTML a WordPress body really has. Small on purpose: a tag it does
not know is named in `unknown`, with its text kept, so the report can say so. A library that
quietly dropped it would look better and be worse.

What a link or a picture should become is not decided here. The caller says, with two functions.
"""

from __future__ import annotations

import re
from dataclasses import dataclass, field
from html.parser import HTMLParser
from typing import Any, Callable

VOID = {"br", "hr", "img", "input", "source", "wbr"}
BLOCKS = {"p", "h1", "h2", "h3", "h4", "h5", "h6", "ul", "ol", "li", "blockquote", "hr", "div", "figure", "table"}
INLINE = {"em", "i", "strong", "b", "a", "br", "code", "span", "img", "cite", "figcaption"}


@dataclass
class Markdown:
    text: str
    unknown: list[str]
    # Tables that had merged cells, which Markdown has no way to say.
    flattened: int
    # Captions with emphasis or a link in them, which a picture's title has no room for.
    plainer: int = 0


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


def tree_of(html: str) -> Node:
    tree = Tree()
    tree.feed(html)
    tree.close()
    return tree.root


def to_text(html: str) -> str:
    """The words, on one line."""
    return " ".join(text_of(tree_of(re.sub(r"</(p|h\d|li|div)>|<br ?/?>", " ", html))).split())


def to_markdown(
    html: str,
    link: Callable[[str], str | None] = lambda url: url,
    image: Callable[[dict[str, str]], tuple[str, str] | None] = lambda attributes: (attributes.get("src", ""), attributes.get("alt", "")),
) -> Markdown:
    """
    [link] gives the address to use, or nothing, and then only the words stay. [image] is given
    the tag's attributes, and gives an address and alternative text, or nothing.
    """
    unknown: list[str] = []
    flattened = plainer = 0

    def picture(node: Node, caption: str = "") -> str:
        found = image(node.attributes)
        if not found:
            return ""
        source, alt = found
        title = ' "' + caption.replace("\\", "").replace('"', '\\"') + '"' if caption else ""
        return f"![{escape(alt)}]({source}{title})"

    def inline(nodes: list[Node | str]) -> str:
        out = ""
        for node in nodes:
            if isinstance(node, str):
                words = escape(re.sub(r"\s+", " ", node))
                out += words.lstrip() if out.endswith("\\\n") else words
                continue
            if node.tag == "img":
                out += picture(node)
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
                href = node.attributes["href"]
                if find(node, "img") and re.search(r"\.(jpe?g|png|gif|webp|svg)$", href, re.I):
                    # A picture that opens itself, larger. Coho serves it at any size.
                    out += inside
                elif text_of(node).strip() == href:
                    out += f"<{link(href) or href}>"
                else:
                    to = link(href)
                    out += f"[{inside.strip()}]({to})" if to else inside
            else:
                if node.tag not in INLINE:
                    unknown.append(node.tag)
                out += inside
        return out

    def table(node: Node) -> list[str]:
        """Merged cells are filled in, so that every cell says what it said by where it was."""
        nonlocal flattened
        rows = [r for part in node.children if isinstance(part, Node) for r in ([part] if part.tag == "tr" else part.children) if isinstance(r, Node) and r.tag == "tr"]
        grid: dict[tuple[int, int], str] = {}
        after: list[str] = []
        merged = False
        heads = 1
        for y, row in enumerate(rows):
            x = 0
            cells = [c for c in row.children if isinstance(c, Node) and c.tag in ("td", "th")]
            for cell in cells:
                while (y, x) in grid:
                    x += 1
                wide, high = (int(cell.attributes.get(k) or 1) for k in ("colspan", "rowspan"))
                merged = merged or wide > 1 or high > 1
                if y == 0:
                    heads = max(heads, high)
                words = cell_words(cell)
                if y >= heads and len(cells) == 1 and wide > 1 and wide >= max(k[1] for k in grid) + 1:
                    # One cell across the whole table is a note about it, and not a row in it.
                    after.append(words)
                    continue
                for dy in range(high):
                    for dx in range(wide):
                        grid[y + dy, x + dx] = words
        flattened += merged
        if not grid:
            return after
        width = max(x for _, x in grid) + 1
        tall = sorted({y for y, _ in grid})
        head = [": ".join(dict.fromkeys(re.sub(r"\*\*", "", grid.get((y, x), "")) for y in tall[:heads])) for x in range(width)]
        lines = [head, ["---"] * width] + [[grid.get((y, x), "") for x in range(width)] for y in tall[heads:]]
        return ["\n".join("| " + " | ".join(line) + " |" for line in lines), *after]

    def cell_words(cell: Node) -> str:
        flat: list[Node | str] = []
        for child in cell.children:
            flat += [*child.children, " "] if isinstance(child, Node) and child.tag in ("p", "div") else [child]
        return " ".join(inline(flat).replace("\\\n", " ").replace("|", "\\|").split())

    def blocks(nodes: list[Node | str]) -> list[str]:
        nonlocal plainer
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
                who = find(node, "cite", deep=False)
                said = [n for n in node.children if n is not who]
                by = [f"— {inline(who.children).strip()}"] if who and text_of(who).strip() else []
                out.append("\n".join(f"> {line}".rstrip() for line in "\n\n".join(blocks(said) + by).split("\n")))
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
            elif node.tag == "table":
                out += table(node)
            elif node.tag == "figure" and (caption := find(node, "figcaption", deep=False)):
                pictures = find(node, "img")
                rest = [n for n in node.children if n is not caption]
                words = text_of(caption).strip()
                if len(pictures) == 1 and not find(node, "table"):
                    plainer += any(isinstance(c, Node) for c in caption.children)
                    out += [shown] if (shown := picture(pictures[0], " ".join(words.split()))) else []
                else:
                    out += [*blocks(rest), *([lead(inline(caption.children).strip())] if words else [])]
            else:
                out += blocks(node.children)
        settle()
        return out

    text = "\n\n".join(blocks(tree_of(html).children))
    return Markdown(text, sorted(set(unknown)), flattened, plainer)


def find(node: Node, tag: str, deep: bool = True) -> Any:
    """Every [tag] inside, or with [deep] off, the first one directly inside."""
    if not deep:
        return next((c for c in node.children if isinstance(c, Node) and c.tag == tag), None)
    return [n for c in node.children if isinstance(c, Node) for n in ([c] if c.tag == tag else []) + find(c, tag)]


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
