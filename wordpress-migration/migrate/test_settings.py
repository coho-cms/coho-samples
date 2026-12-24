"""
Drafts and settings that the practice site does not have, and yours might.

    python migrate/test_settings.py
"""

from __future__ import annotations

from convert import Converter, Item
from test_addresses import AT, Small

WORDS = [{"name": "classic", "attributes": {}, "html": "<p>Some words. And more.</p>", "inner": []}]


def draft(number: int, title: str, path: str, **more: object) -> dict:
    page = Small.page(number, title, f"/?p={number}")
    return page | {
        "type": "post", "status": "draft", "slug": "", "planned_url": AT + path, "date": "2024-07-01 09:30:00", "date_gmt": "0000-00-00 00:00:00", "blocks": WORDS,
    } | more


def run(*posts: dict, zone: str = "America/Chicago", **info: object) -> dict[str, Item]:
    site = Small([], [{"title": "Soon", "type": "post_type", "object": "page", "object_id": "20"}])
    site.info |= {"time_zone": zone} | info
    site.posts |= {p["id"]: p for p in posts}
    return {i.source: i for i in Converter(site).run()}


def said(item: Item) -> dict[str, str]:
    return {n["where"]: n["outcome"] for n in item.notes}


def test_a_draft_waits_on_a_branch_and_has_the_date_on_it() -> None:
    item = run(draft(20, "Soon", "/2024/07/soon/"))["post:20"]
    assert (item.branch, item.entry["slug"], item.entry["body"]["publishedAt"]) == ("draft/soon", "soon", "2024-07-01T14:30:00Z"), item
    assert item.entry["body"]["path"] == {"en-US": "/2024/07/soon/"}, item
    assert said(item) == {"post_status": "adapted", "the address": "adapted", "post_date_gmt": "adapted"}, item.notes


def test_a_site_with_an_offset_and_no_city() -> None:
    item = run(draft(20, "Soon", "/soon/"), zone="+05:30")["post:20"]
    assert item.entry["body"]["publishedAt"] == "2024-07-01T04:00:00Z" and "the address" not in said(item), item


def test_a_scheduled_post_says_when_in_the_name_of_its_branch() -> None:
    item = run(draft(20, "Soon", "/soon/", status="future", slug="soon", date="2030-01-02 09:00:00", date_gmt="2030-01-02 15:00:00"))["post:20"]
    assert (item.branch, item.entry["body"]["publishedAt"]) == ("scheduled/2030-01-02-soon", "2030-01-02T15:00:00Z"), item


def test_a_draft_that_is_not_enough_is_left_behind_and_stops_nothing() -> None:
    items = run(draft(20, "", "/20/", blocks=[]), draft(21, "", "/some-words/"))
    assert items["post:20"].entry is None and items["post:20"].outcome == "reported", items["post:20"]
    assert items["post:21"].entry["body"]["title"] == {"en-US": "Some words"}, items["post:21"]


def test_two_drafts_with_one_name_and_a_page_that_has_it_already() -> None:
    items = run(draft(20, "Fees", "/fees-2/", slug="fees", type="page"), draft(21, "Fees", "/fees-2/", slug="fees", type="page"))
    assert items["post:2"].entry["slug"] == "fees" and items["post:2"].entry["body"]["_name"] == "Fees", items["post:2"]
    assert len({items[f"post:{n}"].entry["slug"] for n in (2, 20, 21)}) == 3, items
    assert items["post:20"].entry["body"]["_name"] == "Fees (#20)", items["post:20"]


def test_a_draft_with_a_password_is_not_public_and_is_not_waiting() -> None:
    item = run(draft(20, "Soon", "/soon/", has_password=True))["post:20"]
    assert item.entry is None and item.outcome == "reported", item


def test_nothing_published_links_to_a_draft() -> None:
    items = run(draft(20, "Soon", "/soon/"))
    assert items["post:100"].outcome == "reported", items["post:100"]
    assert "main" not in items["singleton:siteNavigation"].entry["body"], items["singleton:siteNavigation"]


def settings(fields: list[dict], meta: dict, widgets: list[dict]) -> dict[str, Item]:
    site = Small([], [])
    site.groups = {"g": fields}
    site.info |= {
        "name": "Fees &amp; Co", "tagline": "", "settings": {"fields": ["g"], "meta": meta, "html": {}, "damaged": []}, "widgets": widgets, "templates": {}, "damaged_options": ["old_theme"],
    }
    return {i.source: i for i in Converter(site).run()}


def test_an_option_with_no_field_is_reported_and_one_that_was_never_filled_in_is_not() -> None:
    items = settings(
        [{"name": "phone", "type": "text"}, {"name": "fax", "type": "text"}, {"name": "telex", "type": "text"}, {"name": "notice_on", "type": "true_false"}],
        {"phone": "1", "_phone": "field_1", "fax": "2", "_fax": "field_2", "telex": "", "_telex": "field_3", "stray": "4"}, [],
    )
    item = items["singleton:siteSettings"]
    assert item.entry["body"] == {"_name": "Site settings", "name": {"en-US": "Fees & Co"}, "phone": "1", "showNotice": False}, item.entry
    assert said(item) == {"options_fax": "reported", "options_stray": "excluded"}, item.notes
    assert said(items["site:options"]) == {"old_theme": "reported"}, items["site:options"]


def test_widgets() -> None:
    widget = lambda kind, html="", title="": {"type": kind, "sidebar": "footer", "title": title, "html": html}
    items = settings([], {}, [
        widget("text", "<p>Ring us.</p>", "Lost?"), widget("block", '<p><a href="https://old.example/fees/">Fees</a></p>'), widget("text", ""),
        widget("search"), widget("slider_plugin"),
    ])
    assert items["singleton:siteSettings"].entry["body"]["footerText"] == {"en-US": "**Lost?**\n\nRing us.\n\n[Fees](/fees/)"}, items["singleton:siteSettings"].entry
    assert said(items["site:widgets"]) == {"widget_text": "adapted", "widget_block": "adapted", "widget_search": "excluded", "widget_slider_plugin": "reported"}, items["site:widgets"].notes


if __name__ == "__main__":
    tests = [test for name, test in list(globals().items()) if name.startswith("test_")]
    for test in tests:
        test()
    print(f"{len(tests)} tests of drafts and settings pass.")
