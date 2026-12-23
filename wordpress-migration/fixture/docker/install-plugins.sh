#!/usr/bin/env bash
# Downloads every plugin in the lock file at once, checks each zip, and unpacks it.
#
#   install-plugins.sh <lock-file> <plugins-dir>

set -euo pipefail

lock="$1"
plugins="$2"
work="$(mktemp -d)"
pids=()

fetch() {
  local slug="$1" version="$2" sha="$3" zip="$work/$1.zip"
  curl -fsSL --retry 3 -o "$zip" "https://downloads.wordpress.org/plugin/$slug.$version.zip"
  echo "$sha  $zip" | sha256sum --check --quiet
  php -r '$z = new ZipArchive; exit($z->open($argv[1]) === true && $z->extractTo($argv[2]) ? 0 : 1);' "$zip" "$plugins"
  echo "$slug $version"
}

while read -r slug version sha; do
  fetch "$slug" "$version" "$sha" &
  pids+=("$!")
done < <(grep -Ev '^(#|$)' "$lock")

for pid in "${pids[@]}"; do
  wait "$pid"
done
rm -rf "$work"
