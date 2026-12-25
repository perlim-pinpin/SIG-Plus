#!/bin/sh
# Vérifie que toutes les versions de SIG-Plus sont identiques à celle du paquet.
cd "$(dirname "$0")"
REF=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg_sigplus.xml | head -n 1)
ERR=0
check() {  # $1 = fichier, $2 = version trouvée
	if [ "$2" != "$REF" ]; then echo "ÉCART  $1 : $2 (attendu $REF)"; ERR=1; fi
}
for F in plg_content_sigplus/sigplus.xml plg_button_sigplus/sigplus.xml mod_sigplus/mod_sigplus.xml; do
	check "$F" "$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$F" | head -n 1)"
	if grep -q '<updateservers>' "$F"; then echo "ÉCART  $F : <updateservers> ne doit pas figurer : les mises à jour passent par le paquet"; ERR=1; fi
done
check core/version.php "$(sed -n "s:.*define('SIGPLUS_VERSION', '\(.*\)').*:\1:p" plg_content_sigplus/core/version.php)"
check Sigplus.php "$(sed -n "s:.*define('SIGPLUS_VERSION_PLUGIN', '\(.*\)').*:\1:p" plg_content_sigplus/src/Extension/Sigplus.php)"
check Dispatcher.php "$(sed -n "s:.*define('SIGPLUS_VERSION_MODULE', '\(.*\)').*:\1:p" mod_sigplus/src/Dispatcher/Dispatcher.php)"
for F in $(grep -rl --include='*.php' --include='*.js' --include='*.css' --include='*.ini' --include='*.sql' -e '@package   SIG-Plus' plg_content_sigplus plg_button_sigplus mod_sigplus language); do
	V=$(sed -n '1,20p' "$F" | sed -nE 's/^((\* |; |-- )?@version +)([0-9]+\.[0-9]+\.[0-9]+).*/\3/p' | head -n 1)
	check "$F" "$V"
done
for F in update-server/updates.xml; do
	if [ -f "$F" ]; then
		check "$F" "$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$F" | head -n 1)"
		check "$F (zip)" "$(sed -n 's:.*_v\([0-9][0-9.]*\)_J6\.zip.*:\1:p' "$F" | head -n 1)"
	fi
done
if [ $ERR -eq 0 ]; then echo "Toutes les versions sont à $REF."; fi
exit $ERR
