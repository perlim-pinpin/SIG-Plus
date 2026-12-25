#!/bin/sh
# Change la version de SIG-Plus partout (manifestes, constantes PHP, en-têtes @version, NOTICE).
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
for F in pkg_sigplus.xml plg_content_sigplus/sigplus.xml plg_button_sigplus/sigplus.xml mod_sigplus/mod_sigplus.xml; do
	sed -i.bak -e "s|<version>[^<]*</version>|<version>$NEW</version>|" \
		-e "s|<creationDate>[^<]*</creationDate>|<creationDate>$DATE</creationDate>|" "$F"
done

# constantes PHP (le module vérifie que sa version est celle du plugin)
sed -i.bak "s|define('SIGPLUS_VERSION', '[^']*')|define('SIGPLUS_VERSION', '$NEW')|" plg_content_sigplus/core/version.php
sed -i.bak "s|define('SIGPLUS_VERSION_PLUGIN', '[^']*')|define('SIGPLUS_VERSION_PLUGIN', '$NEW')|" plg_content_sigplus/src/Extension/Sigplus.php
sed -i.bak "s|define('SIGPLUS_VERSION_MODULE', '[^']*')|define('SIGPLUS_VERSION_MODULE', '$NEW')|" mod_sigplus/src/Dispatcher/Dispatcher.php

# en-têtes @version : tous les fichiers de SIG-Plus qui portent l'en-tête type (« @package   SIG-Plus »)
# PHP/JS/CSS (« * @version »), JS compressés (« @version »), langues (« ; @version »), SQL (« -- @version »).
# Les bibliothèques tierces n'ont pas cet en-tête : elles ne sont pas touchées.
for F in $(grep -rl --include='*.php' --include='*.js' --include='*.css' --include='*.ini' --include='*.sql' -e '@package   SIG-Plus' plg_content_sigplus plg_button_sigplus mod_sigplus language); do
	sed -i.bak -E "1,20s/^((\* |; |-- )?@version +)[0-9]+\.[0-9]+\.[0-9]+/\1$NEW/" "$F"
done
for F in NOTICE.txt plg_content_sigplus/NOTICE.txt plg_button_sigplus/NOTICE.txt mod_sigplus/NOTICE.txt; do
	[ -f "$F" ] && sed -i.bak -E "s|– version [0-9]+\.[0-9]+\.[0-9]+|– version $NEW|" "$F"
done

# fichier de mises à jour : version, nom du zip et intitulé
for F in update-server/updates.xml; do
	[ -f "$F" ] && sed -i.bak -E -e "s|<version>[^<]*</version>|<version>$NEW</version>|" \
		-e "s|_v[0-9]+\.[0-9]+\.[0-9]+_J6\.zip|_v${NEW}_J6.zip|" \
		-e "s|SIG-Plus [0-9]+\.[0-9]+\.[0-9]+|SIG-Plus $NEW|g" "$F"
done

find . -name '*.bak' -delete
echo "Version $NEW ($DATE) appliquée. Reste à compléter CHANGELOG.md et update-server/changelog.xml, puis ./build.sh."
./check-version.sh
