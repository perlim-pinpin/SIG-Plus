#!/bin/sh
# Change la version de Perlimpinpin Gallery partout (manifestes, constantes PHP, en-têtes @version, NOTICE).
# Usage : ./set-version.sh 1.9.0 [AAAA-MM-JJ]
set -e
cd "$(dirname "$0")"
NEW="$1"
DATE="${2:-$(date +%Y-%m-%d)}"
case "$NEW" in
	[0-9]*.[0-9]*.[0-9]*) ;;
	*) echo "Usage : $0 X.Y.Z [AAAA-MM-JJ]" >&2; exit 1 ;;
esac

# manifestes Joomla : <version> et <creationDate>
for F in pkg_perlimpinpingallery.xml plg_content_perlimpinpingallery/perlimpinpingallery.xml plg_button_perlimpinpingallery/perlimpinpingallery.xml mod_perlimpinpingallery/mod_perlimpinpingallery.xml; do
	sed -i.bak -e "s|<version>[^<]*</version>|<version>$NEW</version>|" \
		-e "s|<creationDate>[^<]*</creationDate>|<creationDate>$DATE</creationDate>|" "$F"
done

# constantes PHP (le module vérifie que sa version est celle du plugin)
sed -i.bak "s|define('PERLIMPINPINGALLERY_VERSION', '[^']*')|define('PERLIMPINPINGALLERY_VERSION', '$NEW')|" plg_content_perlimpinpingallery/core/version.php
sed -i.bak "s|define('PERLIMPINPINGALLERY_VERSION_PLUGIN', '[^']*')|define('PERLIMPINPINGALLERY_VERSION_PLUGIN', '$NEW')|" plg_content_perlimpinpingallery/src/Extension/PerlimpinpinGallery.php
sed -i.bak "s|define('PERLIMPINPINGALLERY_VERSION_MODULE', '[^']*')|define('PERLIMPINPINGALLERY_VERSION_MODULE', '$NEW')|" mod_perlimpinpingallery/src/Dispatcher/Dispatcher.php

# liens de téléchargement directs (un dossier ne peut pas être listé par le serveur : « Forbidden ») : numéro de version du paquet
sed -i.bak -E "/^Téléchargement :/s/_v[0-9]+\.[0-9]+\.[0-9]+_J6/_v$NEW"'_J6/g' update-server/changelog.html
sed -i.bak -E "/Download the file|Téléchargez le ou les/s/_v[0-9]+\.[0-9]+\.[0-9]+_J6/_v$NEW"'_J6/g' README.md README.fr.md

# en-têtes @version : tous les fichiers de Perlimpinpin Gallery qui portent l'en-tête type (« @package   Perlimpinpin Gallery »)
# PHP/JS/CSS (« * @version »), JS compressés (« @version »), langues (« ; @version »), SQL (« -- @version »).
# Les bibliothèques tierces n'ont pas cet en-tête : elles ne sont pas touchées.
for F in $(grep -rl --include='*.php' --include='*.js' --include='*.css' --include='*.ini' --include='*.sql' -e '@package   Perlimpinpin Gallery' plg_content_perlimpinpingallery plg_button_perlimpinpingallery mod_perlimpinpingallery language); do
	sed -i.bak -E "1,20s/^((\* |; |-- )?@version +)[0-9]+\.[0-9]+\.[0-9]+/\1$NEW/" "$F"
done
for F in NOTICE.txt plg_content_perlimpinpingallery/NOTICE.txt plg_button_perlimpinpingallery/NOTICE.txt mod_perlimpinpingallery/NOTICE.txt; do
	[ -f "$F" ] && sed -i.bak -E "s|– version [0-9]+\.[0-9]+\.[0-9]+|– version $NEW|" "$F"
done

# fichier de mises à jour : version, nom du zip et intitulé
for F in update-server/updates.xml; do
	[ -f "$F" ] && sed -i.bak -E -e "s|<version>[^<]*</version>|<version>$NEW</version>|" \
		-e "s|_v[0-9]+\.[0-9]+\.[0-9]+_J6\.zip|_v${NEW}_J6.zip|" \
		-e "s|Perlimpinpin Gallery [0-9]+\.[0-9]+\.[0-9]+|Perlimpinpin Gallery $NEW|g" "$F"
done

find . -name '*.bak' -delete
echo "Version $NEW ($DATE) appliquée. Reste à compléter CHANGELOG.md et update-server/changelog.xml, puis ./build.sh."
./check-version.sh
