#!/usr/bin/env bash
#
# Builds the ready-to-install ZIP: the committed code plus vendor/ (runtime
# packages only, at the versions in composer.lock), so whoever installs it does
# not need Composer. Used by .github/workflows/release.yml; also runs by hand:
#
#     scripts/build-zip.sh [output.zip]
#
# Needs git, composer and zip. Uncommitted changes and local files such as .env
# or application/config/database.php never end up in the ZIP.

set -euo pipefail

name=codeigniter3-new
out="$(realpath -m "${1:-$name.zip}")"
root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# Development-only files are left out.
git -C "$root" archive --prefix="$name/" HEAD -- . \
	':(exclude).github' \
	':(exclude)scripts' \
	':(exclude)tests' \
	':(exclude)tests-app' \
	':(exclude)build-release.sh' \
	':(exclude)phpstan*' \
	':(exclude).php-cs-fixer.dist.php' \
	| tar -x -C "$work"

composer install --working-dir="$work/$name" \
	--no-dev --no-scripts --no-interaction --no-progress --prefer-dist --optimize-autoloader

rm -f "$out"
(cd "$work" && zip -qr -X "$out" "$name")
echo "Built $out ($(du -h "$out" | cut -f1))"
