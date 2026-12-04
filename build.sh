#!/bin/sh
# Construit le paquet d'installation Joomla de SIG-Plus.
# Usage : ./build.sh   ->   dist/pkg_sigplus_v<version>_J6.zip
set -e
cd "$(dirname "$0")"
./check-version.sh || { echo "Versions incohérentes : lancez ./set-version.sh X.Y.Z" >&2; exit 1; }
VERSION=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg_sigplus.xml | head -n 1)
rm -rf dist/tmp && mkdir -p dist/tmp
for EXT in plg_content_sigplus plg_button_sigplus mod_sigplus; do
	(cd "$EXT" && zip -q -r -X "../dist/tmp/$EXT.zip" . -x '*.DS_Store' -x '.git*')
done
cp pkg_sigplus.xml dist/tmp/
cp -r language dist/tmp/
rm -f "dist/pkg_sigplus_v${VERSION}_J6.zip"
(cd dist/tmp && zip -q -X "../pkg_sigplus_v${VERSION}_J6.zip" pkg_sigplus.xml language plg_content_sigplus.zip plg_button_sigplus.zip mod_sigplus.zip -r -x "*.DS_Store")
rm -rf dist/tmp
echo "dist/pkg_sigplus_v${VERSION}_J6.zip"
if command -v sha256sum >/dev/null 2>&1; then
	sha256sum "dist/pkg_sigplus_v${VERSION}_J6.zip"
else
	shasum -a 256 "dist/pkg_sigplus_v${VERSION}_J6.zip"
fi
