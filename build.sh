#!/bin/sh
# Construit les installateurs Joomla de Perlimpinpin Gallery dans dist/ :
#   pkg_perlimpinpingallery_v<version>_J6.zip          paquet (plugin + bouton + module) : c'est lui qui reçoit les mises à jour
#   plg_content_perlimpinpingallery_v<version>_J6.zip  plugin de contenu seul
#   plg_button_perlimpinpingallery_v<version>_J6.zip   bouton d'éditeur seul (nécessite le plugin de contenu)
#   mod_perlimpinpingallery_v<version>_J6.zip          module seul (nécessite le plugin de contenu)
# puis écrit le SHA-256 du paquet dans update-server/updates.xml.
# Usage : ./build.sh
set -e
cd "$(dirname "$0")"
./check-version.sh || { echo "Versions incohérentes : lancez ./set-version.sh X.Y.Z" >&2; exit 1; }
VERSION=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg_perlimpinpingallery.xml | head -n 1)
rm -rf dist && mkdir -p dist/tmp

for EXT in plg_content_perlimpinpingallery plg_button_perlimpinpingallery mod_perlimpinpingallery; do
	(cd "$EXT" && zip -q -r -X "../dist/${EXT}_v${VERSION}_J6.zip" . -x '*.DS_Store' -x '.git*')
	cp "dist/${EXT}_v${VERSION}_J6.zip" "dist/tmp/$EXT.zip"
done
cp pkg_perlimpinpingallery.xml dist/tmp/
cp -r language dist/tmp/
(cd dist/tmp && zip -q -X -r "../pkg_perlimpinpingallery_v${VERSION}_J6.zip" pkg_perlimpinpingallery.xml language plg_content_perlimpinpingallery.zip plg_button_perlimpinpingallery.zip mod_perlimpinpingallery.zip -x "*.DS_Store")
rm -rf dist/tmp

if command -v sha256sum >/dev/null 2>&1; then SUM=$(sha256sum "dist/pkg_perlimpinpingallery_v${VERSION}_J6.zip" | cut -d' ' -f1); else SUM=$(shasum -a 256 "dist/pkg_perlimpinpingallery_v${VERSION}_J6.zip" | cut -d' ' -f1); fi
sed -i.bak "s#<sha256>[^<]*</sha256>#<sha256>$SUM</sha256>#" update-server/updates.xml && rm -f update-server/updates.xml.bak
ls dist
echo "$SUM  dist/pkg_perlimpinpingallery_v${VERSION}_J6.zip"
