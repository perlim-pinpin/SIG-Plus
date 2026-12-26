#!/bin/sh
# Vérifie que toutes les versions de Perlimpinpin Gallery sont identiques à celle du paquet.
cd "$(dirname "$0")"
REF=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg_perlimpinpingallery.xml | head -n 1)
ERR=0
check() {  # $1 = fichier, $2 = version trouvée
	if [ "$2" != "$REF" ]; then echo "ÉCART  $1 : $2 (attendu $REF)"; ERR=1; fi
}
for F in plg_content_perlimpinpingallery/perlimpinpingallery.xml plg_button_perlimpinpingallery/perlimpinpingallery.xml mod_perlimpinpingallery/mod_perlimpinpingallery.xml; do
	check "$F" "$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' "$F" | head -n 1)"
	if grep -q '<updateservers>' "$F"; then echo "ÉCART  $F : <updateservers> ne doit pas figurer : les mises à jour passent par le paquet"; ERR=1; fi
done
check core/version.php "$(sed -n "s:.*define('PERLIMPINPINGALLERY_VERSION', '\(.*\)').*:\1:p" plg_content_perlimpinpingallery/core/version.php)"
check PerlimpinpinGallery.php "$(sed -n "s:.*define('PERLIMPINPINGALLERY_VERSION_PLUGIN', '\(.*\)').*:\1:p" plg_content_perlimpinpingallery/src/Extension/PerlimpinpinGallery.php)"
check Dispatcher.php "$(sed -n "s:.*define('PERLIMPINPINGALLERY_VERSION_MODULE', '\(.*\)').*:\1:p" mod_perlimpinpingallery/src/Dispatcher/Dispatcher.php)"
for F in $(grep -rl --include='*.php' --include='*.js' --include='*.css' --include='*.ini' --include='*.sql' -e '@package   Perlimpinpin Gallery' plg_content_perlimpinpingallery plg_button_perlimpinpingallery mod_perlimpinpingallery language); do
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
