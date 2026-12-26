#!/bin/sh
# Contrôles automatiques de Perlimpinpin Gallery : syntaxe PHP, garde _JEXEC, versions, fichiers de langue, XML, JavaScript.
# Lancé à la main (./check-all.sh) ou par GitHub à chaque envoi (.github/workflows/checks.yml). Code de sortie 1 au premier défaut trouvé parmi tous les contrôles.
cd "$(dirname "$0")"
ERR=0
step() { echo; echo "== $1"; }

step "Syntaxe PHP (php -l)"
FILES=$(find plg_content_perlimpinpingallery plg_button_perlimpinpingallery mod_perlimpinpingallery -name '*.php' | sort)
N=0
for F in $FILES; do
	OUT=$(php -l "$F" 2>&1) || { echo "$OUT"; ERR=1; }
	N=$((N + 1))
done
echo "$N fichiers PHP contrôlés."

step "Garde _JEXEC (première instruction de chaque fichier PHP)"
# shellcheck disable=SC2086
php tools/check-jexec.php $FILES || ERR=1
echo "terminé."

step "Cohérence des versions"
sh ./check-version.sh || ERR=1

step "Fichiers de langue (mêmes clés dans les 14 langues)"
php tools/check-lang.php language plg_content_perlimpinpingallery/language plg_button_perlimpinpingallery/language mod_perlimpinpingallery/language || ERR=1

step "Noms de tables, clés étrangères et index (SQL)"
php tools/check-sql.php plg_content_perlimpinpingallery/sql || ERR=1

step "XML bien formé"
if command -v xmllint >/dev/null 2>&1; then
	N=0
	for F in $(find . -name '*.xml' -not -path './dist/*' -not -path './.git/*' | sort); do
		xmllint --noout "$F" || ERR=1
		N=$((N + 1))
	done
	echo "$N fichiers XML contrôlés."
else
	echo "xmllint absent : contrôle ignoré."
fi

step "Syntaxe JavaScript (node --check)"
if command -v node >/dev/null 2>&1; then
	N=0
	for F in $(find plg_content_perlimpinpingallery plg_button_perlimpinpingallery mod_perlimpinpingallery -name '*.js' | sort); do
		OUT=$(node --check "$F" 2>&1) || { echo "$F"; echo "$OUT" | head -n 4; ERR=1; }
		N=$((N + 1))
	done
	echo "$N fichiers JavaScript contrôlés."
else
	echo "node absent : contrôle ignoré."
fi

echo
if [ $ERR -eq 0 ]; then echo "TOUS LES CONTRÔLES SONT PASSÉS."; else echo "DES CONTRÔLES ONT ÉCHOUÉ (voir plus haut)."; fi
exit $ERR
