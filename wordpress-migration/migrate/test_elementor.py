"""
Elementor pages that the practice site does not have, and yours might.

    python migrate/test_elementor.py
"""

from __future__ import annotations

import json

from convert import Converter
from test_addresses import AT, Small


def widget(kind: str, **settings: object) -> dict:
    return {"elType": "widget", "widgetType": kind, "settings": settings or [], "elements": []}


def box(*inside: dict, kind: str = "container", **settings: object) -> dict:
    return {"elType": kind, "settings": settings or [], "elements": list(inside)}


def run(*tree: dict, mode: str = "builder", raw: str | None = None) -> tuple[list, dict]:
    """The page's sections, with no IDs and one language, and what was said of it."""
    site = Small([], [])
    page = site.posts[2]
    page["blocks"] = [{"name": "classic", "attributes": {}, "html": "<p>The body.</p>", "inner": []}]
    page["meta"] = {"_elementor_edit_mode": mode, "_elementor_data": json.dumps(tree) if raw is None else raw}
    item = next(i for i in Converter(site).run() if i.source == "post:2")

    def bare(value: object) -> object:
        if isinstance(value, dict):
            return bare(value["en-US"]) if [*value] == ["en-US"] else {k: bare(v) for k, v in value.items() if k != "_id"}
        return [bare(v) for v in value] if isinstance(value, list) else value

    return bare(item.entry["body"].get("sections", [])), {n["where"]: n["outcome"] for n in item.notes}


def words(body: str) -> dict:
    return {"_type": "richText", "body": body}


def test_the_newer_containers_are_read_as_deep_as_they_go() -> None:
    got, _ = run(box(box(box(widget("text-editor", editor="<p>One.</p>"))), widget("text-editor", editor="<p>Two.</p>")))
    assert got == [words("One.\n\nTwo.")], got


def test_a_page_that_went_back_to_the_ordinary_editor() -> None:
    got, said = run(widget("text-editor", editor="<p>Old.</p>"), mode="")
    assert got == [words("The body.")] and "post_content" not in said, (got, said)


def test_data_that_was_cut_short() -> None:
    got, said = run(raw='[{"elType": "sec')
    assert got == [words("The body.")] and said["_elementor_data"] == "reported", (got, said)


def test_a_widget_with_no_rule_keeps_its_words_and_is_reported() -> None:
    got, said = run(box(widget("price-table", heading_color="#fff", price_title="Survey", features=[{"item_text": "One street"}], button_url="x")))
    assert got == [words("Survey\n\nOne street")] and said["_elementor_data price-table"] == "reported", (got, said)


def test_words_that_were_filled_in_as_the_page_was_drawn() -> None:
    _, said = run(box(widget("heading", title="Today", __dynamic__={"title": "[elementor-tag name='date']"})))
    assert said["_elementor_data heading"] == "reported", said


def test_a_setting_that_goes_somewhere_is_not_called_looks() -> None:
    got, said = run(box(widget("icon-box", title_text="Fees", description_text="What we charge.", link={"url": f"{AT}/fees/"}, title_color="#fff")))
    assert got == [{"_type": "featureList", "features": [{"_type": "feature", "heading": "Fees", "text": "What we charge."}]}], got
    assert (said["icon-box link"], said["icon-box title_color"]) == ("reported", "excluded"), said


def test_headings() -> None:
    got, _ = run(box(
        widget("heading", title="Fees", header_size="h1"), widget("heading", title="Another", header_size="h1"),
        widget("heading", title="Small", header_size="h4", link={"url": f"{AT}/"}), widget("heading", title="Large words", header_size="div"), widget("spacer"),
    ))
    assert got == [words("## Another\n\n#### [Small](/)\n\nLarge words")], got


def test_boxes_apart_are_two_lists_and_a_picture_with_no_heading_is_no_hero() -> None:
    one = lambda name: widget("icon-box", title_text=name)
    got, said = run(box(one("A"), one("B"), background_image={"id": 7, "url": "x"}), box(widget("text-editor", editor="<p>Between.</p>")), box(one("C")))
    assert [(s["_type"], len(s.get("features", []))) for s in got] == [("featureList", 2), ("richText", 0), ("featureList", 1)], got
    assert said["background_image"] == "excluded", said


if __name__ == "__main__":
    tests = [test for name, test in list(globals().items()) if name.startswith("test_")]
    for test in tests:
        test()
    print(f"{len(tests)} tests of Elementor pages pass.")
