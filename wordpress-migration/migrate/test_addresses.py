"""
Rules and menu items that the practice site does not have, and yours might.

    python migrate/test_addresses.py
"""

from __future__ import annotations

from convert import Converter
from source import Site

AT = "https://old.example"


class Small(Site):
    """A site with two pages, and the rules and menu items that a test gives it."""

    def __init__(self, rules: list[dict], links: list[dict]) -> None:
        self.records = [{"kind": "redirect", "id": n, "enabled": True, "is_pattern": False, "match": "url", "action": "url", "code": 301, "to": ""} | r for n, r in enumerate(rules)]
        self.info = {
            "address": AT, "language": "en-US", "front_page": 1, "posts_page": 0, "sticky": [], "shortcodes": [], "options": {},
            "archives": {"project": {"url": f"{AT}/projects/", "name": "Projects"}}, "menus": {"main": 9},
        }
        self.groups, self.attachments, self.users, self.files = {}, {}, {}, {}
        self.host, self.hosts, self.uploads, self.language = "old.example", {"old.example", "www.old.example"}, "/files/", "en-US"
        self.terms = {n: {"id": n, "type": "nav_menu", "name": name, "url": "", "slug": name, "count": 1, "meta": {}} for n, name in ((9, "Main"), (10, "Spare"))}
        self.posts = {1: self.page(1, "Home", "/"), 2: self.page(2, "Fees", "/fees/")}
        for n, link in enumerate(links, 100):
            meta = {f"_menu_item_{k}": v for k, v in ({"type": "custom", "object": "custom", "object_id": str(n), "menu_item_parent": "0", "url": ""} | link).items() if k not in ("title", "menu")}
            self.posts[n] = self.page(n, link.get("title", ""), f"/?p={n}") | {"type": "nav_menu_item", "order": n, "meta": meta, "terms": {"nav_menu": [link.get("menu", 9)]}}
        self.lists, self.languages = {"/projects/"}, ["en-US"]
        self.paths = {"/", "/fees/", "/projects/"}

    @staticmethod
    def page(number: int, title: str, path: str) -> dict:
        return {
            "kind": "post", "id": number, "type": "page", "status": "publish", "has_password": False, "slug": title.lower(), "title": title, "excerpt": "", "author": 0,
            "date_gmt": "2020-01-01 00:00:00", "parent": 0, "order": 0, "url": AT + path, "terms": {}, "content": "", "revisions": 0, "autosaves": 0,
            "blocks": [], "fields": [], "meta": {}, "html": {}, "damaged": [],
        }


def run(rules: list[dict] = [], links: list[dict] = []) -> tuple[dict, dict, list, dict]:
    """The redirects, what was said of the rules, the main menu, and the outcome of each of its items."""
    items = {i.source: i for i in Converter(Small(rules, links)).run()}
    made = {i.entry["body"]["from"]: i.entry["body"].get("to") for i in items.values() if i.entry and i.entry["type"] == "redirect"}
    said = {n["where"]: n["outcome"] for n in items["site:redirects"].notes} if rules else {}
    menu = items["singleton:siteNavigation"].entry["body"].get("main", []) if "singleton:siteNavigation" in items else []
    return made, said, menu, {i.source: i.outcome for i in items.values() if i.type == "nav_menu_item"}


def test_rules() -> None:
    made, said, _, _ = run([
        {"from": "/off/", "to": "/fees/", "enabled": False},
        {"from": "/phone/", "to": "/fees/", "match": "agent"},
        {"from": "/fees/", "to": "/"},
        {"from": "/dead/", "to": "/nowhere/"},
        {"from": "/same/", "to": "https://www.old.example/fees/#paying"},
        {"from": "/same/", "to": "/"},
        {"from": "/me/", "to": "/me/"},
        {"from": "/list/", "to": "/projects/"},
        {"from": "/away/", "to": "https://new.example/a?b=c", "code": 302},
        {"from": "^/(en|de)/x$", "to": "/fees/", "is_pattern": True},
        {"from": "/one/", "to": "/two/"}, {"from": "/two/", "to": "/three/"}, {"from": "/three/", "to": "/fees/"},
    ])
    assert made == {
        "/same/": "/fees/#paying", "/list/": "/projects/", "/away/": "https://new.example/a?b=c",
        "/one/": "/fees/", "/two/": "/fees/", "/three/": "/fees/",
    }, made
    assert said == {
        "/off/": "excluded", "/phone/": "reported", "/fees/": "reported", "/dead/": "reported", "/me/": "reported",
        "^/(en|de)/x$": "reported", "/one/": "adapted", "/two/": "adapted",
    }, said


def test_a_pattern_becomes_a_redirect_for_each_page_it_reached() -> None:
    made, _, _, _ = run([{"from": "^/shop/(.*)$", "to": "/$1", "is_pattern": True}, {"from": "/shop/fees/", "to": "/projects/"}])
    assert made == {"/shop/fees/": "/projects/"}, made
    made, _, _, _ = run([{"from": "/shop/(.*)", "to": "/$1", "is_pattern": True}])
    assert made == {"/shop/fees/": "/fees/"}, made


def test_menu_items() -> None:
    _, _, menu, outcomes = run(links=[
        {"title": "More", "url": "#"},
        {"title": "Fees", "url": "http://www.old.example/fees/", "menu_item_parent": "100"},
        {"title": "Elsewhere", "url": "https://new.example/", "target": "_blank"},
        {"type": "post_type", "object": "page", "object_id": "77"},
        {"title": "Moves up", "url": "/projects/", "menu_item_parent": "103"},
        {"title": "In a menu that is nowhere", "url": "/fees/", "menu": 10},
    ])
    assert [(i["label"]["en-US"], i.get("address"), "entry" in i, len(i.get("items", []))) for i in menu] == [
        ("More", None, False, 1), ("Elsewhere", "https://new.example/", False, 0), ("Moves up", "/projects/", False, 0),
    ], menu
    assert "entry" in menu[0]["items"][0], menu
    assert outcomes == {"post:100": "adapted", "post:101": "adapted", "post:102": "converted", "post:103": "reported", "post:104": "converted", "post:105": "excluded"}, outcomes


if __name__ == "__main__":
    tests = [test for name, test in list(globals().items()) if name.startswith("test_")]
    for test in tests:
        test()
    print(f"{len(tests)} tests of addresses and menus pass.")
