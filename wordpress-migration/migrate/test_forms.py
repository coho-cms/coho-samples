"""
Forms that the practice site does not have, and yours might.

    python migrate/test_forms.py
"""

from __future__ import annotations

import json

from convert import Converter, Item
from test_addresses import Small


def form(source: str, **meta: object) -> dict:
    return Small.page(50, "Ask", "/?p=50") | {"type": "wpcf7_contact_form", "meta": {"_form": source, "_hash": "abcdef0123456789", "_mail": {"recipient": "a@old.example", "subject": "S"}} | meta}


def run(source: str = '<label> Name [text* n] </label> [submit "Go"]', body: str = '<p>[contact-form-7 id="50"]</p>', **meta: object) -> tuple[Item, list, Item]:
    """The form, and the sections of a page with that body, in one language and with no IDs."""
    site = Small([], [])
    site.posts[50] = form(source, **meta)
    site.posts[2]["blocks"] = [{"name": "classic", "attributes": {}, "html": body, "inner": []}]
    items = {i.source: i for i in Converter(site).run()}
    return items["post:50"], bare(items["post:2"].entry["body"].get("sections", [])), items["post:2"]


def bare(value: object) -> object:
    if isinstance(value, dict):
        return bare(value["en-US"]) if [*value] == ["en-US"] else {k: bare(v) for k, v in value.items() if k != "_id"}
    return [bare(v) for v in value] if isinstance(value, list) else value


def said(item: Item) -> dict[str, str]:
    return {n["where"]: n["outcome"] for n in item.notes}


def test_a_form_in_the_middle_of_an_old_page() -> None:
    found, sections, page = run(body='<p>Before.</p>\n<p>[contact-form-7 id="50" title="Ask"]</p>\n<p>After.</p>')
    assert sections == [{"_type": "richText", "body": "Before."}, {"_type": "formLink", "form": found.entry["id"]}, {"_type": "richText", "body": "After."}], sections
    assert said(page)["[contact-form-7]"] == "adapted", page.notes


def test_a_form_that_is_named_by_its_hash() -> None:
    found, sections, _ = run(body='<p>[contact-form-7 id="abcdef0" title="Ask"]</p>')
    assert sections == [{"_type": "formLink", "form": found.entry["id"]}], sections


def test_a_form_that_is_gone_and_one_that_nobody_uses() -> None:
    found, sections, page = run(body='<p>Words.</p><p>[contact-form-7 id="51" title="Old"]</p>')
    assert sections == [{"_type": "richText", "body": "Words."}] and said(page)["[contact-form-7]"] == "reported", (sections, page.notes)
    assert found.entry is None and found.outcome == "excluded", found


def test_labels_and_kinds() -> None:
    found, _, _ = run('Your name\n[text* n class:big]\n\n<p>Ring me on</p>[tel t]\n[number people min:1]\n[submit]')
    assert bare(found.entry["body"]["fields"]) == [
        {"_type": "formField", "label": "Your name", "kind": "text", "required": True},
        {"_type": "formField", "label": "Ring me on", "kind": "phone", "required": False},
        {"_type": "formField", "label": "People", "kind": "number", "required": False},
    ], found.entry
    assert found.entry["body"]["submitLabel"] == {"en-US": "Send"}, found.entry
    assert said(found)["_form people"] == "reported" and "_form n" not in said(found), found.notes


def test_what_has_no_field_is_reported_and_not_dropped() -> None:
    found, _, _ = run('Name [text n] Which? [select which "A" "B"] [acceptance ok] I agree [/acceptance] We never share it. [submit "Go"] Thank you.', _mail_2={"active": True}, _additional_settings="demo_mode: on")
    said_all = " ".join(n["why"] for n in found.notes if n["outcome"] == "reported")
    assert len(found.entry["body"]["fields"]) == 1, found.entry
    for words in ('[select which "A" "B"]', "[acceptance ok]", "We never share it.", "Thank you.", "demo_mode: on", "a copy"):
        assert words in said_all, (words, said_all)


def test_the_address_it_went_to_is_in_the_report_and_not_in_the_entry() -> None:
    found, _, _ = run()
    assert "a@old.example" not in json.dumps(found.entry) and any("a@old.example" in n["why"] for n in found.notes), found


def test_a_form_with_nothing_that_can_be_asked_is_left_behind_and_stops_nothing() -> None:
    found, sections, page = run('[file f] [submit "Go"]')
    assert found.entry is None and found.outcome == "reported" and sections == [], (found, sections)
    assert said(page)["[contact-form-7]"] == "reported", page.notes


if __name__ == "__main__":
    tests = [test for name, test in list(globals().items()) if name.startswith("test_")]
    for test in tests:
        test()
    print(f"{len(tests)} tests of forms pass.")
