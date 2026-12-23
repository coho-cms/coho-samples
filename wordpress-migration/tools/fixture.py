#!/usr/bin/env python3
# /// script
# requires-python = ">=3.11"
# dependencies = ["pyyaml==6.0.3"]
# ///
"""
Holds the manifest to the site. It reads what the site says about itself, as `make` hands it
over, and either checks it or writes the readable copy:

    check      every item has a record, every pattern has an item and a test, and the posts
               shared with the blog samples say what the samples say
    content    fixture/CONTENT.md, from the manifest and the site

Both take a folder with keys.json, tests.json, and shared.json in it.
"""

from __future__ import annotations

import html
import json
import re
import sys
from pathlib import Path

import yaml

HERE = Path(__file__).resolve().parent.parent
FIXTURE = HERE / "fixture"
SAMPLES = HERE.parent / "php" / "cli-laravel-blog" / "entries"
OUTCOMES = {"converted", "adapted", "reported", "excluded"}
SHARED = {
    "post-elm-street": "blog-posts/elm-street-drainage.json",
    "post-roundabout": "blog-posts/roundabout-second-opinion.json",
    "post-civil-works": "photo-galleries/civil-works-from-above.json",
}
ERAS = [
    (2014, "2014: the founders"), (2017, "2017: the office manager"), (2019, "2019: the block editor"),
    (2021, "2021: the agency"), (2023, "2023: the portfolio"), (2024, "2024: Leipzig"), (2026, "2026: before the move"),
]


def load(name: str):
    return yaml.safe_load((FIXTURE / name).read_text())


def keys_of(record: dict) -> list[str]:
    return record.get("keys") or [record["key"]]


# CHECK
# CHECK
# CHECK

def check(site: dict, tests: dict, shared: dict) -> list[str]:
    registry, manifest = load("patterns.yaml"), load("manifest.yaml")
    patterns, articles = registry["patterns"], set(registry["articles"])
    problems: list[str] = []
    seen: dict[str, int] = {}
    traps: set[str] = set()
    used: set[str] = set()

    for record in manifest["records"]:
        name = keys_of(record)[0]
        for key in keys_of(record):
            seen[key] = seen.get(key, 0) + 1
        for field in ("patterns", "story", "why"):
            if not record.get(field):
                problems.append(f"{name} has no {field}")
        for pattern in record.get("patterns", []):
            used.add(pattern)
            if pattern not in patterns:
                problems.append(f"{name} names {pattern}, which is not in patterns.yaml")
        for article in record.get("articles", []):
            if article not in articles:
                problems.append(f"{name} names the article {article}, which is not in patterns.yaml")
        for trap in record.get("traps", []):
            if trap["expect"] not in OUTCOMES:
                problems.append(f"{name}: the trap {trap['id']} ends in {trap['expect']}, which is not an outcome")
            if trap["id"] in traps:
                problems.append(f"{name}: there are two traps called {trap['id']}")
            traps.add(trap["id"])

    problems += [f"{key} has {n} records" for key, n in seen.items() if n > 1]
    problems += [f"{key} is on the site, and has no record" for key in site if key not in seen]
    problems += [f"{key} has a record, and is not on the site" for key in seen if key not in site]

    for name, pattern in patterns.items():
        if pattern.get("planned"):
            if name in used:
                problems.append(f"{name} is marked as planned, and a record uses it")
            continue
        if name not in used:
            problems.append(f"{name} has nothing on the site")
        if name not in tests:
            problems.append(f"{name} has no test in tests/storage.php")
    problems += [f"tests/storage.php has {name}, which is not in patterns.yaml" for name in tests if name not in patterns]
    problems += [f"{name}: {claim}: does not hold" for name, claims in tests.items() for claim, holds in claims.items() if not holds]

    for key, path in SHARED.items():
        problems += compare(key, shared[key]["row"], json.loads((SAMPLES / path).read_text()))
    return problems


def compare(key: str, row: dict, entry: dict) -> list[str]:
    """A shared post, against the entry the blog samples load: the same words, and the same time."""
    body = re.sub(r"<!--.*?-->", "", row["post_content"], flags=re.S)
    body = re.sub(r"<h2[^>]*>", "## ", body)
    body = re.sub(r"</?strong>", "**", body)
    body = html.unescape(re.sub(r"<[^>]+>", "", body))
    pairs = {
        "title": (html.unescape(row["post_title"]), entry["title"]["en-US"]),
        "summary": (html.unescape(row["post_excerpt"]), entry["summary"]["en-US"]),
        "body": (" ".join(body.split()), " ".join(entry["body"]["en-US"].split())),
        "date": (row["post_date_gmt"].replace(" ", "T") + "Z", entry["publishedAt"]),
    }
    return [f"{key}: its {field} is not the samples' {field}" for field, (ours, theirs) in pairs.items() if ours != theirs]


# CONTENT.MD
# CONTENT.MD
# CONTENT.MD

def era_of(records_keys: list[str], site: dict) -> str:
    item = site[records_keys[0]]
    if item["type"] in ("category", "post_tag", "sector", "project_stage"):
        return "Terms"
    if item["type"] in ("nav_menu", "nav_menu_item"):
        return "Menus"
    if item["type"] in ("comment", "user", "setting"):
        return {"comment": "Comments", "user": "People", "setting": "Settings"}[item["type"]]
    year = min(int(item["date"][:4]), 2026)
    return [title for start, title in ERAS if start <= year][-1]


def content(site: dict) -> str:
    registry, manifest = load("patterns.yaml"), load("manifest.yaml")
    groups: dict[str, list[dict]] = {}
    by_pattern: dict[str, list[str]] = {}
    for record in manifest["records"]:
        groups.setdefault(era_of(keys_of(record), site), []).append(record)
        for pattern in record["patterns"]:
            by_pattern.setdefault(pattern, []).extend(keys_of(record))

    out = [
        "# What is on the site, and why",
        "",
        "Made by `make content` from [manifest.yaml](manifest.yaml) and the site itself. Change those, not this.",
        "",
        "## By pattern",
        "",
        "| Pattern | What it is | How WordPress keeps it | Where to look |",
        "|---|---|---|---|",
    ]
    for name, pattern in registry["patterns"].items():
        keys = by_pattern.get(name, [])
        where = f"*{pattern['planned']}*" if pattern.get("planned") else ", ".join(f"`{key}`" for key in keys[:4]) + (f", and {len(keys) - 4} more" if len(keys) > 4 else "")
        kept = re.sub(r"([<>|])", r"\\\1", pattern["wordpress"].replace("&", "&amp;"))
        out.append(f"| {name} | {pattern['name']} | {kept} | {where} |")

    order = ["People", *(title for _, title in ERAS), "Terms", "Menus", "Comments", "Settings"]
    for group in order:
        if group not in groups:
            continue
        out += ["", f"## {group}"]
        for record in groups[group]:
            keys = keys_of(record)
            item = site[keys[0]]
            title = html.unescape(item["title"]).strip() if len(keys) == 1 else ""
            out += ["", f"### `{keys[0]}`" + (f" and {len(keys) - 1} more" if len(keys) > 1 else "")]
            facts = [item["type"], item["status"], item["date"], f"number {item['id']}" if item["id"] and len(keys) == 1 else ""]
            out += ["", (f"“{title}”: " if title else "") + ", ".join(fact for fact in facts if fact) + ". Patterns: " + ", ".join(record["patterns"]) + "."]
            if len(keys) > 1:
                out += ["", "Also " + ", ".join(f"`{key}`" for key in keys[1:]) + "."]
            out += ["", record["story"].strip(), "", f"**Why it is here.** {record['why'].strip()}"]
            if record.get("traps"):
                out.append("")
                out += [f"- Trap `{trap['id']}`, in {trap['where'].replace('<', chr(92) + '<')}: should end as **{trap['expect']}**." for trap in record["traps"]]
    return "\n".join(out) + "\n"


def main() -> int:
    if len(sys.argv) != 3 or sys.argv[1] not in ("check", "content"):
        print(__doc__)
        return 2
    read = lambda name: json.loads((Path(sys.argv[2]) / name).read_text())
    site = read("keys.json")
    if sys.argv[1] == "content":
        (FIXTURE / "CONTENT.md").write_text(content(site))
        print("Wrote fixture/CONTENT.md")
        return 0

    tests = read("tests.json")
    problems = check(site, tests, read("shared.json"))
    if not problems and (FIXTURE / "CONTENT.md").read_text() != content(site):
        problems.append("fixture/CONTENT.md is out of date: run `make content`")
    for problem in problems:
        print(f"  {problem}", file=sys.stderr)
    if problems:
        return 1
    claims = sum(len(claims) for claims in tests.values())
    print(f"{len(site)} items have a record, {len(tests)} patterns hold in {claims} checks, and the shared posts match the samples.")
    return 0


if __name__ == "__main__":
    sys.exit(main())
