"""HTML that real bodies have, and the Markdown it has to become. Run by `make check`."""

from markdown import to_markdown

CASES = [
    ("<p>One.</p>\n<p>Two.</p>", "One.\n\nTwo."),
    ("<p>a <em> loud </em>word and <strong>more</strong></p>", "a  *loud* word and **more**"),
    ("<p>2 * 3 is snake_case, _not_ [this]</p>", r"2 \* 3 is snake_case, \_not\_ \[this\]"),
    ("<p>1. Not a list</p><p># Not a heading</p>", "1\\. Not a list\n\n\\# Not a heading"),
    ("<p>one<br/>two</p>", "one\\\ntwo"),
    ("<h2>Head <a href='/x/'>link</a></h2>", "## Head [link](/x/)"),
    ("<ul><li>a<ul><li>b</li></ul></li><li>c</li></ul>", "- a\n  - b\n- c"),
    ("<ul><li><p>a</p><p>b</p></li><li>c</li></ul>", "- a\n\n  b\n- c"),
    ("<ol start='3'><li>a</li><li>b</li></ol>", "3. a\n4. b"),
    ("<blockquote><p>a</p><p>b</p></blockquote>", "> a\n>\n> b"),
    ("<p>Spall &amp; Ravel</p>", "Spall & Ravel"),
    ("", ""),
]

for html, wanted in CASES:
    got, unknown = to_markdown(html)
    assert (got, unknown) == (wanted, []), f"{html}\n  gave   {got!r} {unknown}\n  wanted {wanted!r}"

got, unknown = to_markdown("<table><tr><td>kept</td></tr></table>")
assert got == "kept" and "table" in unknown, (got, unknown)
