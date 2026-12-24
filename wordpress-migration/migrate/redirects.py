"""
Every old address that is not an address any more, and where it goes now.

Some are rules that somebody made, in a plugin. The rest were never written down: WordPress
sends an old slug on by itself, and answers at lists that this site does not have. Each one
becomes an entry, so the next front end has them too, and an editor can add one.

Every redirect goes straight to something that is there. A chain is made into one step, and a
rule that leads nowhere, or back to itself, is in the report and is not made.
"""

from __future__ import annotations

import re
from typing import TYPE_CHECKING, Any
from urllib.parse import urlsplit

from source import Site, plain

if TYPE_CHECKING:
    from convert import Converter

# Where the whole of a list is, for the lists WordPress made of a part of it: by stage, by
# post format, and of the posts that nobody chose a category for.
WHOLE = {"project_stage": "project", "post_format": "post", "category": "post"}

TEMPORARY = {302, 303, 307}


class Redirects:
    def __init__(self, converter: Converter) -> None:
        self.converter = converter
        self.site: Site = converter.site
        self.there = converter.paths()
        # From, to where, and why: a rule has no reason, because somebody made it.
        self.made: dict[str, dict[str, Any]] = {}

    def run(self) -> None:
        self.rules()
        self.old_slugs()
        self.lists()
        self.second_pages()
        self.short_links()
        for address, rule in self.made.items():
            item = self.converter.add(
                f"address:{address}", "redirect", address, "redirect", f"redirect-{'-'.join(re.findall(r'[a-z0-9]+', address.lower()))}",
                {"from": address, "to": rule["to"], "temporary": rule.get("temporary")},
            )
            if "why" in rule:
                item.note("adapted", "URL-03", address, f"{rule['why']} It goes to {rule['to']}.")

    # RULES
    # RULES
    # RULES

    def rules(self) -> None:
        records = [r for r in self.site.records if r["kind"] == "redirect"]
        if not records:
            return
        item = self.converter.summary("site:redirects", "redirect rules", "The redirect plugin's rules", "site-redirects")
        plain_rules: dict[str, dict[str, Any]] = {}
        patterns = []
        for rule in records:
            address = rule["from"]
            if not rule["enabled"]:
                item.note("excluded", "URL-03", address, "It is turned off.")
            elif rule["match"] != "url" or rule["action"] not in ("url", "error"):
                item.note("reported", "URL-03", address, "It asks about the visitor, or does more than redirect. The site would have to.")
            elif rule["is_pattern"]:
                patterns.append(rule)
            else:
                # The plugin uses the first rule that fits.
                plain_rules.setdefault(address, rule)

        for address, rule in plain_rules.items():
            if address in self.there:
                item.note("reported", "URL-03", address, "There is an entry at this address, and the rule hid it. The entry has it now.")
                continue
            if rule["action"] == "error":
                item.note("adapted", "URL-03", address, "It says that the page is gone, so the redirect goes nowhere.")
                self.made[address] = {"to": None}
                continue
            to, through = rule["to"], [address]
            while self.path(to) in plain_rules and self.path(to) not in self.there and self.path(to) not in through:
                through.append(self.path(to))
                to = plain_rules[through[-1]]["to"]
            if self.path(to) in through:
                item.note("reported", "URL-03", address, f"It goes round for ever: {' to '.join([*through, self.path(to)])}. Nobody has ever arrived, so it is not made.")
                continue
            if len(through) > 1:
                item.note("adapted", "URL-03", address, f"It went through {', '.join(through[1:])}. It goes straight to {to} now.")
            if self.goes_somewhere(item, address, to):
                self.made[address] = {"to": self.local(to), "temporary": True if rule["code"] in TEMPORARY else None}

        for rule in patterns:
            self.pattern(item, rule)

    def pattern(self, item: Any, rule: dict[str, Any]) -> None:
        """
        A rule for every address that begins one way. Only so many of them ever went anywhere, so
        it becomes one redirect for each, and needs no pattern in the site that reads them.
        """
        start = re.fullmatch(r"\^?(/[^()*+?\[\]\\|$^]*)\(\.[*+]\)\$?", rule["from"])
        end = re.fullmatch(r"(/[^$]*)\$1", rule["to"])
        if not start or not end:
            item.note("reported", "URL-03", rule["from"], f"A pattern that this cannot write out. It goes to {rule['to']}. Give it to the web host.")
            return
        made = 0
        for path in [*self.there]:
            address = start[1] + path.removeprefix(end[1])
            if path.startswith(end[1]) and path != end[1] and address not in self.made and address not in self.there:
                self.made[address] = {"to": path}
                made += 1
        item.note("adapted", "URL-03", rule["from"], f"A pattern. It is {made} redirects now, one for each entry it could reach.")

    def goes_somewhere(self, item: Any, address: str, to: str) -> bool:
        path = self.path(to)
        if path is None or path in self.there or path in self.site.lists:
            return True
        if path in self.converter.later_paths():
            self.converter.waiting["redirect to a page not handled yet"] += 1
        else:
            item.note("reported", "URL-03", address, f"It goes to {path}, which nobody can open, so it is not made.")
        return False

    def path(self, url: str) -> str | None:
        """The path, if it is on this site."""
        return self.site.path_of({"url": url}) if self.site.is_here(url) else None

    def local(self, url: str) -> str:
        """The address as this site writes it, with its query and its fragment."""
        return urlsplit(url)._replace(scheme="", netloc="").geturl() if self.site.is_here(url) else url

    # WHAT NOBODY WROTE DOWN
    # WHAT NOBODY WROTE DOWN
    # WHAT NOBODY WROTE DOWN

    def make(self, address: str, to: str | None, why: str) -> None:
        if to and address not in self.there and address not in self.made and address not in self.site.lists:
            self.made[address] = {"to": to, "why": why}

    def old_slugs(self) -> None:
        for post, path in self.entries("post"):
            if old := post["meta"].get("_wp_old_slug"):
                self.make(re.sub(r"[^/]+/?$", f"{old}/", path), path, "Its slug was changed, and WordPress sent people on.")

    def lists(self) -> None:
        """Lists of posts and projects by something that has no page of its own now."""
        places, own = self.converter.places(), self.site.language
        for number, user in self.site.users.items():
            for tag, url in user["pages"].items():
                person = places.get((self.converter.entry_id("user", number), tag))
                self.make(self.site.path_of({"url": url}), person or self.whole("post", tag), "The list of what one login wrote.")
        for number, term in self.site.terms.items():
            if not term["url"] or term["type"] == "nav_menu":
                continue
            address, tag = self.site.path_of(term), term.get("language") or own
            translates = ("term", number) in self.converter.languages.leader
            if ("term", number) in self.converter.same and not translates:
                self.make(address, places.get((self.converter.entry_id("term", number), tag)), f"The tag {plain(term['name'])!r} is one with another.")
            elif (term["count"] or translates) and ("term", number) not in self.converter.targets and term["type"] in WHOLE:
                self.make(address, self.whole(WHOLE[term["type"]], tag), "A list of some of them. The whole list has them all.")

    def whole(self, post_type: str, tag: str) -> str | None:
        if post_type == "post":
            front = self.site.posts.get(self.site.info["posts_page"])
            if front and tag != self.site.language:
                front = self.site.posts.get((front.get("translations") or {}).get(tag, 0), front)
            return self.site.path_of(front) if front else "/"
        archive = self.site.info["archives"].get(post_type)
        return self.site.path_of(archive) if archive else None

    def second_pages(self) -> None:
        for post, path in self.entries("post"):
            for n in range(post["content"].count("<!--nextpage-->")):
                self.make(f"{path}{n + 2}/", path, "It was in parts, and is whole now.")

    def short_links(self) -> None:
        """`/?p=106` answers for any post, so there is one for each that the site itself used."""
        for query, number in sorted(self.converter.by_number.items()):
            path = self.site.path_of(self.site.posts[number])
            self.make(f"/?{query}", path if path in self.there else None, "A link by number, which the site had in a body.")

    def entries(self, kind: str) -> list[tuple[dict[str, Any], str]]:
        """Each post that became an entry, and its address."""
        return [(p, self.site.path_of(p)) for n, p in self.site.posts.items() if self.site.path_of(p) in self.there and (kind, n) in self.converter.targets]
