#!/usr/bin/env bash
# Bouwt de overstap-zip voor sites die nog op plugin 3.5 of ouder staan (zie overstap.php).
# Gebruik: wordpress/overstap/bouw.sh <map-voor-de-zip> <versie van Flipwork Core>
# De oude naam komt uit includes/overstap.php van de plugin, zodat die maar op één plek staat.
set -euo pipefail
doel=$(realpath -m "$1"); versie="$2"
hier=$(cd "$(dirname "$0")" && pwd)
wp="$hier/.."
oud=$(grep -oE "FLIPWORK_OUDE_NAAM = '[a-z]+'" "$wp/plugin/flipwork-core/includes/overstap.php" | cut -d"'" -f2)
if [ -z "$oud" ]; then echo "Oude naam niet gevonden in includes/overstap.php" >&2; exit 1; fi
werk=$(mktemp -d)
map="$werk/$oud-core"
mkdir -p "$map" "$doel"
sed "s/^\( \* Version: *\)0\.0\.0/\1$versie/" "$hier/overstap.php" > "$map/$oud-core.php"
grep -q "Version: *$versie" "$map/$oud-core.php"
cp -r "$wp/plugin/flipwork-core" "$map/flipwork-core"
cp -r "$wp/thema/flipwork" "$map/flipwork"
(cd "$werk" && zip -qr "$doel/$oud-core-$versie.zip" "$oud-core" -x '*.DS_Store' '*/.git*')
rm -rf "$werk"
echo "$doel/$oud-core-$versie.zip"
