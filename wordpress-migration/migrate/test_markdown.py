"""HTML that real bodies have, and the Markdown it has to become. Run by `make check`."""

from markdown import to_markdown

CASES = [
    ("<p>One.</p>\n<p>Two.</p>", "One.\n\nTwo."),
    ("<p>a <em> loud </em>word and <strong>more</strong></p>", "a  *loud* word and **more**"),
    ("<p>2 * 3 is snake_case, _not_ [this]</p>", r"2 \* 3 is snake_case, \_not\_ \[this\]"),
    ("<p>1. Not a list</p><p># Not a heading</p>", "1\\. Not a list\n\n\\# Not a heading"),
    ("<p>one<br/>\n two</p>", "one\\\ntwo"),
    ("<h2>Head <a href='/x/'>link</a></h2>", "## Head [link](/x/)"),
    ("<ul><li>a<ul><li>b</li></ul></li><li>c</li></ul>", "- a\n  - b\n- c"),
    ("<ul><li><p>a</p><p>b</p></li><li>c</li></ul>", "- a\n\n  b\n- c"),
    ("<ol start='3'><li>a</li><li>b</li></ol>", "3. a\n4. b"),
    ("<blockquote><p>a</p><p>b</p></blockquote>", "> a\n>\n> b"),
    ("<p>Spall &amp; Ravel</p>", "Spall & Ravel"),
    ("", ""),
    ("<p><a href='/big.jpg'><img src='s.jpg' alt='A [b]'></a></p>", r"![A \[b\]](s.jpg)"),
    ("<figure><img src='a' alt='b'><figcaption>One <em>very</em> \"long\" lorry.</figcaption></figure>", r"""![b](a "One very \"long\" lorry.")"""),
    ("<p><a href='https://x.test/a_b_c'>https://x.test/a_b_c</a></p>", "<https://x.test/a_b_c>"),
    ("<blockquote><p>a</p><cite>B</cite></blockquote>", "> a\n>\n> — B"),
    ("<table><thead><tr><th>a</th><th>b</th></tr></thead><tbody><tr><td>1|2</td><td></td></tr></tbody></table>", "| a | b |\n| --- | --- |\n| 1\\|2 |  |"),
]

for html, wanted in CASES:
    got = to_markdown(html)
    assert (got.text, got.unknown, got.flattened) == (wanted, [], 0), f"{html}\n  gave   {got}\n  wanted {wanted!r}"

got = to_markdown("<marquee>kept</marquee>")
assert (got.text, got.unknown) == ("kept", ["marquee"]), got

# A heading two rows deep, a cell across two rows, and a note across the bottom.
got = to_markdown(
    "<table><tr><td rowspan='2'><strong>Pipe</strong></td><td colspan='2'><strong>Flow</strong></td></tr>"
    "<tr><td>Flat</td><td>Steep</td></tr><tr><td rowspan='2'>225</td><td>32</td><td>45</td></tr><tr><td>33</td><td>46</td></tr>"
    "<tr><td colspan='3'><p>A clean pipe.</p></td></tr></table>"
)
wanted = "| Pipe | Flow: Flat | Flow: Steep |\n| --- | --- | --- |\n| 225 | 32 | 45 |\n| 225 | 33 | 46 |\n\nA clean pipe."
assert (got.text, got.flattened) == (wanted, 1), got.text

# Nothing for a link keeps its words, and nothing for a picture drops it.
got = to_markdown("<p>See <a href='/x'>this</a>.</p><p><img src='gone'></p>", link=lambda url: None, image=lambda attributes: None)
assert got.text == "See this.", got.text
