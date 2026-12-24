#!/usr/bin/env python3
# /// script
# requires-python = ">=3.11"
# dependencies = ["coho-management-sdk>=2026.3.1,<2027", "keyring>=25", "pyyaml==6.0.3"]
# ///
"""
From data/site.jsonl, which the extractor wrote, to a branch in a Coho project:

    check      convert, and compare with expected/ and the traps in the manifest. No account needed
    expect     write expected/ again, after a change you meant
    assets     make the import branch if it is not there, and upload the files something uses
    load       convert, and post the types and then the entries
    drafts     put each thing that is not published on a branch of its own, made from the import branch
    verify     read every entry back, and compare it with what was sent
    report     what became of each item, as data/report.html and data/report.json

`assets`, `load`, `drafts`, and `verify` take --project, and nothing here guesses one. They sign in as
the `coho` command does, so `coho login` first, or set COHO_TOKEN and COHO_ACCOUNT.
"""

from __future__ import annotations

import argparse
import html
import json
import os
import re
import sys
import time
from collections import Counter
from pathlib import Path
from typing import Any

from convert import Converter, Item, definitions, later, strings
from source import Site

HERE = Path(__file__).resolve().parent.parent
DATA = HERE / "data"
EXPECTED = HERE / "expected"
LEDGER = HERE / "migrate" / "ledger.json"

# Each tier links to the ones before it, and to itself.
TIERS = ["category", "tag", "office", "teamMember", "project", "sharedSection", "form", "page", "blogPost", "siteNavigation", "siteSettings", "redirect"]
TRAITS = {"seo", "routable"}


def site() -> Site:
    path = DATA / "site.jsonl"
    if not path.exists():
        sys.exit("There is no data/site.jsonl. Run `make extract` first.")
    return Site(path)


def ledger() -> dict[str, Any]:
    return json.loads(LEDGER.read_text()) if LEDGER.exists() else {}


def remember(items: list[Item]) -> None:
    """The ID and slug each item was given, so that a later run cannot shuffle them."""
    given = {
        i.source: {"key": i.key, "id": i.entry["id"] if i.entry else None, "slug": (i.entry or i.asset)["slug"]}
        for i in items if i.entry or i.asset
    }
    LEDGER.write_text(json.dumps(ledger() | given, indent=1, ensure_ascii=False) + "\n")


# CHECK
# CHECK
# CHECK

def readable(items: list[Item]) -> dict[str, dict[str, Any]]:
    """Each entry with slugs where its IDs are, so that a person can review it. Drafts are in a folder of their own."""
    names = {i.entry["id"]: f"entry:{i.entry['slug']}" for i in items if i.entry}

    def walk(value: Any) -> Any:
        if isinstance(value, dict):
            return {k: walk(v) for k, v in value.items()}
        if isinstance(value, list):
            return [walk(v) for v in value]
        return names.get(value, value) if isinstance(value, str) else value

    return {
        ("drafts/" if i.branch else "") + (i.key or i.source.replace(":", "-")): ({"branch": i.branch} if i.branch else {}) | {"type": i.entry["type"], "slug": i.entry["slug"], "fields": walk(i.entry["body"])}
        for i in items if i.entry
    }


def check(args: argparse.Namespace) -> None:
    import yaml

    items = Converter(site(), ledger=ledger()).run()
    problems = []
    ours = readable(items)
    theirs = {str(p.relative_to(EXPECTED).with_suffix("")): json.loads(p.read_text()) for p in EXPECTED.rglob("*.json")}
    for key in sorted(ours.keys() | theirs.keys()):
        if ours.get(key) != theirs.get(key):
            what = "is not expected" if key not in theirs else "is missing" if key not in ours else "is not as expected"
            problems.append(f"{key} {what}: see expected/{key}.json")

    # Three of the posts are also in the blog samples, typed in by hand. They have to come out the same.
    sys.path.insert(0, str(HERE / "tools"))
    from fixture import SAMPLES, SHARED

    for key, path in SHARED.items():
        ours_too, by_hand = ours[key]["fields"], json.loads((SAMPLES / path).read_text())
        for name in ("title", "summary", "body", "publishedAt"):
            if ours_too.get(name) != by_hand[name]:
                problems.append(f"{key}: its {name} is not the one in {path}")

    # Every trap set on an item that was handled has to end the way its record says.
    by_key = {i.key: i for i in items if i.key}
    traps = 0
    for record in yaml.safe_load((HERE / "fixture" / "manifest.yaml").read_text())["records"]:
        for key in record.get("keys") or [record["key"]]:
            for trap in record.get("traps", []) if key in by_key else []:
                traps += 1
                item = by_key[key]
                # "the file" or "the project" is the whole item, and anything else is a row on it.
                got = {n["outcome"] for n in item.notes if n["where"] == trap["where"]} or {item.outcome if trap["where"].startswith("the ") else "converted"}
                if trap["expect"] not in got:
                    problems.append(f"{key}: the trap {trap['id']} should be {trap['expect']} at {trap['where']}, and is {', '.join(sorted(got))}")
    if problems:
        sys.exit("\n".join(problems))
    print(f"{len(ours)} entries are as expected, {len(SHARED)} match the blog samples, and {traps} traps ended as their records say.")


def expect(args: argparse.Namespace) -> None:
    converter = Converter(site(), ledger=ledger())
    items = converter.run()
    (EXPECTED / "drafts").mkdir(parents=True, exist_ok=True)
    for old in EXPECTED.rglob("*.json"):
        old.unlink()
    for key, entry in readable(items).items():
        (EXPECTED / f"{key}.json").write_text(json.dumps(entry, indent=2, ensure_ascii=False) + "\n")
    remember(items)
    print(f"Wrote {len(readable(items))} files in expected/, and the ledger.")


# COHO
# COHO
# COHO

def branch(args: argparse.Namespace, make: bool = False) -> Any:
    """The import branch in the project that was named, and never one that was not."""
    from coho_management_sdk import Coho

    if args.branch.startswith("v"):
        sys.exit("Import into a feature branch, and merge from it. A version branch is what gets released.")
    coho = Coho.from_profile()
    account = os.environ.get("COHO_ACCOUNT")
    if not account:
        accounts = coho.accounts()
        named = [a for a in accounts if args.account in (None, a.account_id, a.account_name)]
        if len(named) != 1:
            sys.exit("Which account? Name one with --account: " + ", ".join(a.account_name for a in accounts))
        account = named[0].account_id
    projects = coho.account(account).projects.list()
    project = next((p for p in projects if args.project in (p.id, p.name)), None)
    if not project:
        sys.exit(f"There is no project called {args.project}. Make it first: coho project create {args.project}")
    project = coho.account(account).project(project.id)
    if args.branch not in {b.name for b in project.branches.list()}:
        if not make:
            sys.exit(f"{args.project} has no branch {args.branch}. Run `assets` first.")
        project.branches.create(args.branch, from_ref=args.trunk, description="The WordPress import. Merge from it, never into it.")
        print(f"Made the branch {args.branch}, from {args.trunk}.")
    return coho, project, project.ref(args.branch)


def assets(args: argparse.Namespace) -> None:
    items = Converter(site(), ledger=ledger()).run()
    remember(items)
    _, project, ref = branch(args, make=True)
    ids, sent = upload(ref, [i for i in items if not i.branch])
    (DATA / "assets.json").write_text(json.dumps({"project": project.id, "branch": args.branch, "ids": ids}, indent=1))
    print(f"{sent} files uploaded, and {len(ids) - sent} there already.")


def upload(ref: Any, items: list[Item]) -> tuple[dict[str, str], int]:
    """The ID of each item's file on a branch, by its number in WordPress, and how many had to be sent."""
    wanted = [i for i in items if i.asset]
    here = {a.slug: a for a in ref.assets.iterate()} if wanted else {}
    ids: dict[str, str] = {}
    sent = 0
    for item in wanted:
        want = item.asset
        there = here.get(want["slug"])
        if there is None:
            there = ref.assets.upload(DATA / "uploads" / want["file"], slug=want["slug"], title=want["title"], alt=want["alt"])
            sent += 1
        elif there.file.sha256 != want["sha256"]:
            sys.exit(f"{want['slug']} is on the branch with other bytes. Replacing a file is not built yet.")
        ids[item.source.split(":")[1]] = there.id
    return ids, sent


def converted(args: argparse.Namespace, project_id: str, more: dict[str, str] | None = None) -> list[Item]:
    path = DATA / "assets.json"
    kept = json.loads(path.read_text()) if path.exists() else {}
    if (kept.get("project"), kept.get("branch")) != (project_id, args.branch):
        sys.exit("The files are not on this branch yet. Run `assets` first.")
    return Converter(site(), {int(k): v for k, v in (kept["ids"] | (more or {})).items()}, ledger()).run()


def put_types(ref: Any) -> Counter[str]:
    """
    The model in types/, through the same door as `coho type put`. The import takes types too,
    but as Coho stores them, with each trait by its ID, and these files name a trait by its slug.
    """
    from coho_management_sdk import NotFound

    counts: Counter[str] = Counter()
    for slug, definition in definitions().items():
        api = ref.traits if slug in TRAITS else ref.types
        try:
            there = api.get(slug)
        except NotFound:
            there = None
        if there and {k: v for k, v in there.definition.items() if k != "_slug"} == definition:
            counts["unchanged"] += 1
            continue
        api.put(slug, definition, if_match=there.etag if there else None)
        counts["updated" if there else "created"] += 1
    return counts


def load(args: argparse.Namespace) -> None:
    from coho_management_sdk import CohoError

    coho, project, ref = branch(args)
    items = converted(args, project.id)
    total: Counter[str] = Counter()

    def say(name: str, counts: Any) -> None:
        print(f"  {name:<16}" + "".join(f"{counts[k]:>6} {k}" for k in ("created", "updated", "unchanged")))

    try:
        total.update(types := put_types(ref))
        say("types", types)
        for tier in TIERS:
            entries = [i.entry for i in items if i.entry and not i.branch and i.entry["type"] == tier]
            for n in range(0, len(entries), args.batch):
                result = send(coho, ref, entries[n:n + args.batch])
                total.update({k: result[k] for k in ("created", "updated", "unchanged")})
                say(tier, result)
    except CohoError as e:
        sys.exit(f"Refused: {e}\n{json.dumps(e.problem, indent=1)[:2000]}")
    say("in all", total)


def drafts(args: argparse.Namespace) -> None:
    """
    Each thing that is not published, on a branch of its own. People finish a draft on its branch,
    so one that is there already is theirs, and is left alone.
    """
    coho, project, trunk = branch(args)
    items = converted(args, project.id)
    waiting = [i for i in items if i.entry and i.branch]
    # What they link to has to be there first.
    missing = {i.entry["id"] for i in items if i.entry and not i.branch} - {e.id for e in trunk.entries.iterate()}
    if waiting and missing:
        sys.exit(f"{len(missing)} published entries are not on {args.branch} yet. Run `load` first.")
    branches = {b.name for b in project.branches.list()}
    counts: Counter[str] = Counter()
    for item in waiting:
        ref = project.ref(item.branch)
        if item.branch not in branches:
            project.branches.create(item.branch, from_ref=args.branch, description=f"“{item.title or item.entry['body']['_name']}”, not published in WordPress. Merge it when it is ready.")
        elif item.entry["id"] in {e.id for e in ref.entries.iterate(type=item.entry["type"])}:
            counts["there already, and left alone"] += 1
            print(f"  {item.branch:<48} left alone")
            continue
        ids, _ = upload(ref, [i for i in items if i.asset and i.branch and int(i.source.split(":")[1]) in item.files])
        again = next(i for i in converted(args, project.id, ids) if i.source == item.source)
        send(coho, ref, [again.entry])
        got = {k: v for k, v in ref.entries.get(item.entry["id"]).fields.items() if k not in ("_slug", "_bodyAssets")}
        if got != again.entry["body"]:
            sys.exit(f"{item.branch}: what came back is not what was sent. Look at it in Coho before you go on.")
        counts["made"] += 1
        print(f"  {item.branch:<48} made")
    print(", ".join(f"{n} {what}" for what, n in counts.items()) or "Nothing is waiting to be published.")


def send(coho: Any, ref: Any, entries: list[dict[str, Any]]) -> dict[str, Any]:
    """One batch is one transaction, so sending it twice is the same as sending it once."""
    from coho_management_sdk import CohoError

    for attempt in range(6):
        try:
            return coho.transport.post(f"{ref.path}/backup", {"format": "coho-backup", "version": 1, "nodes": entries}).body
        except CohoError as e:
            if e.status not in (429, 502, 503, 504) or attempt == 5:
                raise
            time.sleep(2 ** attempt)
    raise AssertionError("unreachable")


def verify(args: argparse.Namespace) -> None:
    _, project, ref = branch(args)
    items = converted(args, project.id)
    assets_there = json.loads((DATA / "assets.json").read_text())["ids"]
    there = {e.id: e for e in ref.entries.iterate()}
    sent = {i.entry["id"]: i.entry for i in items if i.entry and not i.branch}
    problems = [f"{e['slug']} is not on the branch" for id_, e in sent.items() if id_ not in there]
    for id_, entry in sent.items():
        if id_ in there:
            got = {k: v for k, v in there[id_].fields.items() if k not in ("_slug", "_bodyAssets")}
            problems += [f"{entry['slug']}: {k} is not what was sent" for k in sorted(got.keys() | entry["body"].keys()) if got.get(k) != entry["body"].get(k)]
    # A body names a picture by its slug, and a site is only sent the ones that Coho wrote down.
    ids = {i.asset["slug"]: assets_there[i.source.split(":")[1]] for i in items if i.asset and not i.branch}
    pictures = 0
    for id_, entry in sent.items():
        named = {ids[slug] for text in strings(entry["body"]) for slug in re.findall(r"\]\(asset:([a-z0-9-]+)", text)}
        pictures += len(named)
        if id_ in there and named - set(there[id_].fields.get("_bodyAssets") or []):
            problems.append(f"{entry['slug']}: Coho did not record the files in its body, so a site cannot show them")
    if problems:
        sys.exit("\n".join(problems))
    print(f"{pictures} files named in bodies are recorded.")
    extra = len(there.keys() - sent.keys())
    print(f"{len(sent)} entries read back as they were sent." + (f" {extra} others are on the branch." if extra else ""))


# REPORT
# REPORT
# REPORT

def report(args: argparse.Namespace) -> None:
    source = site()
    converter = Converter(source, ledger=ledger())
    items = converter.run()
    done = {i.source for i in items}
    waiting = Counter(
        (later(r) if r["kind"] == "post" else None) or r.get("type", "unused attachment") for r in source.records
        if r["kind"] in ("post", "term", "attachment") and f"{r['kind']}:{r['id']}" not in done
    ) + converter.waiting
    counts = Counter(i.outcome for i in items)
    rows = [
        {
            "source": i.source, "type": i.type, "title": i.title, "outcome": i.outcome, "branch": i.branch or None, "slug": (i.entry or i.asset or {}).get("slug") or i.into or None,
            "edit": f"{args.wordpress or source.info['address']}/wp-admin/{screen}" if (screen := edit_screen(i)) else None,
            "notes": i.notes,
        }
        for i in items
    ]
    lost = converter.lost()
    (DATA / "report.json").write_text(json.dumps({"counts": counts, "not_handled_yet": waiting, "lost_addresses": lost, "items": rows}, indent=1, ensure_ascii=False))
    (DATA / "report.html").write_text(page(source, counts, waiting, lost, rows))

    print(", ".join(f"{counts[o]} {o}" for o in ("converted", "adapted", "reported", "excluded")))
    for i in items:
        for n in i.notes if i.outcome == "reported" else []:
            if n["outcome"] == "reported":
                print(f"  {i.title}: {n['where'] + ': ' if n['where'] else ''}{n['why']}")
    if alone := sum(1 for i in items if i.entry and i.branch):
        print(f"{alone} are not published, and each waits on a branch of its own.")
    if waiting:
        print("Not handled yet: " + ", ".join(f"{n} {t}" for t, n in waiting.most_common()))
    if lost:
        print("Old addresses with nothing at them: " + ", ".join(lost))
    print("All of it is in data/report.html.")


def edit_screen(item: Item) -> str | None:
    """Where in WordPress a person can fix it."""
    kind, _, number = item.source.partition(":")
    if item.type == "nav_menu_item":
        return "nav-menus.php"
    if kind in ("post", "attachment"):
        return f"post.php?post={number}&action=edit"
    screens = {
        "site:redirects": "tools.php?page=redirection.php", "site:widgets": "widgets.php",
        "site:titles": "admin.php?page=wpseo_page_settings", "singleton:siteSettings": "options-general.php",
    }
    return f"user-edit.php?user_id={number}" if kind == "user" else screens.get(item.source)


def page(source: Site, counts: Counter[str], waiting: Counter[str], lost: list[str], rows: list[dict[str, Any]]) -> str:
    e = html.escape
    body = []
    for outcome in ("reported", "adapted", "excluded", "converted"):
        some = [r for r in rows if r["outcome"] == outcome]
        body.append(f"<h2>{outcome.capitalize()} <small>{len(some)}</small></h2><table>")
        for r in some:
            title = f'<a href="{e(r["edit"])}">{e(r["title"])}</a>' if r["edit"] else e(r["title"])
            notes = "".join(f"<li><b>{e(n['outcome'])}</b> <code>{e(n['pattern'])}</code> {e(n['where'])} {e(n['why'])}</li>" for n in r["notes"])
            body.append(f"<tr><td>{title}<td>{e(r['type'])}<td>{e(r['slug'] or '')}<td><ul>{notes}</ul>")
        body.append("</table>")
    left = ", ".join(f"{n} {e(t)}" for t, n in waiting.most_common())
    return f"""<!doctype html><html lang="en"><meta charset="utf-8"><title>What moved</title>
<style>body{{font:16px/1.5 system-ui;margin:2rem auto;max-width:70rem;padding:0 1rem}}td{{vertical-align:top;padding:.4rem 1rem .4rem 0;border-top:1px solid #ddd}}ul{{margin:0;padding-left:1rem}}small{{color:#666}}</style>
<h1>What moved from {e(html.unescape(source.info['name']))}</h1>
<p>{len(rows)} items: {", ".join(f"{counts[o]} {o}" for o in ("converted", "adapted", "reported", "excluded"))}.{f" Not handled yet: {left}." if left else ""}</p>
{f"<p>Old addresses with nothing at them: {', '.join(f'<code>{e(a)}</code>' for a in lost)}.</p>" if lost else ""}
{"".join(body)}</html>
"""


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    steps = parser.add_subparsers(dest="step", required=True)
    for name in ("check", "expect"):
        steps.add_parser(name)
    steps.add_parser("report").add_argument("--wordpress", help="where to open the edit screens, if not at the site's own address")
    for name in ("assets", "load", "drafts", "verify"):
        p = steps.add_parser(name)
        p.add_argument("--project", required=True, help="its name or ID")
        p.add_argument("--account", help="its name or ID, if you belong to more than one")
        p.add_argument("--branch", default="import/wordpress")
        p.add_argument("--trunk", default="v0.0.x", help="what the branch is made from")
        p.add_argument("--batch", type=int, default=250)
    args = parser.parse_args()
    {"check": check, "expect": expect, "assets": assets, "load": load, "drafts": drafts, "verify": verify, "report": report}[args.step](args)


if __name__ == "__main__":
    main()
