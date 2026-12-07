#!/usr/bin/env bash
# Checks before a release (the Release workflow runs it; it's safe to run locally too):
#   - the tag is on master;
#   - the three copies of the GitHub updater are identical;
#   - each package has the Update URI header, and its header version matches its constant;
#   - each package that changed since the previous release has a higher version.
# Usage: scripts/release-check.sh <tag>
set -euo pipefail
cd "$(dirname "$0")/.."
TAG="${1:?usage: release-check.sh <tag>}"
fail() { echo "release-check: $*" >&2; exit 1; }

[[ "$TAG" =~ ^v[0-9]{4}\.[0-9]{2}\.[0-9]{2}(\.[0-9]+)?$ ]] || fail "tag $TAG isn't like v2026.12.07 (or v2026.12.07.2)"
git rev-parse -q --verify "refs/tags/$TAG" >/dev/null || fail "no tag $TAG"
git fetch -q origin master 2>/dev/null || true
git merge-base --is-ancestor "$TAG" origin/master || fail "$TAG isn't on master"

U=wordpress-plugin/fort-weekly/includes/github-updates.php
cmp -s "$U" wordpress-plugin/fort-stats/includes/github-updates.php || fail "fort-stats's github-updates.php differs from fort-weekly's"
cmp -s "$U" wordpress-theme/fort/inc/github-updates.php || fail "the theme's github-updates.php differs from fort-weekly's"

# name | folder | header file | file with the version constant | constant
PACKAGES="fort-weekly|wordpress-plugin/fort-weekly|fort-weekly.php|fort-weekly.php|FORT_WEEKLY_VERSION
fort-stats|wordpress-plugin/fort-stats|fort-stats.php|fort-stats.php|FORT_STATS_VERSION
fort|wordpress-theme/fort|style.css|functions.php|FORT_THEME_VERSION"

header_version() { git show "$1:$2" 2>/dev/null | sed -n 's/^[ *]*Version:[[:space:]]*\([0-9.]*\).*/\1/p' | head -1; }

PREV="$(git describe --tags --abbrev=0 --match 'v*' "$TAG^" 2>/dev/null || true)"
while IFS='|' read -r name dir header constfile const; do
  v="$(header_version "$TAG" "$dir/$header")"
  [ -n "$v" ] || fail "$name: no Version in $dir/$header"
  git show "$TAG:$dir/$header" | grep -q 'Update URI:[[:space:]]*https://github.com/thefortf3/f3thefort' || fail "$name: no Update URI header"
  git show "$TAG:$dir/$constfile" | grep -q "define( '$const', '$v' )" || fail "$name: $const isn't $v (the header's version)"
  if [ -n "$PREV" ] && ! git diff --quiet "$PREV" "$TAG" -- "$dir"; then
    old="$(header_version "$PREV" "$dir/$header")"
    if [ -n "$old" ] && [ "$(printf '%s\n%s\n' "$old" "$v" | sort -V | tail -1)" != "$v" -o "$old" = "$v" ]; then
      fail "$name changed since $PREV but its version is still $v (was $old): bump it"
    fi
  fi
  echo "$name $v"
done <<< "$PACKAGES"
echo "release-check: ok (previous release: ${PREV:-none})"
