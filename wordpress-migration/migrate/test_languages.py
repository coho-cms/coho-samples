"""
Translations that the practice site does not have, and yours might.

    python migrate/test_languages.py
"""

from __future__ import annotations

from convert import Converter, Item
from languages import in_order
from test_addresses import AT, Small
from test_forms import form

GERMAN = {"language": "de-DE"}


def classic(html: str) -> list[dict]:
    return [{"name": "classic", "attributes": {}, "html": html, "inner": []}]


def page(number: int, title: str, path: str, html: str = "", **more: object) -> dict:
    return Small.page(number, title, path) | {"slug": path.strip("/").rpartition("/")[2], "content": html, "blocks": classic(html) if html else [], "date": "2024-07-01 09:30:00"} | more


def run(*posts: dict, groups: list[dict[str, int]] = [], terms: list[dict] = [], links: list[dict] = [], **info: object) -> dict[str, Item]:
    """The site with those posts on it. A group is the number of each version of one thing."""
    site = Small([], links)
    site.info |= {"time_zone": "UTC"} | info
    site.languages = ["en-US", "de-DE", "fr-FR"]
    site.posts |= {p["id"]: p for p in posts}
    site.terms |= {t["id"]: t for t in terms}
    for group in groups:
        for tag, number in group.items():
            (site.posts if number in site.posts else site.terms)[number] |= {"language": tag, "translations": group}
    site.paths |= {site.path_of(r) for r in [*site.posts.values(), *site.terms.values()] if r["url"]}
    return {i.source: i for i in Converter(site).run()}


def said(item: Item) -> dict[str, str]:
    return {n["where"]: n["outcome"] for n in item.notes}


def draft(post: dict) -> dict:
    return post | {"status": "draft", "planned_url": post["url"], "date_gmt": "0000-00-00 00:00:00"}


def test_three_languages_are_one_entry() -> None:
    items = run(page(20, "Gebühren", "/de/gebuehren/"), page(21, "Tarifs", "/fr/tarifs/"), groups=[{"en-US": 2, "de-DE": 20, "fr-FR": 21}])
    assert items["post:2"].entry["body"]["title"] == {"en-US": "Fees", "de-DE": "Gebühren", "fr-FR": "Tarifs"}, items["post:2"].entry
    assert items["post:20"].entry is None and items["post:21"].into == "fees", items["post:21"]


def test_the_oldest_leads_when_there_is_none_in_the_sites_own_language() -> None:
    items = run(page(20, "Nur hier", "/de/nur-hier/"), page(21, "Ici", "/fr/ici/"), groups=[{"fr-FR": 21, "de-DE": 20}])
    assert items["post:20"].entry["body"]["path"] == {"de-DE": "/de/nur-hier/", "fr-FR": "/fr/ici/"}, items["post:20"].entry
    assert items["post:21"].entry is None and items["post:20"].entry["slug"] == "de-nur-hier", items


def test_a_translation_that_is_not_out_does_not_hold_up_the_page() -> None:
    items = run(draft(page(20, "Gebühren", "/de/gebuehren/")), page(21, "Tarifs", "/fr/tarifs/", status="private"), groups=[{"en-US": 2, "de-DE": 20, "fr-FR": 21}])
    assert items["post:2"].entry["body"]["title"] == {"en-US": "Fees"}, items["post:2"].entry
    assert items["post:20"].outcome == items["post:21"].outcome == "reported" and not items["post:20"].branch, items


def test_a_draft_and_its_translation_wait_on_one_branch() -> None:
    items = run(draft(page(20, "Soon", "/soon/")), draft(page(21, "Bald", "/de/bald/")), groups=[{"en-US": 20, "de-DE": 21}])
    assert items["post:20"].branch == "draft/soon" and items["post:20"].entry["body"]["title"] == {"en-US": "Soon", "de-DE": "Bald"}, items["post:20"]
    assert items["post:21"].entry is None and items["post:21"].branch == "", items["post:21"]


def test_a_page_that_is_put_together_another_way() -> None:
    ours = '<p>One.</p><p>[contact-form-7 id="50"]</p><p>Two.</p>'
    items = run(
        page(2, "Fees", "/fees/", ours), page(20, "Gebühren", "/de/gebuehren/", "<p>Eins.</p>"), form("[text* n] [submit]"), groups=[{"en-US": 2, "de-DE": 20}],
    )
    first, link, last = items["post:2"].entry["body"]["sections"]
    assert first["body"] == {"en-US": "One.", "de-DE": "Eins."} and link["_type"] == "formLink" and last["body"] == {"en-US": "Two."}, items["post:2"].entry
    # The form has no words of its own on the page, so nothing hides it from a German reader.
    assert said(items["post:20"])["sections"] == "adapted", items["post:20"].notes


def test_a_part_that_only_the_translation_has() -> None:
    theirs = '<p>Eins.</p><p>[contact-form-7 id="50"]</p><p>Zwei.</p>'
    items = run(page(2, "Fees", "/fees/", "<p>One.</p>"), page(20, "Gebühren", "/de/gebuehren/", theirs), form("[text* n] [submit]"), groups=[{"en-US": 2, "de-DE": 20}])
    first, last = items["post:2"].entry["body"]["sections"]
    assert (first["_id"], last["_id"], last["body"]) == ("sections-0", "sections-de-2", {"de-DE": "Zwei."}), items["post:2"].entry
    assert [n["outcome"] for n in items["post:20"].notes if n["where"] == "sections"] == ["reported", "adapted"], items["post:20"].notes


def test_two_forms_that_ask_for_the_same_are_one_and_two_that_do_not_are_two() -> None:
    def two(source: str) -> dict[str, Item]:
        return run(
            page(2, "Fees", "/fees/", '<p>[contact-form-7 id="50"]</p>'), page(20, "Gebühren", "/de/gebuehren/", '<p>[contact-form-7 id="51"]</p>'),
            form("<label>Name [text* n]</label> [submit]"), form(source) | {"id": 51, "title": "Frage"}, groups=[{"en-US": 2, "de-DE": 20}],
        )

    items = two("<label>Ihr Name [text* n]</label> [submit]")
    assert items["post:50"].entry["body"]["fields"][0]["label"] == {"en-US": "Name", "de-DE": "Ihr Name"} and items["post:51"].entry is None, items["post:50"].entry
    items = two("<label>Telefon [tel t]</label> [submit]")
    assert items["post:51"].entry["body"]["title"] == {"de-DE": "Frage"}, items["post:51"]
    assert said(items["post:20"])["sections[0].form"] == "reported", items["post:20"].notes


def test_a_tag_has_one_name_and_a_category_has_one_for_each_language() -> None:
    def term(number: int, kind: str, name: str, slug: str) -> dict:
        return {
            "kind": "term", "id": number, "type": kind, "name": name, "slug": slug, "url": f"{AT}/{slug}/", "count": 1, "parent": 0, "description": "",
            "fields": [], "meta": {}, "html": {}, "damaged": [],
        }

    items = run(
        terms=[term(30, "post_tag", "Frost", "frost"), term(31, "post_tag", "Frost", "frost-de"), term(32, "category", "Water", "water"), term(33, "category", "Wasser", "wasser"), term(34, "post_tag", "Eis", "eis"), term(35, "post_tag", "Ice", "ice")],
        groups=[{"en-US": 30, "de-DE": 31}, {"en-US": 32, "de-DE": 33}, {"en-US": 35, "de-DE": 34}],
    )
    assert items["term:30"].entry["body"]["path"] == {"en-US": "/frost/", "de-DE": "/frost-de/"} and "name" not in said(items["term:31"]), items["term:31"].notes
    assert items["term:32"].entry["body"]["name"] == {"en-US": "Water", "de-DE": "Wasser"}, items["term:32"].entry
    assert items["term:35"].entry["body"]["name"] == "Ice" and said(items["term:34"])["name"] == "reported", items["term:34"].notes


def test_the_footer_keeps_the_words_that_nobody_translated() -> None:
    def widget(html: str, **said: dict) -> dict:
        return {"type": "text", "sidebar": "footer", "title": "", "html": html, "translations": said}

    settings = {"fields": [], "meta": {}, "html": {}, "damaged": []}
    items = run(
        name="Old", tagline="", settings=settings, templates={}, damaged_options=[],
        widgets=[widget("<p>One.</p>", **{"de-DE": {"title": "", "html": "<p>Eins.</p>"}}), widget("<p>Two.</p>")],
    )
    body = items["singleton:siteSettings"].entry["body"]
    assert body["footerText"] == {"en-US": "One.\n\nTwo.", "de-DE": "Eins.\n\nTwo."} and body["name"] == {"en-US": "Old"}, body


def test_what_goes_with_what() -> None:
    assert in_order([*"abcb"], [*"ab"]) == [(0, 0), (1, 1)]
    assert in_order([*"cab"], [*"abc"]) == [(1, 0), (2, 1)]
    assert in_order([], [*"ab"]) == []


if __name__ == "__main__":
    tests = [f for name, f in [*globals().items()] if name.startswith("test_")]
    for test in tests:
        test()
    print(f"{len(tests)} tests of languages pass.")
