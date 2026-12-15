#!/usr/bin/env bash
# Build the installable ZIP from tracked plugin files in the current commit.
set -euo pipefail
cd "$(dirname "$0")/.."

if ! git diff --quiet HEAD -- openprofile-cards; then
    echo "The plugin has uncommitted changes. Commit them before packaging." >&2
    exit 1
fi

version=$(php -r '
    $dir = "openprofile-cards/";
    $php = file_get_contents($dir."openprofile-cards.php");
    $readme = file_get_contents($dir."readme.txt");
    $block = json_decode(file_get_contents($dir."block/block.json"), true, 512, JSON_THROW_ON_ERROR);
    $matches = preg_match("/^ \\* Version: ([0-9]+\\.[0-9]+\\.[0-9]+)$/m", $php, $v)
        && preg_match("/^const VERSION = \\x27([^\\x27]+)\\x27;$/m", $php, $code)
        && preg_match("/^Stable tag: (.+)$/m", $readme, $tag);
    if (!$matches || $v[1] !== $code[1] || $v[1] !== $tag[1] || $v[1] !== $block["version"]) {
        fwrite(STDERR, "Plugin versions are missing or inconsistent.\n");
        exit(1);
    }
    echo $v[1];')

if [[ $# -gt 0 && "$1" != "v$version" ]]; then
    echo "The release tag must match v$version." >&2
    exit 1
fi

mkdir -p dist
file="dist/openprofile-cards-$version.zip"
git archive --format=zip --output="$file" HEAD -- openprofile-cards
unzip -tq "$file" >/dev/null
unzip -p "$file" openprofile-cards/openprofile-cards.php | cmp - openprofile-cards/openprofile-cards.php
echo "$file"
