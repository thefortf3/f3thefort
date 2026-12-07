#!/usr/bin/env bash
# Prints updates.json for a release: each package's version and its zip's download address. The
# plugins and the theme read it from the latest release (their includes/github-updates.php).
# Usage: scripts/release-manifest.sh <tag> > dist/updates.json
set -euo pipefail
cd "$(dirname "$0")/.."
TAG="${1:?usage: release-manifest.sh <tag>}"
BASE="https://github.com/thefortf3/f3thefort/releases/download/$TAG"
field() { sed -n "s/^[ *]*$2:[[:space:]]*\([^[:space:]]*\).*/\1/p" "$1" | head -1; }
entry() { # key, header file, zip
  printf '  "%s": { "version": "%s", "requires": "%s", "requires_php": "%s", "package": "%s/%s" }' \
    "$1" "$(field "$2" Version)" "$(field "$2" 'Requires at least')" "$(field "$2" 'Requires PHP')" "$BASE" "$3"
}
{
  printf '{\n  "tag": "%s",\n' "$TAG"
  entry fort-weekly wordpress-plugin/fort-weekly/fort-weekly.php fort-weekly.zip; printf ',\n'
  entry fort-stats wordpress-plugin/fort-stats/fort-stats.php fort-stats.zip; printf ',\n'
  entry fort wordpress-theme/fort/style.css fort-theme.zip; printf '\n}\n'
}
