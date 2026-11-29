#!/usr/bin/env bash
# Sync plugin files to WordPress.org SVN (trunk) and optionally tag + commit.
# Usage: ./deploy-svn.sh          -> sync to trunk, show svn status (no commit)
#        ./deploy-svn.sh --commit -> sync, tag Stable tag version, svn commit
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SVN="$DIR/.wporg-svn"
VERSION="$(grep -i '^Stable tag:' "$DIR/readme.txt" | awk '{print $3}')"

[ -d "$SVN/.svn" ] || { echo "No SVN checkout in $SVN" >&2; exit 1; }
svn update -q "$SVN"

rsync -a --delete \
  --exclude='.git' --exclude='.gitignore' --exclude='.wporg-svn' \
  --exclude='.idea' --exclude='.vscode' \
  --exclude='README.md' --exclude='deploy-svn.sh' --exclude='.wordpress-org' \
  "$DIR/" "$SVN/trunk/"

mkdir -p "$SVN/assets"
rsync -a --delete "$DIR/.wordpress-org/" "$SVN/assets/"

# The directory reads readme.txt from the Stable tag, so keep it in sync.
[ -d "$SVN/tags/$VERSION" ] && cp "$DIR/readme.txt" "$SVN/tags/$VERSION/readme.txt"

cd "$SVN"
svn status | { grep '^?' || true; } | awk '{print $2}' | xargs -r svn add -q
svn status | { grep '^!' || true; } | awk '{print $2}' | xargs -r svn rm -q

if [ "${1:-}" != "--commit" ]; then
  svn status
  echo "Version: $VERSION. Dry sync done. Run with --commit to publish."
  exit 0
fi

if [ ! -d "tags/$VERSION" ]; then
  svn cp -q trunk "tags/$VERSION"
fi
svn ci -m "Release $VERSION"
