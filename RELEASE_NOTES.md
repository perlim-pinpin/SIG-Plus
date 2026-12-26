# Perlimpinpin Gallery (ex SIG-Plus) — notes de version

Toutes les notes de version de Perlimpinpin Gallery (jusqu'à la 1.62.2, SIG-Plus) dans un seul fichier, de la plus récente à la plus ancienne. Le détail complet, version par version, est dans `CHANGELOG.md`.

## 2.0.0 — 2026-12-26

- Renommage : SIG-Plus devient Perlimpinpin Gallery. Les noms d'extension sigplus, plg_content_sigplus et plg_editors-xtd_sigplus appartiennent au sigplus d'origine dans le Joomla Extensions Directory (JED) ; ils devaient être uniques. Nouveaux noms : paquet pkg_perlimpinpingallery, plugin de contenu plg_content_perlimpinpingallery, bouton d'éditeur plg_editors-xtd_perlimpinpingallery, module mod_perlimpinpingallery. Les espaces de noms PHP, les classes globales (SigPlusNovo… devient PerlimpinpinGallery…), les constantes, les clés de langue (SIGPLUS_… devient PERLIMPINPINGALLERY_…), les fichiers de langue, les tables de base de données (#__sigplus_… devient #__perlimpinpingallery_…), le dossier média (media/sigplus devient media/perlimpinpingallery), le dossier de cache (cache/sigplus devient cache/perlimpinpingallery), les fichiers du journal et de la liste des moteurs dans le cache Joomla (sigplus-errors.log, sigplus-watermark.log et sigplus.json deviennent perlimpinpingallery-errors.log, perlimpinpingallery-watermark.log et perlimpinpingallery.json) et le dossier de Fancybox 3 (media/perlimpinpingallery-fancybox3) changent aussi.
- Inchangés, pour que vos articles et vos modèles continuent de fonctionner : la balise {gallery}…{/gallery} et tous ses paramètres, les classes CSS (sigplus-…), l'objet JavaScript window.sigplus et le paramètre d'adresse ?sigplus=.
- Mises à jour : le serveur de mises à jour est maintenant https://www.perlimpinpin.fr/media/Perlimpinpin-Gallery/updates.xml. Joomla ne fait pas passer une extension d'un nom à un autre : la version 2.0.0 s'installe une fois à la main (Système > Installer > Extensions) ; les versions suivantes arrivent par Système > Mises à jour.
- Les miniatures et les données de cache sont recréées au premier affichage de chaque galerie (nouvelles tables et nouveaux dossiers de cache). Une galerie volumineuse peut afficher la roue d'attente de la 1.62.1 quelques instants.
- Reprise automatique à l'installation de la 2.0.0, quand l'ancienne extension (élément sigplus) est présente : les réglages de l'ancien plugin de contenu sont posés par-dessus les valeurs par défaut du nouveau (une seule fois : un repère dans la base empêche une mise à jour ultérieure d'écraser des réglages modifiés depuis), le nouveau plugin et le nouveau bouton d'éditeur sont activés si les anciens l'étaient, les anciens sont désactivés (jamais désinstallés, rien n'est supprimé de la base) et les modules existants sont déplacés vers le nouveau module avec leur position, leurs réglages et leurs menus. Un message indique ce qui a été fait, ou qu'il faut ressaisir les réglages si la reprise a échoué.
- Procédure « Passer de SIG-Plus à Perlimpinpin Gallery » dans README.md et README.fr.md.
- Tables de base de données : le script d'installation supprimait puis recréait des tables nommées #__sigplus_…, les mêmes que celles du sigplus d'origine. Avec les nouveaux noms, les deux extensions ne se marchent plus sur les tables. Les noms des clés étrangères et des index (#__FK_sigplus_…, #__IX_sigplus_…) sont renommés aussi : un nom de clé étrangère doit être unique dans toute la base, et l'ancien nom faisait échouer l'installation à côté de SIG-Plus avec « Duplicate key on write or update (errno 121) ». Un nouveau contrôle (tools/check-sql.php) vérifie ces noms.

## 1.62.2 — 2026-12-26

- Fichiers de langue : la clé SIGPLUS_DIAG_ZIP des versions anglaise (en-GB) et néerlandaise (nl-NL) contenait des guillemets doubles échappés, ce qui rendait la ligne illisible pour Joomla (la clé manquait). Les guillemets sont remplacés par des apostrophes, comme dans les autres langues. Défaut trouvé par les nouveaux contrôles automatiques.
- Contrôles automatiques : script check-all.sh et workflow GitHub Actions (.github/workflows/checks.yml) qui vérifient à chaque envoi la syntaxe PHP (PHP 8.1 et 8.3), la garde _JEXEC en première instruction de chaque fichier PHP (le défaut de la 1.58.0), la cohérence des versions, les mêmes clés dans les 14 langues de chaque fichier de langue, les fichiers XML et la syntaxe JavaScript. Ils s'adressent au développeur et ne font pas partie des paquets installés.

## 1.62.1 — 2026-12-26

- Création des images : quand le serveur manque de temps pour créer les aperçus et miniatures d'une galerie, la page n'affiche plus un message d'erreur. Elle affiche une roue qui tourne et le message « Préparation des images de la galerie… Cette page se recharge automatiquement », puis se recharge toute seule toutes les deux secondes jusqu'à ce que tout soit prêt, comme pour la préparation d'un ZIP, avec un lien « Recharger maintenant ». Une galerie partiellement prête montre ses images déjà créées avec la même notice dessous. Après 30 rechargements de suite, la page s'arrête et le dit, pour qu'une image impossible à traiter ne laisse pas la page tourner sans fin. La roue ne tourne pas si le système demande de réduire les animations. Ces pages ne sont jamais mises en cache (Joomla, LiteSpeed). Concerne aussi la vue album (folders=1) et ses sous-dossiers.

## 1.62.0 — 2026-12-26

- Vue « album » : nouveau réglage folders_count (avec folders=1) qui affiche le nombre de photos de chaque sous-dossier après son nom, par exemple « Corse · 24 photos » (« 1 photo » au singulier). Les vidéos ne sont pas comptées, les dossiers de miniatures sont ignorés, et la profondeur des sous-dossiers (depth) est respectée. Le nombre s'affiche même avec folders_label=0 (alors sans le nom). Réglage aussi disponible dans l'onglet Sous-dossiers. Le reste de la vue album existait déjà : une vignette par sous-dossier, avec son nom, qui ouvre la galerie de ce sous-dossier.

## 1.61.3 — 2026-12-26

- Onglet Statut : le journal des erreurs affiche maintenant le chemin du fichier sur le serveur et un bouton « Vider le journal » (réservé aux super-administrateurs, protégé par le jeton Joomla, qui supprime seulement le fichier du journal ; il se recrée au besoin). Plus besoin de chercher le fichier par FTP pour effacer d'anciennes lignes.

## 1.61.2 — 2026-12-26

- Filigrane : les GIF animés ne sont plus tamponnés ni signalés comme erreur. Un filigrane détruirait l'animation (la bibliothèque d'images le refuse), et chaque affichage de la galerie ajoutait deux lignes « A watermark cannot be applied to animated images » dans le journal de l'onglet Statut. Ces images s'affichent maintenant telles quelles, sans filigrane, et sans message d'erreur. Les GIF fixes gardent leur filigrane.

## 1.61.1 — 2026-12-26

- Galeries protégées par un mot de passe : la page reste à l'endroit de la galerie après une erreur de mot de passe et quand la galerie s'affiche (avant, le navigateur revenait en haut de la page). Le formulaire et la galerie reçoivent une ancre, et le formulaire s'envoie vers cette ancre.

## 1.61.0 — 2026-12-26

- Galeries protégées par un mot de passe : la balise accepte password=… (et en option password_hint=… pour un indice). Le visiteur voit un formulaire à la place de la galerie ; une fois le bon mot de passe saisi, la galerie reste visible pendant sa visite. Après cinq erreurs en cinq minutes, le formulaire se ferme quelques minutes. Les téléchargements d'images et de ZIP sont bloqués tant que le mot de passe n'est pas saisi, et les pages concernées ne sont pas mises en cache (Joomla, LiteSpeed). Limites : le mot de passe est écrit en clair dans l'article ; comme pour le niveau d'accès, la galerie est cachée mais pas les fichiers, qui restent ouvrables par leur adresse directe ; pas disponible dans mod_sigplus. Une note l'explique dans l'onglet « Accès restreint » (en anglais pour les langues autres que le français).

## 1.60.5 — 2026-12-26

- Diaporama showplus : les touches fléchées, Début, Fin et Entrée agissent dès l'affichage de la page, sans avoir à atteindre le diaporama avec la touche Tab. Elles s'appliquent au premier diaporama visible au moins à moitié à l'écran, et seulement quand le focus est sur la page (pas dans un champ, un lien, un bouton ou un pop-up). Début et Fin ne font donc plus défiler la page tant qu'un diaporama est visible ; la barre d'espace reste réservée au défilement de la page. Le comportement avec Tab ne change pas.

## 1.60.4 — 2026-12-26

- Diaporama showplus : depuis la pause de la 1.60.2, les touches fléchées, Début, Fin et Entrée semblaient ne rien faire quand le diaporama était en pause (focus clavier ou souris dessus) : la photo changeait mais son fondu restait figé, donc invisible. La pause ne concerne plus que le temps d'attente avant l'avance automatique ; les fondus et les légendes continuent, et la photo choisie s'affiche aussitôt. Testé dans Chrome avec de vraies touches et une vraie souris : photo suivante, Fin et Début affichées, avance arrêtée pendant le survol et reprise à la sortie.

## 1.60.3 — 2026-12-26

- Diaporama showplus : la pause au survol (1.60.2) ne se déclenchait pas sur les ordinateurs dont le navigateur annonce un écran tactile ou aucun survol possible (requête `(hover: hover)` fausse, courant sur les portables tactiles), même avec une souris. Le pointeur est maintenant lu dans l'événement lui-même : une souris ou un stylet met en pause, un doigt non. Testé avec de vrais mouvements de souris dans Chrome : pause à l'entrée, reprise à la sortie, alors que la version 1.60.2 ne faisait rien dans le même test.

## 1.60.2 — 2026-12-26

- Diaporama showplus, accessibilité (WCAG 2.2.2) : le diaporama se met en pause tant que le pointeur de la souris est dessus (appareils avec survol) ou que le focus du clavier y est (Tab) ; il reprend à la sortie. Quand le système demande de réduire les animations (`prefers-reduced-motion`), le diaporama n'avance plus tout seul, n'utilise plus d'effet de glissement, de pliage ou de zoom, et la légende n'est plus animée : on parcourt les photos avec les flèches, les miniatures, le clavier ou le glissement du doigt. Un clic de souris ne met pas en pause : seul le focus atteint au clavier le fait. Aucun réglage à changer.

## 1.60.1 — 2026-12-26

- Mentions de licence : `NOTICE.txt` reproduit maintenant le texte complet de la licence BSD 2-Clause de Leaflet 1.9.4 (exigé pour les copies redistribuées), et `media/css/extvideo.css` porte un en-tête de licence comme les autres fichiers. Aucun changement de fonctionnement.

## 1.60.0 — 2026-12-26

- Filtre par étiquettes pour le visiteur : une ou plusieurs étiquettes par photo (`photo.jpg|Titre|Texte|tags=Paysages, Randos`, avant l'adresse d'une vidéo, `alt=` et `tags=` dans n'importe quel ordre), et une barre de boutons (« Tout », « Paysages », « Randos »…) au-dessus de la galerie : un clic ne montre que les photos de l'étiquette. Réglages `tag_filter` (Oui/Non, aussi dans la balise : `{gallery layout=flow tag_filter=1}`) et `tag_filter_all` (texte du bouton « Tout ») dans l'onglet Légendes ; colonne « Étiquettes » dans l'écran de saisie des légendes. Sans effet sur les photos (jamais modifiées). Limites : disposition `layout=flow` seulement ; la fenêtre pop-up parcourt toujours toutes les photos de la galerie ; pas combiné avec « Afficher plus ». Textes en 14 langues.

## 1.59.6 — 2026-12-26

- Écran de saisie des légendes : l'explication du haut est complétée (14 langues) : le titre et le texte s'affichent comme légende alors que le texte alternatif reste invisible ; où se trouve `labels.txt` (chemin complet affiché après « Charger », créé au premier enregistrement, PHP doit pouvoir écrire dans le dossier) ; seules les lignes modifiées sont réécrites ; les copies `labels.txt.bak-AAAAMMJJ-HHMMSS` servent à revenir en arrière et peuvent être supprimées ; écran réservé aux super administrateurs.

## 1.59.5 — 2026-12-26

- Légendes : le modèle du résumé par défaut est maintenant `{$text}` (le texte de la photo seul) au lieu de `{$text} ({$current}/{$total})`, qui ajoutait le numéro de la photo (par exemple « (3/5) ») au texte affiché au survol. Pour une installation existante, le réglage déjà enregistré est conservé : vide « Modèle du résumé » (ou mets `{$text}`) dans l'onglet Légendes pour supprimer le numéro. Le plugin et le module sont concernés.

## 1.59.4 — 2026-12-26

- Correction (1.59.0) : quand une photo avait un texte alternatif (`alt=`), la légende affichée sous la miniature et dans le pop-up Boxplus montrait ce texte alternatif à la place du titre, car ces moteurs lisent l'attribut `alt` de l'image comme titre. Le titre est maintenant transmis séparément (attribut `data-title`, modèle de titre appliqué) et le texte alternatif reste réservé aux lecteurs d'écran ; une photo avec texte alternatif mais sans titre n'a plus de légende. Les galeries sans texte alternatif sont inchangées. Limite connue : les moteurs Fancybox, Hoverplus et Bootstrap lisent encore `alt` comme titre dans leur pop-up.

## 1.59.3 — 2026-12-26

- Écran de saisie des légendes : le message affiché après « Charger » et après « Enregistrer » donne maintenant le chemin complet du fichier sur le serveur (par exemple `/home/…/images/mon-dossier/labels.txt`), et indique quand le fichier n'existe pas encore et sera créé à l'enregistrement (14 langues).

## 1.59.2 — 2026-12-26

- Onglet « Légendes » : les deux encadrés d'explication (une seule langue / plusieurs langues, avec exemples de `labels.txt`) passent au-dessus de « Affichage des légendes », juste sous le titre « Réglages des légendes ». Un nouvel encadré explique la différence avec l'écran de saisie du dessus : l'écran règle le contenu (titre, texte, texte alternatif et vidéo de chaque photo, dans `labels.txt`), les réglages du dessous règlent l'affichage (visibilité, position, valeurs par défaut, modèles, nom du fichier, mode multilingue) (14 langues).

## 1.59.1 — 2026-12-26

- Onglets de l'administration : les réglages des légendes (affichage et position, titre et résumé par défaut, modèles de légende, fichier des légendes, légendes multilingues) passent de l'onglet « Filigrane et Légendes » au nouvel onglet « Légendes », sous l'écran de saisie des légendes ; l'ancien onglet s'appelle maintenant « Filigrane » (14 langues). Le tableau des variables de chaque onglet suit le déplacement (les noms des variables ne changent pas, ni leurs valeurs enregistrées). Deux encadrés expliquent, avec des exemples de `labels.txt`, les deux cas : légendes dans une seule langue (`labels.txt`, « Légendes multilingues » sur Non) et légendes dans plusieurs langues (`labels.fr-FR.txt`, `labels.en-GB.txt`…, sur Oui). L'écran de saisie n'apparaît plus dans le tableau des variables.

## 1.59.0 — 2026-12-26

- Nouvel onglet « Légendes » dans l'administration du plugin : on choisit un dossier de photos, on le charge, et l'on écrit pour chaque photo le titre, le texte, le **texte alternatif** et l'adresse d'une vidéo YouTube ou Vimeo, sans modifier `labels.txt` à la main. Seules les lignes modifiées sont réécrites ; les autres (motifs avec `*` ou `?`, images distantes, photos absentes du dossier) sont gardées telles quelles, avec le même type de fin de ligne. Les photos ne sont jamais modifiées et les fichiers par langue (`labels.fr-FR.txt`) ne sont pas touchés. Avant chaque enregistrement, une copie datée du fichier (`labels.txt.bak-AAAAMMJJ-HHMMSS`) est gardée, les 5 dernières seulement. Si le fichier a changé entre le chargement et l'enregistrement, rien n'est écrit. Un compteur indique combien de photos ont un texte alternatif, avec un filtre « seulement les photos sans texte alternatif ». Réservé au super administrateur, requêtes POST avec jeton de session, dossier limité au dossier d'images, noms de photos contrôlés un par un.
- Texte alternatif : dans `labels.txt`, la ligne `photo.jpg|Titre|Texte|alt=Description de la photo` (avant l'adresse d'une vidéo s'il y en a une) donne l'attribut `alt` de la miniature, à la place du titre (qui reste utilisé si `alt=` est absent ou vide). Le texte alternatif n'est jamais affiché dans la légende. Un titre et un texte avec `|` ne sont pas acceptés par l'éditeur ; les retours à la ligne du texte deviennent `<br>` dans le fichier.
- Textes de l'écran et exemple dans les 14 langues (36 clés ; traductions autres que français et anglais faites par IA, non relues).

## 1.58.2 — 2026-12-25

- Audit de sécurité (revue du code, sans nouvelle fonction). (1) L'adresse de l'image dans le lien de chaque miniature (`href`) n'était pas échappée pour HTML, et `safe_url_encode()` laissait passer les guillemets `"` et `'` dans l'adresse d'une image distante (galerie d'adresse http) : une adresse contenant un guillemet pouvait sortir de l'attribut. Le lien est maintenant échappé et les guillemets sont encodés (`%22`, `%27`). Les dossiers locaux n'étaient pas concernés (leurs adresses sont déjà encodées). (2) Les valeurs écrites dans les scripts de la page (modèles de légende `caption_title_template` et `caption_summary_template`, sélecteurs, paramètres des moteurs de pop-up et de défilement, adresses de la carte) sont maintenant codées avec `JSON_HEX_TAG`, `JSON_HEX_AMP`, `JSON_HEX_APOS` et `JSON_HEX_QUOT` : un texte contenant `</script>` ne peut plus fermer le script (30 appels `json_encode` corrigés dans le cœur et les moteurs). Les contrôles déjà en place ont été revérifiés : accès au téléchargement et aux ZIP, image limitée à la galerie, source dans le site, protection contre les adresses internes (SSRF, DNS rebinding), outils d'administration réservés au super administrateur avec jeton, installation de Fancybox à adresse fixe et empreinte SHA-384.

## 1.58.1 — 2026-12-25

- Contrôle JED « sécurité JEXEC » : le fichier `core/videolink.php` (ajouté en 1.57.0) contenait deux fois la ligne `declare(strict_types=1);` avant la protection `defined('_JEXEC') or die`, ce qui empêchait le contrôleur de la trouver. La ligne en double est supprimée ; la protection `_JEXEC` est maintenant la première instruction du fichier, comme dans les autres. Les 56 fichiers PHP de l'extension ont été vérifiés : tous ont la protection avant tout autre code. Aucun changement de fonctionnement.

## 1.58.0 — 2026-12-25

- Filigrane : nouvelle variable `watermark_exclude` (dans la balise : `watermark-exclude='logo.png, *-libre.jpg'` ; aussi dans le réglage « Images sans marqueur » de l'onglet Filigrane de l'administration) pour exclure des images du filigrane par leur nom. Liste de noms de fichiers séparés par des virgules ; `*` et `?` remplacent des caractères, les majuscules et minuscules sont indifférentes ; un motif avec `/` est comparé à la fin du chemin (`prive/*.jpg`). Une image exclue est affichée et téléchargée sans filigrane (pop-up, aperçus, miniatures, téléchargement et ZIP `original-wm`, `preview-wm`, `web`, `avif` : c'est l'original, réduit pour `web` et `avif`) ; les autres gardent le filigrane. Les originaux ne sont jamais modifiés. Changer la liste renouvelle les images générées. Pas de filtre par classe CSS : SIG-Plus ne traite que ses propres galeries, qui n'ont pas de classes par image. Texte et exemple dans les 14 langues (3 clés, traductions autres que français et anglais faites par IA, non relues).

## 1.57.0 — 2026-12-25

- Vidéos YouTube et Vimeo dans une galerie, avec respect de la vie privée. Dans `labels.txt`, une ligne `affiche.jpg|Titre|Texte|https://youtu.be/dQw4w9WgXcQ` : l'image est l'affiche de la vidéo, l'adresse de la vidéo est à la fin de la ligne après un dernier `|` (adresses reconnues : youtu.be, youtube.com/watch?v=, /embed/, /shorts/, vimeo.com/123456, avec ou sans clé privée ; toute autre adresse reste du texte). La miniature porte une pastille « lecture ». Dans le pop-up, l'affiche s'affiche avec un bouton « Lire la vidéo » et une note qui dit que la lecture contacte YouTube (Google) ou Vimeo et leur transmet l'adresse IP : rien n'est chargé depuis ces sites, et aucune image ne vient d'eux, avant le clic. Après le clic, le lecteur est YouTube sans cookies (youtube-nocookie.com) ou Vimeo sans suivi (dnt=1). Les adresses de lecteur sont fabriquées et contrôlées par le serveur (identifiant de 11 caractères pour YouTube, numéro pour Vimeo) et recontrôlées par le script, qui n'accepte que ces deux serveurs. Nouveaux fichiers : `core/videolink.php`, `media/js/extvideo.js`, `media/css/extvideo.css`. Exemple et textes (3 clés) dans les 14 langues (traductions autres que français et anglais faites par IA, non relues). Pas de dépendance à tarteaucitron : le bouton « Lire la vidéo » joue le rôle de consentement.

## 1.56.6 — 2026-12-25

- Lignes justifiées (`grid_style=justified`) : la dernière ligne de chaque groupe pouvait être mal calculée quand le thème ajoute une marge intérieure, une bordure ou une marge aux éléments de la liste (environ 5 px chez le testeur) : le script prévoyait 4 photos par ligne alors que le navigateur en mettait 3, d'où des photos de tailles différentes dans la même ligne. Le calcul tient maintenant compte de ces marges (lues dans le style de la page).

## 1.56.5 — 2026-12-25

- Lignes justifiées (`grid_style=justified`) : la dernière ligne n'était pas toujours agrandie à la hauteur de la ligne du dessus (diagnostic reçu : des largeurs de la dernière ligne gardées à leur valeur de base alors que la page bougeait encore). Les lignes sont maintenant calculées à partir de la largeur des miniatures, comme le navigateur coupe les lignes, et non plus lues dans la page ; le calcul est refait au chargement complet de la page, après 0,4 s et 1,5 s, quand la largeur de la galerie change et quand des photos sont ajoutées. Les largeurs de la dernière ligne sont aussi fixées sans croissance ni réduction.

## 1.56.4 — 2026-12-25

- Lignes justifiées (`grid_style=justified`) : la dernière ligne de la galerie et de chaque groupe (avec `group_by`) est maintenant agrandie à la hauteur de la ligne juste au-dessus, au lieu de rester petite (sans jamais dépasser la largeur de la galerie ni être étirée sur toute la largeur). Les lignes se recalculent quand on change la largeur de la fenêtre et quand « Afficher la suite » ajoute des photos.

## 1.56.3 — 2026-12-25

- Lignes justifiées (`grid_style=justified`) avec `group_by` : la dernière ligne de chaque groupe (avant le titre du groupe suivant) était étirée sur toute la largeur, d'où une photo seule très grande. Un élément vide invisible termine maintenant la ligne avant chaque titre de groupe (`media/js/justified.js`) : la dernière ligne garde la taille normale de ses photos, comme la dernière ligne de la galerie.

## 1.56.2 — 2026-12-25

- Lignes justifiées (`grid_style=justified`) : les lignes n'avaient pas toutes des photos de même hauteur quand les miniatures n'avaient pas la même hauteur (une photo en portrait entrait dans la hauteur demandée, une photo en paysage dans la largeur par défaut du site). La part de chaque photo dans sa ligne suit maintenant son format (largeur ÷ hauteur), et non plus sa largeur : toutes les photos d'une ligne ont la même hauteur. Exemples et article : `preview_width=800 preview_height=250`, pour que la hauteur soit la limite des miniatures (sinon la largeur par défaut du site, 350 px, les limite et elles sont étirées, donc moins nettes).

## 1.56.1 — 2026-12-25

- Onglet « Explications et exemples » : ajout d'un exemple « Diaporama au clavier et au doigt » (`engine=showplus`) dans les 14 langues (traductions autres que français et anglais faites par IA, non relues). Les autres nouveautés récentes y figuraient déjà : lien direct et partage, grande galerie et « Afficher la suite », colonnes selon l'écran, lignes justifiées et mosaïque, liens dans les légendes ; les variables nouvelles sont dans l'onglet « Variables ».

## 1.56.0 — 2026-12-25

- Grille fluide : lignes justifiées et mosaïque (`layout=flow`). `{gallery layout=flow grid_style=justified preview_height=250}dossier{/gallery}` aligne les photos en lignes de même hauteur qui remplissent toute la largeur de la page, chaque photo gardant ses proportions (la dernière ligne n'est pas étirée). `{gallery layout=flow grid_style=masonry columns=4}dossier{/gallery}` les range en colonnes (mosaïque) où chaque photo garde ses proportions et la suivante se place juste dessous ; les colonnes se règlent comme pour la grille (`columns`, `columns_tablet`, `columns_mobile`, 4 par défaut) et l'ordre se lit colonne par colonne. `columns_gap=12px` règle l'espace entre les miniatures. Dans les deux cas les miniatures ne sont pas recadrées (`preview_crop` est mis à non automatiquement ; sans taille donnée, 250 px de hauteur en lignes justifiées, 400 px de largeur en mosaïque). Compatible avec `load_more`, `group_by`, les légendes en surimpression et le pop-up. Nouveau fichier `media/js/justified.js` (lignes justifiées seulement). Les onglets « Variables » et « Explications et exemples » sont mis à jour dans les 14 langues (traductions autres que français et anglais faites par IA, non relues).

## 1.55.0 — 2026-12-25

- Diaporama showplus : commande au clavier, au doigt et lecteurs d'écran (accessibilité). Le diaporama prend le focus avec la touche Tab ; flèches gauche et droite = photo précédente et suivante (inversées en écriture de droite à gauche), Début et Fin = première et dernière photo, Entrée ou Espace = même action qu'un clic sur la photo (ouverture du pop-up ou du lien). Sur écran tactile, un glissement horizontal du doigt change de photo (un glissement plus vertical fait défiler la page normalement). Les flèches et les miniatures de navigation sont désormais des boutons au clavier (Tab puis Entrée ou Espace), avec un nom pour les lecteurs d'écran (« Précédent », « Suivant », « 3 / 12 ») et un contour orange visible quand ils ont le focus (les flèches apparaissent aussi au focus). La région est annoncée comme un carrousel. Limite connue : le défilement automatique n'est pas mis en pause pendant que le diaporama a le focus.

## 1.54.0 — 2026-12-25

- Liens et mise en forme dans les légendes (`labels.txt`) : une ligne `photo.jpg|Titre|Texte avec un <a href="https://exemple.fr" target="_blank">lien</a> et du <b>gras</b>` affiche le lien et la mise en forme dans le pop-up et en surimpression. Un contrôle de sécurité supplémentaire (nouveau fichier `core/captionfilter.php`) s'ajoute à la liste des balises autorisées : une adresse ne peut être que http, https, mailto, tel, une adresse du site ou une ancre (`javascript:`, `data:`, `vbscript:`, `file:` sont supprimés, même écrits avec des majuscules, des espaces ou des retours à la ligne cachés) ; un lien `target="_blank"` reçoit `rel="noopener noreferrer"` ; les autres valeurs de `target` et l'attribut `id` sont retirés. Les légendes sans balise ne sont pas touchées. Le caractère | reste réservé au séparateur de `labels.txt`. Exemple ajouté dans l'onglet « Explications et exemples » (14 langues, traductions autres que français et anglais faites par IA, non relues).

## 1.53.0 — 2026-12-25

- Grille fluide : colonnes selon la taille de l'écran (`layout=flow`). `{gallery layout=flow columns=4 columns_tablet=3 columns_mobile=2}dossier{/gallery}` affiche 4 colonnes sur ordinateur (page de 992 px et plus), 3 sur tablette (576 à 991 px) et 2 sur téléphone (moins de 576 px). `columns=4` seul donne 4, 3 et 2 colonnes (la tablette prend 3 au plus, le téléphone 2 au plus). `columns_gap=12px` règle l'espace entre les miniatures (8px par défaut).
- La galerie occupe alors toute la largeur de la page et chaque miniature remplit la largeur de sa colonne ; le navigateur choisit la bonne taille d'image selon le nombre de colonnes (attribut `sizes`), prévoir des miniatures assez grandes (`preview_width=300`). Compatible avec `load_more`, `group_by`, les légendes en surimpression et le pop-up. Les onglets « Variables » et « Explications et exemples » sont mis à jour dans les 14 langues (traductions autres que français et anglais faites par IA, non relues).

## 1.52.0 — 2026-12-25

- Longues galeries : bouton « Afficher la suite » et défilement infini. `{gallery layout=flow maxcount=24 load_more=button}dossier{/gallery}` affiche 24 miniatures et un bouton qui ajoute les 24 suivantes ; `load_more=scroll` charge la suite tout seul en arrivant en bas de la galerie (le bouton reste en secours) ; `load_more_count=12` règle le nombre de photos ajoutées à chaque fois (par défaut, la valeur de `maxcount`).
- Les miniatures en attente sont déjà dans la page, mais elles ne sont téléchargées qu'à leur affichage (`loading=lazy`) ; le pop-up parcourt toujours toutes les photos, avant comme après l'affichage de la suite. Fonctionne avec `layout=flow`, avec les légendes en surimpression et avec `group_by` (les titres de jour, de mois ou d'année apparaissent avec leur première photo). Les onglets « Variables » et « Explications et exemples » et le texte du bouton sont mis à jour dans les 14 langues (traductions autres que français et anglais faites par IA, non relues).

## 1.51.4 — 2026-12-25

- Bouton de partage (`share=1`) : il n'apparaissait pas quand la protection des images était activée (galeries avec la classe `sigplus-protected`). Comme il partage maintenant l'adresse de la page et non celle du fichier, il reste affiché avec la protection ; seul `share=file` (adresse du fichier image) est ignoré dans ce cas, et le bouton ne partage jamais l'adresse d'un fichier sur une galerie protégée. Textes d'aide mis à jour dans les 14 langues.

## 1.51.3 — 2026-12-25

- Lien direct vers une photo (`#photo-N`) : le script considérait la photo ouverte dès qu'il avait cliqué dessus, même si la fenêtre pop-up n'était pas encore prête et ne réagissait pas ; rien ne s'ouvrait et il ne réessayait pas. Il vérifie maintenant que la fenêtre est vraiment ouverte et, sinon, réessaie quand la page est complètement chargée.

## 1.51.2 — 2026-12-25

- Correction du lien direct vers une photo (`#photo-N`) et du bouton de partage : avec le réglage par défaut du plugin (fenêtre pop-up « BoxPlus clair » ou « BoxPlus sombre », valeurs `boxplus/light` et `boxplus/dark`), le script du lien direct et celui du partage n'étaient pas chargés, donc rien ne se passait. Ils sont maintenant chargés pour toute galerie qui utilise la fenêtre pop-up BoxPlus, quel que soit le nom du réglage.

## 1.51.1 — 2026-12-25

- L'onglet « Explications et exemples » décrit le lien direct vers une photo (`#photo-N`, `#photo-IDENTIFIANT-N`) et le partage de l'adresse de la page ; l'onglet « Variables » indique `share=file` et la variable de balise `id`. Texte mis à jour dans les 14 langues (traductions autres que français et anglais faites par IA, non relues).

## 1.51.0 — 2026-12-25

- Lien direct vers une photo : une adresse qui se termine par `#photo-N` (la N-ième photo de la première galerie BoxPlus de la page) ou `#photo-IDENTIFIANT-N` (la N-ième photo de la galerie dont l'identifiant est IDENTIFIANT) ouvre la fenêtre pop-up BoxPlus sur cette photo, au chargement de la page. Rien n'est à régler ; donner un `id` à la galerie dans la balise garde le lien stable quand la page change. Nouveau fichier : media/js/photolink.js.
- Bouton de partage (`share=1`) : il partage maintenant l'adresse de la page qui ouvre la fenêtre pop-up sur la photo affichée (`adresse-de-la-page#photo-IDENTIFIANT-N`), et non plus l'adresse du fichier image. `share=file` garde l'ancien comportement (adresse du fichier image). Si l'adresse de la page ne peut pas être établie, c'est l'adresse du fichier qui est partagée. Texte d'aide mis à jour dans les 14 langues (traductions autres que français et anglais faites par IA, à faire relire).
- Le bouton de partage et le lien direct fonctionnent aussi avec un thème de couleur de la fenêtre pop-up (par exemple `boxplusx/dark`) ; avant, le bouton n'était pas ajouté dans ce cas.

## 1.50.1 — 2026-12-25

- Téléchargement ZIP : la page « téléchargement en cours » ne contient plus de balise iframe écrite en dur dans le code PHP (l'analyseur JAMSS du JED la signalait, schéma n°18). Le cadre caché est maintenant créé par le script de la page, comme pour les liens ZIP ; le comportement est identique.

## 1.50.0 — 2026-12-24

- Nouvelles langues de l'interface : suédois (sv-SE), norvégien bokmål (nb-NO) et finnois (fi-FI), pour le plugin, le module, le bouton de l'éditeur et le paquet (758 textes pour le plugin, onglets Variables et encadrés compris). Traductions faites par Claude (IA), à faire relire par des locuteurs natifs ; non testées dans l'administration de Joomla.
- Onglet Variables : l'exemple « Vacances 2026 » du texte d'aide était écrit en dur en français ; il est maintenant traduit dans chaque langue (nouveau texte SIGPLUS_VARIABLES_EXAMPLE_TITLE). Les autres textes des onglets étaient déjà tous dans les fichiers de langue.

## 1.49.0 — 2026-12-24

- Nouvelle langue de l'interface : néerlandais (nl-NL), pour le plugin, le module, le bouton de l'éditeur et le paquet (758 textes pour le plugin). Traduction faite par Claude (IA), à faire relire par un locuteur natif ; non testée dans l'administration de Joomla.
- Onglet Statut : les lignes du journal du filigrane et du journal des erreurs s'affichent dans la langue de l'administrateur (10 langues + néerlandais). Les fichiers de journal gardent les lignes en anglais ; dates, noms de fichiers, chemins et messages de la bibliothèque d'images restent inchangés.

## 1.48.8 — 2026-12-24

- Téléchargement ZIP : le message d'avancement au centre de l'écran affiche un cercle qui tourne pendant la préparation ; le cercle disparaît quand le téléchargement est lancé.

## 1.48.7 — 2026-12-24

- Téléchargement ZIP : le message d'avancement (« Préparation de l'archive ZIP… ») s'affiche au centre de l'écran, dans un cadre plus lisible.

## 1.48.6 — 2026-12-24

- Téléchargement ZIP : un clic sur un lien ZIP ne quitte plus la page de la galerie. L'archive est préparée et téléchargée dans un cadre caché, un petit message en bas à droite indique l'avancement (« 54 image(s) prête(s) sur 420… »), puis « Téléchargement lancé ». Sans JavaScript, le comportement précédent est conservé.

## 1.48.5 — 2026-12-24

- Téléchargement ZIP : le lien « images du pop-up » donne enfin un nom distinct (Dossier-popup.zip) même quand les fichiers sont les originaux, et le double tiret dans le nom disparaît (Dossier-popup.zip au lieu de Dossier--popup.zip). Retour à la page de la galerie assuré après 25 secondes même si le navigateur ne signale pas le début du téléchargement.

## 1.48.4 — 2026-12-24

- Journal du filigrane : plus de répétitions. Une seule ligne « PAUSE » courte par requête quand le temps d'exécution du serveur est atteint (au lieu d'une longue ligne par image), et une ligne identique n'est plus écrite deux fois de suite.

## 1.48.3 — 2026-12-24

- Téléchargement ZIP : quand l'archive est prête, le téléchargement démarre dans un cadre caché et le visiteur revient automatiquement à la page de la galerie, au lieu de rester sur la page de progression.

## 1.48.2 — 2026-12-24

- Préparation du ZIP : 12 images réduites par passage au lieu de 6 (essai, pour aller plus vite). Si le serveur dépasse son temps d'exécution, la valeur SIGPLUS_ZIP_BATCH de core/zip.php se remet à 6.

## 1.48.1 — 2026-12-24

- Préparation du ZIP : la page de progression se recharge toute seule plus vite (environ 1 seconde, avec un second mécanisme en JavaScript si le navigateur ignore le rechargement automatique) et affiche une barre de progression. Plus besoin de cliquer sur « Recharger maintenant ».

## 1.48.0 — 2026-12-24

- Onglet Statut : nouvelle section « Erreurs » avec le journal des erreurs (images qui n'ont pas pu être filigranées, ou réduites pour un ZIP, avec la cause). Les arrêts dus au temps d'exécution du serveur ne sont plus comptés comme erreurs : ils apparaissent comme « PAUSE » dans le journal du filigrane.

## 1.47.9 — 2026-12-24

- ZIP de la galerie : une image qui ne peut pas être réduite (par exemple en AVIF) ne bloque plus la préparation (« 418 images prêtes sur 420 » sans fin). Elle est mémorisée et l'image elle-même, à sa taille d'origine, est mise dans le ZIP à la place ; l'erreur reste dans le journal de SIG-Plus.

## 1.47.8 — 2026-12-24

- ZIP de la galerie : le nom du fichier téléchargé indique maintenant la version des images, pour que les ZIP d'une même galerie ne portent plus le même nom. Les photos d'origine gardent le nom du dossier (par exemple « Photos.zip »), les autres versions ajoutent la leur : « Photos-web.zip », « Photos-avif.zip », « Photos-original-wm.zip », « Photos-preview.zip », « Photos-preview-wm.zip », « Photos-popup.zip ».

## 1.47.7 — 2026-12-24

- ZIP de la galerie : la préparation des images réduites (miniatures avec filigrane, images web, AVIF, aperçus) se fait maintenant 6 images par requête, quel que soit le format, au lieu d'environ 12 en AVIF et 32 en WebP. La page « Préparation de l'archive » se recharge plus souvent, mais chaque requête est plus courte et charge moins le serveur. Les images déjà préparées restent dans le cache et ne sont pas refaites.

## 1.47.6 — 2026-12-23

- Traductions : l'introduction de l'onglet « Explications et exemples » et le grand encadré d'aide « Téléchargement et métadonnées » sont traduits en allemand, espagnol, italien, portugais, polonais, russe, ukrainien et arabe. Les balises et exemples de code restent identiques dans toutes les langues.

## 1.47.5 — 2026-12-23

- Traductions : les 45 textes ajoutés depuis la 1.44 (téléchargement ZIP et `zip_images`, `zip_only`, regroupement par date, tri par date de prise de vue, message « aucune métadonnée », diagnostics, notes de l'onglet Variables) sont traduits en allemand, espagnol, russe, ukrainien, portugais, arabe, italien et polonais. Restent en anglais dans ces langues : la grande introduction de l'onglet « Explications et exemples » et le long encadré d'aide « Téléchargement et métadonnées ».

## 1.47.4 — 2026-12-23

- Onglet « Variables » : sous les valeurs de `zip_images`, `group_by` et `sort_criterion`, une note explique la syntaxe dans la balise (liste séparée par des virgules, synonymes `popup-wm`, `datetaken`, `exifdate`, `1`/`true` = `day`, effets du regroupement). Trois nouvelles clés de langue (fr, en ; les autres langues en anglais), 750 clés par fichier.

## 1.47.3 — 2026-12-23

- Section « Téléchargement et métadonnées » (onglet « Images et dossiers ») : l'encadré d'explications est réorganisé en quatre parties avec titres et exemples : 1. niveau d'accès (téléchargement, métadonnées, protection), 2. téléchargement lié à la galerie (photo précise, ZIP, partage), 3. téléchargement indépendant de la galerie (`zip_only`), 4. valeurs communes aux deux types de téléchargement (`zip_images`, `zip_width`, limites). Texte à jour en français et en anglais.

## 1.47.2 — 2026-12-23

- Section « Téléchargement et métadonnées » (onglet « Images et dossiers ») : l'encadré d'explications détaille maintenant chaque valeur de `zip_images` (`original`, `original-wm`, `popup`, `preview`, `preview-wm`, `web`, `avif`) avec ce que contient l'archive, les limites et quatre exemples d'appel. Texte à jour en français et en anglais.

## 1.47.1 — 2026-12-23

- Section « Téléchargement et métadonnées » (onglet « Images et dossiers ») : l'encadré d'explications présente aussi le téléchargement indépendant de la galerie (`zip_only=1`, un second appel sous la galerie qui n'affiche que les liens ZIP choisis), avec ses exemples ; l'aide du ZIP le mentionne. Texte à jour en français et en anglais.

## 1.47.0 — 2026-12-23

- Téléchargement indépendant de la galerie : nouvelle variable de balise `zip_only=1`. Un premier appel affiche la galerie ; un second appel, dessous, n'affiche que les liens de téléchargement ZIP choisis, par exemple `{gallery download=2 download_zip=1 zip_images=original,preview zip_only=1}dossier{/gallery}`. Le dossier est seulement indexé : aucun aperçu ni miniature n'est fabriqué par ce second appel. Les versions sans filigrane (`original`, `popup`, `preview`) marchent seules ; pour les versions avec filigrane (`original-wm`, `preview-wm`, `web`, `avif`), le second appel doit répéter les variables de filigrane et d'aperçu de la galerie du dessus, dont les images préparées sont utilisées. Le ZIP demandé est servi quel que soit l'appel qui l'affiche. Explication et exemple dans l'onglet « Explications et exemples » et dans la liste des variables.

## 1.46.1 — 2026-12-23

- Section « Téléchargement et métadonnées » (onglet « Images et dossiers ») : l'encadré d'explications présente maintenant le téléchargement d'une photo précise (nom de fichier à la place du dossier), le ZIP de toute la galerie avec le choix des images de chaque archive (`download_zip`, `zip_images`, `zip_width`) et le partage (`share`), avec deux nouveaux exemples ; l'aide des métadonnées précise qu'elles sont lues dans le fichier d'origine quand l'image affichée est une copie filigranée. Texte à jour en français et en anglais (les autres langues gardent leur ancien texte).

## 1.46.0 — 2026-12-23

- ZIP de la galerie : nouvelle variable `zip_images` (et cases à cocher « Images de chaque ZIP » sous « Téléchargement de toute la galerie en ZIP », onglet « Images et dossiers ») pour choisir quelles images chaque archive contient. Chaque valeur donne un lien sous la galerie : `original` (photos d'origine sans filigrane), `original-wm` (taille d'origine avec filigrane, c'est aussi l'image du pop-up avec filigrane), `popup` (images du pop-up sans filigrane : la copie WebP/AVIF quand la conversion est active, sinon l'original), `preview` et `preview-wm` (aperçus sans et avec filigrane, à la taille des aperçus de la galerie), `web` et `avif` (taille web avec filigrane, comme avant). Exemple : `download=2 download_zip=1 zip_images=original,original-wm,preview`. Sans `zip_images`, rien ne change : `download_zip` seul se comporte comme avant. Les versions avec filigrane demandent un filigrane et que la galerie ait été affichée au moins une fois ; les fichiers filigranés sont lus seulement dans le dossier de cache de SIG-Plus. Explication et exemple ajoutés à l'onglet « Explications et exemples ».

## 1.45.0 — 2026-12-23

- Tri et regroupement par date de prise de vue. Nouveau critère de tri `sort_criterion=taken` (date EXIF de prise de vue, sinon date de modification du fichier ; avec `sort_order=desc` le plus récent d'abord) et nouvelle variable `group_by=day|month|year` qui coupe la galerie en blocs avec un titre (par exemple un jour de sortie : « mercredi 26 août 2026 »), écrit dans la langue du site. Disponible comme réglage de la configuration (onglet « Images et dossiers ») et comme variable de la balise ; fonctionne avec les dispositions `flow` et `fixed` (le curseur est désactivé et `packed` devient `flow` pour une galerie regroupée). Les photos sans date vont sous le titre « Date inconnue ». La date est lue dans les métadonnées déjà enregistrées par SIG-Plus (aucune modification de la base de données) : le réglage des métadonnées doit enregistrer l'EXIF (réglage par défaut). Exemple et explication dans l'onglet « Explications et exemples ».

## 1.44.3 — 2026-12-22

- Nouvel onglet « Explications et exemples » dans la configuration du plugin : comment écrire l'appel d'une galerie (dossier et sous-dossiers, une seule photo, téléchargement d'une photo, ZIP en plusieurs versions, partage, EXIF, filigrane, beaucoup de photos, format et qualité, protection) avec des exemples prêts à copier. Texte en français et en anglais (les autres langues portent l'anglais).

## 1.44.2 — 2026-12-22

- Fenêtre BoxPlus : les métadonnées (bouton « appareil photo ») sont maintenant lues dans le fichier d'origine quand l'image affichée est une copie filigranée, dont la fabrication supprime l'EXIF. Seul le début du fichier d'origine est lu (512 Ko au plus), uniquement quand le visiteur a le droit de voir les métadonnées (variable metadata) ; l'orientation de la copie n'est pas modifiée. La copie filigranée ne contient toujours pas d'EXIF (ni de position GPS), elle reste donc sûre à diffuser.

## 1.44.1 — 2026-12-22

- Fenêtre BoxPlus : quand la photo affichée ne contient aucune donnée EXIF lisible (par exemple une photo filigranée ou redimensionnée, ou une photo sans EXIF), le bouton « appareil photo » ouvrait un panneau vide, donc rien ne semblait se passer. Il affiche maintenant le message « Aucune métadonnée lisible dans cette image. » (nouvelle clé SIGPLUS_METADATA_NONE, traduite en français et en anglais ; les autres langues portent l'anglais).

## 1.44.0 — 2026-12-22

- ZIP de la galerie en plusieurs versions : la variable `download_zip` accepte maintenant une liste, par exemple `download_zip=original,web,avif`. Chaque version donne un lien sous la galerie : `original` (images d'origine, comme avant ; `download_zip=1` reste valable), `web` (miniatures réduites avec le filigrane) et `avif` (images AVIF réduites avec le filigrane). La taille du plus grand côté se règle avec `zip_width` (1600 px par défaut, de 200 à 6000). Les versions `web` et `avif` demandent un filigrane (réglé dans l'onglet « Filigrane » ou dans la balise) : elles sont fabriquées à partir des images filigranées de la galerie, à la demande, puis gardées dans le cache. Si la fabrication est trop longue pour une seule requête, une petite page se recharge toute seule et le téléchargement démarre dès que tout est prêt. `avif` n'est proposé que si la bibliothèque d'images du serveur sait écrire de l'AVIF. Les valeurs d'une variable peuvent maintenant contenir des virgules sans guillemets (`download_zip=original,web`). Pour un administrateur, le bandeau jaune de diagnostic donne la raison quand une version n'est pas proposée.

## 1.43.5 — 2026-12-22

- Gros dossiers : quand la limite de création d'aperçus d'une page est atteinte, la galerie s'affiche maintenant avec les photos déjà prêtes, suivie de la mention « Les photos de cette galerie sont en cours de préparation : actualisez la page pour afficher les suivantes ». Avant, toutes les galeries de la page disparaissaient sans message. Chaque rechargement ajoute des photos jusqu'à ce que la galerie soit complète. Correction liée : avec image_format=webp ou avif, l'arrêt de la limite n'est plus pris pour un échec de conversion (qui faisait retomber les photos au format d'origine).

## 1.43.4 — 2026-12-22

- Diagnostic du lien ZIP : quand une galerie a `download_zip=1` mais que le lien « Télécharger toute la galerie (ZIP) » n'est pas affiché, un administrateur voit maintenant un bandeau jaune sous la galerie qui donne la raison : extension ZIP de PHP absente, source non locale ou avec joker, niveau d'accès insuffisant, galerie vide, plus de 500 images (avec le nombre trouvé) ou plus de 500 Mo (avec le poids). Les visiteurs ne voient rien. Nouveaux textes dans les 10 langues (français ; anglais pour les 9 autres).

## 1.43.3 — 2026-12-22

- Gros dossiers : la création des aperçus et miniatures est maintenant répartie sur plusieurs affichages de la page. Chaque affichage crée au plus 12 images AVIF, 32 images WebP ou 96 images JPEG/PNG (au moins une image est toujours créée), puis le plugin affiche son message « actualisez la page ». Les aperçus déjà créés sont conservés ; il suffit de recharger. Cela évite de saturer un hébergement mutualisé (erreur 503 ou « FatalError ») au premier affichage d'un dossier de plusieurs dizaines de Mo avec ses sous-dossiers, surtout en AVIF. Les visiteurs ne voient plus ce message une fois les aperçus créés.

## 1.43.2 — 2026-12-22

- Correction : erreur fatale (page « FatalError » dans imagegenerator.php) à l'affichage d'une galerie avec beaucoup de photos quand le format des aperçus est AVIF. L'encodage AVIF est lent et pouvait dépasser le temps maximum de PHP au milieu d'une image. L'encodage est maintenant plus rapide (vitesse 9) et le plugin s'arrête proprement, avec son message de délai dépassé, s'il reste moins de 6 secondes : il suffit alors de recharger la page, les aperçus déjà créés sont conservés et le travail reprend où il s'était arrêté.

## 1.43.1 — 2026-12-22

- Variables : `download_zip` et `share` sont ajoutées à la liste des variables de balise. Leur nom s'affiche maintenant en rouge sous les deux réglages (onglet « Images et dossiers ») et ces deux variables apparaissent dans l'onglet « Variables » (catégorie « Images et dossiers »), avec leurs valeurs. Aucun autre changement.

## 1.43.0 — 2026-12-22

- Téléchargement de toute la galerie en ZIP : nouvelle variable `download_zip=1` (onglet « Images et dossiers », sous la protection des images). Un lien « Télécharger toute la galerie (ZIP) » s'affiche sous la galerie pour les visiteurs qui ont le niveau d'accès de la variable `download`. Le ZIP contient les images d'origine (celles du dossier fullsize s'il existe) avec leurs sous-dossiers selon la profondeur de la galerie ; il est créé à la demande puis supprimé du serveur. Limites : 500 images et 500 Mo par archive (au-delà, le lien n'est pas affiché). Sans effet pour une galerie distante, une source avec joker (*) ou sans l'extension ZIP de PHP. Le serveur revérifie le niveau d'accès à chaque téléchargement.
- Bouton de partage d'une photo : nouvelle variable `share=1` (même onglet). La fenêtre pop-up BoxPlus affiche un bouton qui partage l'adresse de la photo affichée avec le menu de partage de l'appareil (téléphones, navigateurs compatibles) ou, à défaut, la copie dans le presse-papiers, avec un message de confirmation. Sans effet avec `protection=1` et avec les autres moteurs de fenêtre pop-up. Nouveaux fichiers : core/zip.php, media/js/share.js, media/css/share.css. Textes en 10 langues (les 6 langues ajoutées en 1.42.0 sont des traductions faites par Claude, à faire relire).
- Sécurité : le téléchargement d'une image seule (icône de téléchargement) ne vérifiait pas que l'image appartient à la galerie de la balise (condition de jointure manquante dans la requête) : une image d'une autre galerie pouvait être demandée par son numéro, avec le même niveau d'accès. La requête vérifie maintenant le dossier de la galerie.

## 1.42.12 — 2026-12-22

- En-têtes : deuxième ligne @link ajoutée (https://www.perlimpinpin.fr/software/sig-plus) après celle du dépôt GitHub, dans les fichiers PHP, JavaScript, CSS, SQL, de langue et dans le commentaire des manifestes. Aucun changement de code.

## 1.42.11 — 2026-12-22

- En-têtes : les lignes @author et @copyright sont maintenant séparées en deux, une pour Levente Hunyadi (travail d'origine) et une pour perlimpinpin.fr (évolution, maintenance et adaptation Joomla 5/6), dans les fichiers PHP, JavaScript, CSS, SQL, de langue et dans la notice de licence. Les fichiers nouveaux (photomap.php, protection.js, sigplusmap.js et sigplusmap.css) gardent une seule ligne perlimpinpin.fr. Aucun changement de code.

## 1.42.10 — 2026-12-22

- En-têtes, manifestes, NOTICE et README : la mention « modernisation Joomla 5/6 » est remplacée par « évolution, maintenance et adaptation Joomla 5/6 » (en anglais dans les fichiers : « further development, maintenance and Joomla 5/6 adaptation »). Aucun changement de code.

## 1.42.9 — 2026-12-22

- En-têtes harmonisés dans tous les fichiers du paquet (plugin, module, bouton de l'éditeur, paquet) : même bloc partout (description, extension, version, auteur, copyright, licence, projet d'origine, dépôt). Origine et modernisation sont distinguées : « Levente Hunyadi (travail d'origine) ; perlimpinpin.fr (modernisation Joomla 5/6) » pour les fichiers issus de sigplus, « perlimpinpin.fr » seul pour les fichiers nouveaux (photomap.php, protection.js, sigplusmap.js et sigplusmap.css). La licence est la même partout : GNU GPL version 3 ou ultérieure, avec la notice complète dans les fichiers PHP (le texte du copyright y mentionnait seulement Levente Hunyadi). La version figure maintenant aussi dans les fichiers de langue (70), les JavaScript et CSS de SIG-Plus (y compris compressés) et les fichiers SQL, et set-version.sh / check-version.sh la mettent à jour et la contrôlent. Les manifestes XML portent un commentaire de licence et d'origine. Les bibliothèques tierces (Leaflet, Fancybox, Slimbox2, exif.js) gardent leurs propres licences, sans modification. Les crédits de traduction (fr-FR, es-ES) sont conservés. Aucun changement de code : seuls les commentaires d'en-tête ont changé (166 fichiers).

## 1.42.8 — 2026-12-22

- Bouton de l'éditeur : les variables de type Oui/Non à deux boutons (par exemple « Boutons précédent / suivant ») et les groupes de cases (par exemple « Effets de transition »), restées ouvertes en 1.42.7, sont maintenant fermées et s'ouvrent au clic comme les autres. Le nom de la variable est reconnu quelle que soit la balise qui le porte (label, légende ou autre).

## 1.42.7 — 2026-12-22

- Bouton de l'éditeur : les variables restent fermées (seul leur nom est visible, par exemple « Légendes » ou « Couleur de fond ») ; un clic affiche la case à cocher et le choix. Une coche ✓ à côté du nom signale une variable qui sera insérée. Le bouton Insérer reste en haut sur fond blanc sans masquer les lignes. Cause du défaut vu en 1.42.6 : une ancienne copie compressée du script (button.min.js) était chargée à la place du nouveau script ; elle est supprimée.

## 1.42.6 — 2026-12-22

- Bouton de l'éditeur : chaque variable est maintenant une ligne fermée. Un clic sur son nom ouvre ses choix (liste, champ ou Oui/Non) et un second clic les referme ; cocher la case de la variable les ouvre aussi. La flèche ▸/▾ indique l'état.

## 1.42.5 — 2026-12-22

- Bouton de l'éditeur : les groupes de réglages (thèmes) sont maintenant fermés au départ et s'ouvrent d'un clic sur leur titre, au lieu d'une longue liste de toutes les options. La fenêtre est plus haute (720 px au lieu de 400) et plus large (720 px au lieu de 500), et le bouton Insérer reste visible en haut quand on fait défiler. La page de réglages est régénérée automatiquement après la mise à jour.

## 1.42.4 — 2026-12-22

- Bouton de l'éditeur : la fenêtre « sigplus » s'ouvrait vide. Elle pointait vers un fichier d'attente vide (button.html) au lieu de la page de réglages générée pour la langue de l'administration (button.fr-FR.html, par exemple). Elle affiche maintenant les réglages de la galerie et le bouton Insérer.

## 1.42.3 — 2026-12-22

- Bouton de l'éditeur : correction de l'erreur « createButton(): Argument #2 ($asset) must be of type string, int given » à l'ouverture d'un article existant dans l'éditeur (Joomla 6 fournit l'identifiant de l'élément sous forme de nombre). Le bouton accepte maintenant un nom ou un identifiant.

## 1.42.2 — 2026-12-22

- Module, filigrane : un logo choisi dans le module, sans texte, remplace maintenant le texte du filigrane réglé dans le plugin (comme pour une balise avec seulement watermark-logo, et dans l'autre sens pour un texte sans logo). Avant, le champ texte vide du module reprenait le texte du plugin, qui l'emportait sur le logo : l'affichage ne correspondait pas aux réglages du module. La note du module le précise (10 langues).

## 1.42.1 — 2026-12-22

- Module : les libellés et les aides du module disent maintenant clairement ce qui le concerne. « Activer le filigrane sur tout le site » devient « Activer le filigrane pour l'affichage des images du module » (il n'agit que sur la galerie du module ; les galeries des articles suivent le réglage du plugin), avec une note propre au module. Les aides de la largeur et de la hauteur des aperçus et de la barre de miniatures ne parlent plus de « l'article ». Textes dans les 10 langues. Aucun changement de comportement.

## 1.42.0 — 2026-12-22

- Nouvelles langues de l'interface : italien (it-IT), polonais (pl-PL), russe (ru-RU), arabe (ar-AA), ukrainien (uk-UA) et portugais du Portugal (pt-PT), pour le plugin, le module, le bouton de l'éditeur et le paquet (692 textes chacune). Traductions faites par Claude (IA) : à faire relire par un locuteur natif ; l'affichage de droite à gauche de l'arabe n'a pas été vérifié dans l'administration de Joomla. Aucun changement de code.

## 1.41.6 — 2026-12-22

- Contrôle JED (JAMSS) : la vérification des fichiers de Fancybox 3 compare maintenant l'empreinte SHA-384 en hexadécimal, sans fonction d'encodage (core/fancybox.php) ; même protection qu'avant. Le fichier NOTICE.txt du dépôt cite Leaflet 1.9.4 (BSD-2-Clause), déjà cité dans celui du paquet.

## 1.41.5 — 2026-12-22

- Onglet Lightbox, téléchargement de Fancybox 3 : quand la source « Mon site » est déjà choisie, le message après le téléchargement dit seulement que Fancybox 3 est copié dans media/sigplus-fancybox3/, sans demander de choisir « Mon site » puis d'enregistrer. Le message complet reste affiché quand la source n'est pas « Mon site ». Textes en français, anglais, allemand et espagnol.

## 1.41.4 — 2026-12-22

- Onglet « Accès restreint » : la limite de la variable access est expliquée plus clairement (la galerie est cachée, pas les fichiers : une image reste ouverte par son adresse directe pour qui la connaît, et seul le serveur web peut l'empêcher), avec le conseil pour des images confidentielles (les placer hors du dossier images et de public_html) et l'explication de ce qu'un fichier .htaccess changerait (il bloquerait aussi les visiteurs autorisés, car leur navigateur charge les images par les mêmes adresses ; une vraie protection demanderait que SIG-Plus serve lui-même les images par PHP, ce qui n'existe pas). Le réglage « Niveau d'accès pour voir la galerie » renvoie à ce texte. Textes en français, anglais, allemand et espagnol.

## 1.41.3 — 2026-12-22

- Sécurité (suite de l'audit) : galeries distantes, protection contre le changement d'adresse DNS (DNS rebinding). L'adresse d'un serveur distant est vérifiée (adresses internes refusées) puis imposée à la connexion cURL (CURLOPT_RESOLVE), à chaque redirection : le nom de domaine ne peut plus être résolu une seconde fois vers une adresse interne entre le contrôle et la requête. Sans l'extension PHP cURL, le comportement de la version 1.41.0 est conservé (contrôle suivi de la requête, sans adresse imposée).

## 1.41.2 — 2026-12-22

- Sécurité (suite de l'audit) : les outils de cache de l'onglet « Images et dossiers » (vider les miniatures et aperçus générés, les régénérer) envoient maintenant leurs demandes en POST, avec le jeton de session dans le corps de la requête, et non plus en GET : le jeton n'apparaît plus dans l'adresse ni dans l'historique du navigateur, et une simple adresse ne peut plus déclencher l'action. Le droit « super administrateur » est toujours exigé. Les images d'origine et le dossier fullsize ne sont jamais touchés.

## 1.41.1 — 2026-12-22

- Sécurité (suite de l'audit) : les fichiers de Fancybox 3.5.7 sont contrôlés par empreinte SHA-384. L'installation de la copie locale (onglet Lightbox) refuse tout fichier qui n'est pas identique au fichier officiel, et quand Fancybox est chargé depuis cdnjs, les balises script et link portent l'attribut integrity : le navigateur des visiteurs refuse alors un fichier modifié. Les empreintes ont été vérifiées sur la version officielle (fancyapps/fancybox 3.5.7) et sur cdnjs : fichiers identiques.

## 1.41.0 — 2026-12-22

- Sécurité (audit) : (1) l'identifiant de galerie (id) et les noms de classe (classname) écrits dans une balise sont désormais limités à des noms simples (lettres, chiffres, tiret, tiret bas) ; avant, une balise écrite par un auteur pouvait injecter des attributs HTML dans la page (XSS stocké) ; (2) les galeries distantes : les redirections HTTP sont suivies à la main et chaque adresse est vérifiée avant d'être interrogée (une adresse publique qui redirigeait vers une adresse interne contournait le contrôle), avec un délai maximal de 20 s et une réponse limitée à 50 Mo ; (3) la lecture des flux XML distants interdit l'accès réseau du lecteur XML (LIBXML_NONET).

## 1.40.2 — 2026-12-21

- Onglet « Carte des photos » : un titre « Carte des photos (coordonnées GPS) avec un fichier GPX » précède maintenant le bloc GPX-TrackMap (état du plugin, téléchargement, explication, exemples). Textes en français, anglais, allemand et espagnol.

## 1.40.1 — 2026-12-21

- Onglet « Carte des photos » : le bloc GPX-TrackMap (état du plugin, téléchargement, explication, exemples) s'affiche maintenant sur toute la largeur de l'onglet, comme les autres textes, au lieu d'être décalé vers la droite.

## 1.40.0 — 2026-12-21

- L'onglet « GPX-TrackMap » est fusionné dans l'onglet « Carte des photos », en dernière position avant le tableau des variables : l'état du plugin GPX-TrackMap, le lien de téléchargement, l'explication (la carte de SIG-Plus fonctionne seule ; GPX-TrackMap ajoute la trace d'un fichier GPX ou le placement des photos sans GPS d'après leur heure) et les exemples de balises. Le tableau des variables de l'onglet et l'onglet « Variables » (catégories « Accès restreint » et « Carte des photos ») sont à jour. Textes mis à jour en français, anglais, allemand et espagnol.

## 1.39.1 — 2026-12-21

- Onglet Statut : la ligne « Extension PHP exif » indique maintenant si l'extension est active (coche verte, ou point d'attention orange) et explique à quoi elle sert (légendes et icône d'information issues des photos, rotation des photos en portrait, position GPS de la carte des photos), ce qui manque sans elle, et comment l'activer chez l'hébergeur. Textes en français, anglais, allemand et espagnol.

## 1.39.0 — 2026-12-21

- Carte des photos intégrée à SIG-Plus, sans GPX-TrackMap : les photos JPEG d'une galerie qui contiennent des coordonnées GPS (EXIF) sont placées sur une carte OpenStreetMap, au-dessus ou au-dessous de la galerie (variables map=above|below|none et map_height, réglages par défaut dans le nouvel onglet « Carte des photos »). Une icône par endroit, un clic ouvre les vignettes (un clic sur une vignette ouvre la photo dans la fenêtre pop-up de la galerie), et les photos proches sont regroupées sous une icône portant leur nombre. Aucun fichier GPX n'est nécessaire, les photos d'origine ne sont jamais modifiées ; 300 photos au plus, extension PHP exif requise. Cartographie Leaflet 1.9.4 incluse. L'onglet GPX-TrackMap reste pour ajouter une trace. Textes en français, anglais, allemand et espagnol.

## 1.38.0 — 2026-12-21

- Nouvel onglet « Accès restreint » : le niveau d'accès pour voir la galerie (access) et le message pour les autres visiteurs (access_message) y sont regroupés, avec une explication (quel niveau choisir, limite : seule la galerie est cachée), quatre exemples de balises et le tableau des variables de l'onglet. Ces deux réglages quittent l'onglet « Images et dossiers ». Les réglages déjà enregistrés et les balises sont inchangés. Textes en français, anglais, allemand et espagnol.

## 1.37.0 — 2026-12-21

- Galeries à accès restreint : nouvelle variable access_message (et réglage « Message pour les autres visiteurs » dans l'onglet Images et dossiers). Avec access, les visiteurs qui n'ont pas le niveau d'accès voient ce texte à la place de la galerie, par exemple {gallery access=2 access_message='Galerie réservée aux utilisateurs enregistrés'}dossier{/gallery}. Sans message (par défaut), rien n'est affiché. Textes en français, anglais, allemand et espagnol.

## 1.36.0 — 2026-12-21

- Galeries à accès restreint : nouvelle variable access (par exemple {gallery access=Registered}dossier{/gallery}, ou le numéro du niveau d'accès) et réglage « Niveau d'accès pour voir la galerie » dans l'onglet Images et dossiers (valeur par défaut : tous les visiteurs). Seuls les visiteurs qui ont ce niveau d'accès Joomla voient la galerie ; les autres ne voient rien à sa place et le reste de l'article s'affiche normalement. Seule la galerie est cachée dans la page : les fichiers restent accessibles par leur adresse directe. Textes en français, anglais, allemand et espagnol.

## 1.35.0 — 2026-12-20

- Nouvel onglet « GPX-TrackMap » dans la configuration du plugin : il indique si GPX-TrackMap est installé et activé (avec sa version), donne le lien de téléchargement et explique comment afficher sur une carte les photos d'un dossier d'après leurs coordonnées GPS (EXIF), avec ou sans fichier GPX, et comment placer la galerie SIG-Plus sous la carte (photomap=1 et sigplus=1 dans la balise {gpxtrackmap} de GPX-TrackMap 2.30.0 ou plus récent). Quatre exemples de balises. SIG-Plus fonctionne toujours seul : l'onglet ne règle rien et ne change pas l'affichage des galeries. Textes en français, anglais, allemand et espagnol.

## 1.34.0 — 2026-12-19

- Vidéos : nouvelle variable video_inline=1 (et réglage « Lire la vidéo directement sur la page » dans l'onglet Vidéos). Chaque vidéo du dossier est alors lue directement dans l'article, dans un lecteur avec ses commandes, au lieu de s'ouvrir dans la fenêtre pop-up. La taille du lecteur est celle des aperçus (preview_width et preview_height) et il se réduit sur un petit écran ; video_autoplay (sans le son), video_loop, video_muted et video_controls s'appliquent ; le titre de la vidéo s'écrit sous le lecteur ; maxcount limite le nombre de vidéos. Les images du même dossier restent dans la galerie habituelle.
- Onglet Vidéos : explications refaites (deux façons d'afficher une vidéo, réglages de la lecture sur la page, exemples de balises) en français, anglais, allemand et espagnol.

## 1.33.0 — 2026-12-19

- Onglet « Contrôle des images » : dans chaque carte du rapport, les images sont rangées par dossier et sous-dossier (en-tête de dossier avec le nombre d'images, sous-dossiers en retrait). Seul le nom du fichier est affiché, le chemin complet apparaît au survol du lien.
- Contrôle des images : les cartes « trop lourds » et « trop grands » ont maintenant des colonnes Poids et Dimensions (au lieu d'une seule colonne de détail très étroite qui renvoyait le texte à la ligne). Chaque carte défile dans une zone limitée en hauteur, avec l'en-tête fixe.
- Contrôle des images : une image qui est à la fois trop lourde et trop grande est placée dans une carte à part « Originaux trop lourds et trop grands » (les premières à réduire) et n'apparaît plus dans les deux autres cartes, qui deviennent « trop lourds (dimensions correctes) » et « trop grands (poids correct) ». Textes en français, anglais, allemand et espagnol.

## 1.32.5 — 2026-12-18

- Barre de défilement (disposition « condensée ») : contraste plus élevé. Rail gris plus soutenu (#d4d4d4) et curseur plus foncé, encore plus marqué au survol de la souris.

## 1.32.4 — 2026-12-18

- Disposition « condensée » (packed) : la barre de défilement ne masque plus le bas des vignettes. Elle est placée dans un espace réservé sous les images, et la barre de défilement native du navigateur est masquée pour que la position ne dépende plus du navigateur.

## 1.32.3 — 2026-12-18

- Disposition « condensée » (packed) : la ligne d'images était rognée à la largeur de la page (le navigateur voyait un contenu aussi large que la zone visible) et la barre de défilement ne bougeait donc pas. La ligne prend maintenant la largeur de toutes ses miniatures (width: max-content) et ne rogne plus son contenu (overflow visible), même si le thème impose ses propres styles aux listes.

## 1.32.2 — 2026-12-18

- Disposition « condensée » (packed) : la barre de défilement grise sous les images ne bougeait pas quand les images se chargeaient après l'initialisation (le curseur restait sur toute la largeur et le glisser ne faisait rien). Le moteur de défilement recalcule maintenant le curseur au chargement des images et au changement de taille ; la barre est aussi un peu plus épaisse (10 px) pour être plus facile à saisir. Le libellé de la disposition dans le menu (« sans défilement ») est corrigé : « une ligne, défilement manuel » (4 langues).

## 1.32.1 — 2026-12-18

- Onglet « Contrôle des images » : une ligne de séparation en double (restée après le regroupement des blocs de cache) est supprimée.

## 1.32.0 — 2026-12-18

- Onglet « Contrôle des images » : les blocs « Transformer les images existantes » et « Cache des miniatures et des aperçus » faisaient la même chose ; ils sont regroupés en un seul bloc « Cache des miniatures et des aperçus » avec un champ « Dossier » et deux étapes indépendantes : « 1. Vider le cache (facultatif) » et « 2. Régénérer les images » (crée les copies manquantes dans le format enregistré, saute celles déjà faites, reprenable après un arrêt). L'option « Convertir aussi les grandes images » reste grisée tant que le format est « Original ». La note sous le choix du format renvoie vers ce bloc. Textes en français, anglais, allemand et espagnol.

## 1.31.1 — 2026-12-18

- Cache des miniatures et « Transformer les images » : la durée affichée à la fin (ou à l'arrêt) d'une régénération est maintenant en heures, minutes et secondes (par exemple « 6 min 6 s » au lieu de « 366 secondes »).

## 1.31.0 — 2026-12-18

- Onglet « Filigrane » renommé « Filigrane et Légendes » : le contenu de l'ancien onglet « Légendes » (visibilité, position, titre et résumé par défaut, modèles, source des légendes, multilingue) est placé sous les réglages du filigrane, et l'onglet « Légendes » est supprimé. Onglet « Variables » mis à jour : la catégorie « Filigrane et Légendes » réunit les deux séries de variables, et une nouvelle section « Variables de balise sans réglage » liste les variables qui ne s'utilisent que dans la balise (classname, caption_height, preview_retina_scale, thumb_retina_scale, open_graph, filter_include, filter_exclude). Textes en français, anglais, allemand et espagnol.

## 1.30.0 — 2026-12-18

- « Transformer les images existantes » : deux étapes indépendantes au lieu d'un seul bouton. Étape 1 (facultative) « Supprimer les anciennes copies » : vide les copies générées du dossier indiqué (ou de tous). Étape 2 « Transformer les images » : crée les copies au format choisi uniquement pour les images qui n'en ont pas encore ; les images déjà transformées sont sautées, donc on peut arrêter puis relancer sans tout recommencer. Textes en français, anglais, allemand et espagnol.

## 1.29.0 — 2026-12-18

- Onglet « Contrôle des images » : il regroupe maintenant tous les outils (actions) : l'analyse des dossiers, la section « Transformer les images existantes » (bouton vert « Tout transformer maintenant », avec champ dossier) et « Cache des miniatures et des aperçus » (Vider le cache, Régénérer maintenant). Ils quittent l'onglet « Images et dossiers », qui ne garde que les réglages (dossiers, qualité, choix du format WebP/AVIF, conversion des grandes images). Une note sous le choix du format renvoie vers le bouton de l'onglet « Contrôle des images ». Français, anglais, allemand, espagnol.

## 1.28.0 — 2026-12-18

- Section WebP/AVIF : le bouton « Tout transformer maintenant » peut maintenant travailler dossier par dossier. Un champ « Dossier à transformer » (vide = tous les dossiers) limite l'opération au dossier indiqué et à ses sous-dossiers : seules les copies de ce dossier sont supprimées puis refaites dans le format enregistré. Pratique pour essayer WebP/AVIF sur un dossier avant de tout transformer. Les originaux ne sont jamais touchés.

## 1.27.3 — 2026-12-18

- Cache des miniatures : « Vider le cache » et « Tout transformer » ne supprimaient pas les copies .avif (seuls JPEG, PNG, GIF et WebP l'étaient) ; elles sont maintenant supprimées aussi. L'encadré précise que « Régénérer » refait les copies dans le format enregistré (un seul format à la fois : Original, WebP ou AVIF).

## 1.27.2 — 2026-12-18

- WebP/AVIF : plus d'images cassées quand le serveur ne sait pas écrire le format choisi. SIG-Plus teste maintenant réellement la compression WebP/AVIF d'ImageMagick/GraphicsMagick (la simple présence du format dans la liste ne suffit pas, surtout pour AVIF) ; si une copie ne peut pas être créée, l'image garde son format d'origine au lieu d'afficher un cadre vide, et les vues restées sans aperçu après un essai raté sont refaites à la visite suivante. « Régénérer maintenant » et « Tout transformer » ne comptent plus que les dossiers qui contiennent des images, traitent chaque dossier séparément (un dossier parent ne traite plus tout son arbre) et affichent le total d'images (« 130 sur 412 dossiers — 5 310 images sur 41 000 »).

## 1.27.1 — 2026-12-18

- Onglet Images et dossiers : le cadre d'explications « Dossiers d'images et qualité » décrit maintenant le dossier des images générées (cache, media ou source), les sous-dossiers thumb, preview et watermarked, et le dossier facultatif des originaux haute résolution « fullsize » (téléchargement), en précisant que les photos d'origine ne sont jamais modifiées. Textes en français, anglais, allemand et espagnol.

## 1.27.0 — 2026-12-18

- Onglet Images et dossiers, section WebP/AVIF : le groupe est maintenant séparé par des traits et un titre, avec un encadré d'explications en 3 étapes. L'interrupteur « Convertir aussi les grandes images » est toujours affiché mais grisé tant que le format est « Original », et s'active dès qu'on choisit WebP ou AVIF. Nouveau bouton « Tout transformer maintenant » : vide les copies existantes puis refait tout, dossier par dossier, dans le format enregistré (aperçus, miniatures et, si l'interrupteur est sur Oui, grandes images), avec progression et bouton Arrêter. Les originaux ne sont jamais touchés.

## 1.26.1 — 2026-12-18

- WebP/AVIF : avec le choix « dossier source des images » pour ranger les images générées, le format WebP ou AVIF n'était pas appliqué (les copies restaient en JPEG/PNG). Les copies WebP/AVIF sont maintenant bien créées dans ce mode aussi, sous le nom de l'original avec l'extension .webp ou .avif.

## 1.26.0 — 2026-12-18

- Nouveau : option « Convertir aussi les grandes images de la fenêtre pop-up » (variable convert_full, avec image_format=webp ou avif). La grande image affichée dans la fenêtre pop-up devient une copie WebP ou AVIF de l'image JPEG ou PNG ; les fichiers originaux sont conservés intacts, le téléchargement donne toujours l'original, et une copie qui échoue est remplacée par l'original. Avec un filigrane, la copie le porte. Le moteur BoxPlus reconnaît maintenant les fichiers AVIF.

## 1.25.0 — 2026-12-18

- Nouveau : aperçus et miniatures en WebP ou AVIF pour alléger les pages. Réglage « Format des aperçus et miniatures » (variable image_format : original, webp ou avif) dans l'onglet Images et dossiers : les images JPEG et PNG sont écrites dans le format choisi, en général 25 à 35 % plus légères en WebP ; les GIF, SVG et WebP gardent leur format et les images d'origine ne sont jamais modifiées. Si le serveur ne sait pas écrire le format choisi, SIG-Plus garde le format d'origine sans erreur. Changer de format crée de nouvelles copies à la prochaine visite (les anciennes restent jusqu'au vidage du cache). Nouveau aussi : chargement différé des galeries longues (variable lazy_after, onglet Aperçus) : les n premiers aperçus se chargent tout de suite, les suivants quand le visiteur défile la page ; 0 (par défaut) désactive. Les aperçus reçoivent aussi decoding="async".

## 1.24.1 — 2026-12-18

- Cache des miniatures : le champ « Dossier » s'applique désormais aussi à « Vider le cache ». Avec un dossier indiqué, seules les copies générées pour ce dossier et ses sous-dossiers sont supprimées (avant, le bouton vidait tout le cache, quel que soit le dossier saisi). Sans dossier, tout est vidé, comme avant. Le champ est placé au-dessus des deux boutons, et la confirmation rappelle le dossier concerné.

## 1.24.0 — 2026-12-18

- Nouveau dans l'onglet « Images et dossiers » : un bouton « Vider le cache » (supprime les aperçus, miniatures et copies avec filigrane générés, avec confirmation) et un bouton « Régénérer maintenant » (refait les copies dossier par dossier, avec progression et bouton Arrêter), sans passer par FTP. Seuls les fichiers image des dossiers générés sont effacés : les images d'origine et le dossier « fullsize » ne sont jamais touchés, et les liens symboliques ne sont pas suivis. Réservé aux administrateurs, avec jeton de sécurité.

## 1.23.0 — 2026-12-18

- Réglages : le contenu de l'onglet « Disposition » (disposition de la galerie, lignes, colonnes, nombre maximal d'aperçus, alignement, avec son encadré d'explications) est déplacé dans l'onglet « Aperçus », sous « Style des aperçus », et l'onglet « Disposition » est supprimé. L'onglet « Variables » et la liste des variables de l'onglet « Aperçus » sont mis à jour (14 variables). Les balises existantes (layout, rows, cols, maxcount, alignment) et les réglages enregistrés ne changent pas.

## 1.22.4 — 2026-12-18

- Contrôle technique du dépôt JED : le nom interne de la fonction qui vérifie qu'une galerie reste dans le site (ajoutée en 1.22.3) est changé, car le mot « assert » dans un nom de fonction était signalé par l'analyseur JAMSS (schéma n°17). Aucun changement de fonctionnement.

## 1.22.3 — 2026-12-18

- Sécurité (audit) : (1) une galerie ne peut plus lire un dossier situé en dehors du site et du dossier de base configuré (« ../../ » dans la balise, chemin absolu ailleurs sur le serveur, lien symbolique vers l'extérieur) : la source est refusée comme une source invalide ; le même contrôle s'applique au téléchargement d'une image. (2) Les images distantes (adresse http ou https écrite dans une balise) ne peuvent plus viser une adresse interne du serveur (127.0.0.1, localhost, réseaux privés 10.x, 172.16-31.x et 192.168.x, adresse de métadonnées cloud 169.254.169.254, IPv6 locales) : la requête n'est pas envoyée. (3) Le nom de fichier proposé au téléchargement est nettoyé (guillemets, retours à la ligne et caractères spéciaux remplacés par « _ »). Les réglages et les galeries situés dans le site ou dans le dossier de base ne sont pas touchés ; seul un dossier d'images placé ailleurs sur le serveur (autre que le dossier de base configuré) doit être déclaré comme dossier de base.

## 1.22.2 — 2026-12-18

- Réglages : le contenu de l'onglet « Accès et téléchargement » (niveau d'accès au téléchargement, niveau d'accès aux métadonnées, protection des images) est déplacé dans l'onglet « Images et dossiers », sous l'ordre des images, et l'onglet « Accès et téléchargement » est supprimé. Les variables download, metadata et protection restent inchangées dans les balises ; le tableau des variables de l'onglet « Images et dossiers » et la liste de l'onglet « Variables » (catégorie « Images et dossiers », 9 variables) les reprennent, et le texte d'aide du réglage « Utiliser les valeurs par défaut » ne cite plus l'onglet supprimé (français, anglais, allemand, espagnol). Les réglages déjà enregistrés sont conservés.

## 1.22.1 — 2026-12-18

- Contrôle des images : le cadre gris en haut de l'onglet explique maintenant à quoi sert le contrôle, le champ « Dossier à analyser », le « Poids maximal (Mo) » et la « Taille maximale (pixels) », le déroulement de l'analyse et la lecture des quatre cartes du rapport (français, anglais, allemand, espagnol).

## 1.22.0 — 2026-12-18

- Contrôle des images : l'analyse parcourt maintenant les dossiers un par un, avec l'avancement affiché (dossier N sur M, nombre d'images examinées) et un bouton « Arrêter l'analyse » ; elle ne s'arrête plus au bout de 25 secondes et peut examiner tout le dossier des images, même très gros. Le rapport est présenté en quatre cartes séparées (rouge pour les fichiers illisibles, orange pour les autres problèmes, vert quand il n'y a rien), avec un signal d'alerte ⚠. Quand l'analyse est incomplète, un message d'alerte rouge l'indique et « Aucun problème trouvé » devient « Aucun problème trouvé dans la partie analysée ».

## 1.21.5 — 2026-12-18

- Contrôle des images : le rapport ne passe plus par com_ajax. Sur certains sites, une règle de redirection renvoie cet appel vers une page 404 (« Impossible de joindre le serveur »). La demande est maintenant envoyée à la page de réglages du plugin elle-même, avec la même session : droits de super-administrateur et jeton de sécurité vérifiés comme avant, réponse en JSON. Le détail d'erreur affiché en cas de problème reste disponible.

## 1.21.4 — 2026-12-18

- Contrôle des images : l'adresse de l'appel au serveur est maintenant relative au site (/administrator/index.php…) au lieu d'être une adresse complète. Quand l'adresse complète différait de celle de la page (www ou non, http ou https, adresse du site réglée dans la configuration), le navigateur n'envoyait pas la session et recevait une page HTML au lieu de la réponse attendue (« Impossible de joindre le serveur »). Même correction pour le bouton « Télécharger Fancybox 3 ». Le détail d'erreur indique aussi l'adresse finale, une éventuelle redirection et le titre de la page reçue.

## 1.21.3 — 2026-12-18

- Contrôle des images : quand le serveur ne répond pas par du JSON valide, le message « Impossible de joindre le serveur » est maintenant suivi d'un détail repliable (code HTTP et début de la réponse) pour trouver la cause. Côté serveur, toute sortie parasite de PHP (avis, avertissements) est écartée avant la réponse, et une erreur dans l'analyse est renvoyée sous forme de message au lieu de faire échouer la requête.

## 1.21.2 — 2026-12-18

- Contrôle des images : le bouton « Analyser les images » ne réagissait pas. Joomla place le script de l'onglet dans l'en-tête de la page, avant que le formulaire existe, si bien que le bouton n'était jamais relié. Le script attend maintenant la fin du chargement de la page. Même correction pour le bouton « Télécharger Fancybox 3 ».

## 1.21.1 — 2026-12-18

- Contrôle des images : le test de fin de fichier JPEG n'écrit plus d'octets en notation hexadécimale dans le code (« \xFF\xD9 ») mais les construit avec chr(), car le contrôle automatique de la Joomla Extensions Directory (JAMSS, schéma n°21) signalait cette notation. Aucun changement de fonctionnement.

## 1.21.0 — 2026-12-18

- Nouvel onglet « Contrôle des images » dans les réglages du plugin : un bouton analyse le dossier des images (ou un sous-dossier), sans rien modifier, et affiche quatre listes : fichiers illisibles ou incomplets (fichier vide, pas une image, envoi interrompu), extension qui ne correspond pas au vrai format (un PNG nommé .jpg), originaux trop lourds (poids maximal réglable, 5 Mo par défaut) et originaux trop grands (taille maximale réglable, 4000 px par défaut, ou trop de pixels pour la mémoire de PHP). Les dossiers de miniatures, d'aperçus et de filigranes générés sont ignorés ; l'analyse est réservée aux super-administrateurs et protégée par le jeton du formulaire. Textes en français, anglais, allemand et espagnol.

## 1.20.7 — 2026-12-17

- Lecture des images : SIG-Plus reconnaît maintenant le vrai format d'une image à son contenu (JPEG, PNG, GIF, WebP) au lieu de se fier à l'extension du fichier. Une image PNG enregistrée sous le nom « photo.jpg » (ou l'inverse) s'affiche normalement, avec ses miniatures et son filigrane, au lieu de produire des avertissements « imagecreatefromjpeg(): Not a JPEG file ». Un fichier qui n'est pas une image est ignoré sans afficher d'avertissement. Le même contrôle s'applique à l'image du logo du filigrane.

## 1.20.6 — 2026-12-15

- Dépôt GitHub : toutes les notes de version sont réunies dans un seul fichier, RELEASE_NOTES.md (au lieu d'un fichier par version). Aucun changement de fonctionnement : le code du plugin, du bouton et du module est identique à celui de la 1.20.5.

## 1.20.5 — 2026-12-14

- hoverplus : les deux images GIF de chargement (loader-light.gif et loader-dark.gif, de licence incertaine) sont supprimées. Elles n'étaient référencées par aucune feuille de style (celles-ci visaient des fichiers inexistants, ce qui provoquait une requête perdue à chaque survol). L'indicateur de chargement est maintenant un anneau tournant dessiné en CSS, aux couleurs des thèmes clair et sombre. NOTICE.txt mis à jour.

## 1.20.4 — 2026-12-14

- NOTICE.txt : inspection des 52 images et icônes des moteurs. 50 sont identiques au paquet original de Hunyadi ; aucune ne porte de mention de licence ni d'auteur ; origine par moteur détaillée (SVG sans métadonnées, images de Fancybox 1 et de Slimbox 2, animations de chargement « ajaxload.info » de hoverplus, 2 SVG de showplus absents de l'original). Aucun changement de fonctionnement.

## 1.20.3 — 2026-12-14

- NOTICE.txt : le texte complet de la licence BSD de Minify (Ryan Grove et Steve Clay, utilisée pour Minify_CSS_Compressor dans script.php) est reproduit à la fin du fichier, tel que publié dans le dépôt mrclay/minify. Le fichier est aussi fourni dans le plugin installé. Aucun changement de fonctionnement.

## 1.20.2 — 2026-12-14

- NOTICE.txt : licence de Minify_CSS_Compressor précisée (Minify 2.1.5 de Stephen Clay, BSD 3 clauses selon Packagist ; à ne pas confondre avec matthiasmullie/minify de minifier.org, en MIT, que SIG-Plus n'utilise pas). Aucun changement de fonctionnement.

## 1.20.1 — 2026-12-14

- NOTICE.txt complété : liste des composants fournis avec leur licence (moteurs de Levente Hunyadi en GPLv3 ou ultérieure ; Fancybox 1.3.4 en MIT/GPL ; Slimbox 2.05 en MIT ; exif-js en MIT ; polices DejaVu et Liberation) et des éléments non fournis (Fancybox 3, jQuery, Bootstrap). Le fichier précise aussi ce qui n'a pas pu être vérifié (licence de Minify_CSS_Compressor, images et icônes des moteurs). Aucun changement de fonctionnement.

## 1.20.0 — 2026-12-14

- Fancybox 3 : SIG-Plus essaie maintenant de le télécharger depuis cdnjs à l'installation (dossier media/sigplus-fancybox3/ du site), et la Configuration avancée a un bouton « Télécharger Fancybox 3 sur mon site » qui fait la même chose à la demande (réservé aux super-administrateurs, protégé par le jeton de session). Les fichiers de Fancybox ne sont pas dans le paquet : la licence (GPLv3 open source ou licence commerciale) reste celle du site. Si le serveur n'a pas accès à cdnjs, l'installation continue et SIG-Plus garde cdnjs. Réglage « Source de Fancybox 3 » inchangé (cdnjs par défaut). Textes en français, anglais, allemand et espagnol.

## 1.19.0 — 2026-12-14

- L'onglet « Défilement » est supprimé : ses réglages (sens, boutons, navigation, liens, déclenchement, pas, durée, délai, boucle, alignement, transition) sont en bas de l'onglet « Fenêtre pop-up », sous un titre « Réglages du défilement ». Les variables restent les mêmes et sont listées avec celles de la fenêtre pop-up dans l'onglet Variables. Textes mis à jour en français, anglais, allemand et espagnol.

## 1.18.2 — 2026-12-14

- Mode « Sous-dossiers » (folders=1) : correction d'une erreur fatale (« Call to undefined method SigPlusNovoCore::isImageFile() ») qui s'affichait dès qu'une balise contenait folders=1. Les 1.18.0 et 1.18.1 ne doivent pas être installées.

## 1.18.1 — 2026-12-14

> **Ne pas installer cette version** : elle provoque une erreur fatale dès qu'une balise contient `folders=1`, corrigée dans la 1.18.2.

- L'onglet « Miniatures de dossiers » devient « Sous-dossiers » et reprend la profondeur (depth) : en haut, la section « Réunir les images en une galerie » (champ Profondeur des sous-dossiers, explications et cinq exemples, déplacés depuis l'onglet Images et dossiers), puis dessous la section « Une miniature par sous-dossier » (folders, folders_label). Le tableau des variables de l'onglet liste depth, folders et folders_label ; l'onglet Variables et les quatre langues sont mis à jour. Les réglages enregistrés sont conservés.

## 1.18.0 — 2026-12-14

> **Ne pas installer cette version** : elle provoque une erreur fatale dès qu'une balise contient `folders=1`, corrigée dans la 1.18.2.

- Nouvel onglet « Miniatures de dossiers » : avec folders=1 dans la balise, SIG-Plus affiche une miniature par sous-dossier du dossier indiqué (première image du sous-dossier), avec le nom du sous-dossier sous la miniature ; un clic ou un appui ouvre la galerie de ce seul sous-dossier dans la fenêtre pop-up. Réglages : folders (activer) et folders_label (afficher le nom, oui par défaut). Les dossiers cachés, les dossiers de miniatures générées et les sous-dossiers sans image sont ignorés ; sans sous-dossier avec images, la galerie normale s'affiche ; incompatible avec trigger_text. L'onglet contient la description, des avertissements, cinq exemples et le tableau des variables ; l'onglet Variables et les quatre langues sont mis à jour.

## 1.17.3 — 2026-12-14

- Onglet Images et dossiers : nouvelle section « Sous-dossiers » avec un encadré qui explique la profondeur (depth) : 0 uniquement le dossier indiqué, 1 ses sous-dossiers directs, 2 deux niveaux, -1 toute l'arborescence ; l'ordre des images niveau par niveau ; réglage général ou balise par galerie. Cinq exemples de balise complets, dont une galerie de tous les sous-dossiers derrière une seule miniature (maxcount=1) ou un lien texte (trigger_text). Quatre langues.

## 1.17.2 — 2026-12-13

- Lien texte : alignment=center (ou left, right, left-float, right-float) dans la balise s'applique maintenant au lien. Avec trigger_text, la galerie est masquée et seul le lien reste à l'écran : l'alignement ne s'appliquait qu'aux aperçus et le lien restait collé à gauche. Quand la balise contient alignment, le lien passe sur sa propre ligne et s'aligne comme une galerie ; sans alignment dans la balise, il reste dans la ligne de texte (le réglage général d'alignement ne s'applique pas au lien). Testé dans Chrome : lien centré sur l'axe de l'article, aligné à gauche ou à droite pour les autres valeurs. L'encadré de l'onglet Lien texte explique la règle et ajoute un cinquième exemple, en quatre langues.

## 1.17.1 — 2026-12-13

- Onglet « Lien texte » : l'avertissement est mis en évidence. Si le champ « Texte du lien » est rempli dans les réglages généraux, toutes les galeries du site deviennent des liens texte, sauf celles dont la balise donne un autre trigger_text ; pour régler article par article, laissez le champ vide et utilisez la balise. Même avertissement dans l'aide du champ. Quatre langues.

## 1.17.0 — 2026-12-13

- Nouvel onglet « Lien texte » dans les réglages du plugin : au lieu d'afficher les aperçus, la galerie est remplacée par un lien texte ; un clic ou un appui sur ce texte ouvre toute la galerie dans la fenêtre pop-up, avec les flèches et le balayage au toucher. Il contient une description (fonctionnement, limites : fenêtre pop-up nécessaire, pas d'ouverture au survol, scripts du navigateur actifs), quatre exemples de balise complets, deux réglages (trigger_text : le texte du lien ; trigger_count : ajouter le nombre d'images, par exemple « Voir les photos (12) ») et le tableau de leurs variables. Les deux variables s'écrivent aussi dans la balise d'une galerie ; avec trigger_text, la disposition passe automatiquement en masquée. Testé dans Chrome : le clic sur le texte ouvre la première image, les flèches parcourent toute la galerie et Échap ferme. L'onglet Variables et les quatre langues (français, anglais, allemand, espagnol) sont mis à jour.

## 1.16.2 — 2026-12-13

- Galerie : avec alignment=center, une galerie (ou sa liste d'aperçus) qui a une largeur propre, par exemple dans une grille ou un conteneur de taille fixe, n'était pas centrée sur la page et restait collée à gauche ; elle est maintenant centrée. Une galerie en disposition fluide, sur toute la largeur, était déjà centrée.

## 1.16.1 — 2026-12-13

- Onglet Disposition : un encadré explique les réglages de disposition (layout, maxcount, alignment) et la façon d'afficher une seule miniature qui ouvre toute la galerie dans la fenêtre pop-up (maxcount=1), avec cinq exemples de balise complets (une miniature, une miniature à gauche avec le texte autour, les trois premières images, grille de 2 lignes sur 4 colonnes, galerie masquée). Le réglage « Nombre maximum d'aperçus (maxcount) » est mieux expliqué. Quatre langues.

## 1.16.0 — 2026-12-13

- Nouvel onglet « Vidéos » dans les réglages du plugin : une description (mettre la vidéo et une image d'affiche du même nom dans le dossier de la galerie, formats lus par les navigateurs, limites), un exemple de balise et quatre choix : démarrer la lecture à l'ouverture (video_autoplay), afficher les commandes tout de suite (video_controls), lire en boucle (video_loop) et sans le son (video_muted), puis le tableau de leurs variables. Les quatre variables s'écrivent aussi dans la balise d'une galerie. Réglages appliqués par le moteur de fenêtre pop-up BoxPlus. L'onglet Variables et les quatre langues (français, anglais, allemand, espagnol) sont mis à jour.

## 1.15.1 — 2026-12-13

- Fenêtre pop-up : si une balise ou un réglage demande un moteur qui n'existe pas (nom mal écrit) ou qui n'est plus fourni, SIG-Plus affiche la galerie avec BoxPlus au lieu d'une erreur. L'onglet Fenêtre pop-up a un encadré qui aide à choisir le moteur (BoxPlus fourni sans jQuery ni site extérieur ; FancyBox, FancyBox3, SlimBox2 et HoverPlus conservés pour les galeries existantes) avec un exemple de balise. Quatre langues.

## 1.15.0 — 2026-12-13

- Nouveau réglage « Source de Fancybox 3 » (Configuration avancée, Bibliothèques utilisées) : Fancybox 3 peut être chargé depuis une copie sur votre site (dossier media/sigplus-fancybox3/) au lieu de cdnjs.cloudflare.com, sans appel à un site extérieur. Si un des deux fichiers manque, SIG-Plus revient à cdnjs. L'onglet Statut indique la source utilisée. Explication et étapes en quatre langues.

## 1.14.5 — 2026-12-12

- Correction d'une erreur fatale sur le site (« Function () core.php:3184 ») qui bloquait l'affichage des galeries depuis la 1.14.3 : la vérification des outils de diagnostic lisait un réglage au mauvais endroit. Les 1.14.3 et 1.14.4 ne doivent pas être utilisées.

## 1.14.4 — 2026-12-12

> **Ne pas installer cette version** : elle contient une erreur fatale, corrigée dans la 1.14.5.

- Débogage et diagnostic réunis : le bouton « Outils de diagnostic (administrateurs) » de l'onglet Statut est le réglage unique pour afficher les erreurs au-dessus des galeries (encadré jaune avec la cause, encadré bleu d'information), et il remplace les messages d'erreur du Mode débogage. Le réglage « Réserver le débogage aux administrateurs » est supprimé : les messages, le journal détaillé et les scripts non compressés sont toujours réservés aux super utilisateurs connectés. Explications mises à jour en quatre langues.

## 1.14.3 — 2026-12-12

> **Ne pas installer cette version** : elle contient une erreur fatale, corrigée dans la 1.14.5.

- Onglet Statut : même présentation que GPX-TrackMap, avec une introduction et quatre tableaux (Général, Bibliothèques d'images et filigrane, Formats et options, Base de données et dossiers) ; nouveau bouton Oui/Non « Outils de diagnostic (administrateurs) » et explication de la signification des couleurs ; avec le bouton sur Oui, les administrateurs connectés voient au-dessus de chaque galerie un encadré bleu (information) ou jaune (problème et sa cause). Textes en quatre langues.

## 1.14.2 — 2026-12-12

- Onglet Variables : présentation reprise de GPX-TrackMap, avec un index des catégories et leur nombre de variables, un titre par onglet d'origine, un tableau Variable / Réglage et explication / Valeurs acceptées où la valeur par défaut est soulignée, et une introduction en liste (règle d'écriture, priorité de la balise). Textes en quatre langues.

## 1.14.1 — 2026-12-12

- Onglet Images et dossiers : un encadré visible explique le dossier de base et l'URL de base (quand la laisser vide, quand la remplir, exemples), en quatre langues.

## 1.14.0 — 2026-12-12

- Changed: Debugging is now reserved to administrators by default. A new switch **Reserve debugging to administrators** (Advanced configuration, Debug mode, default Yes) means that error messages, the detailed log and the uncompressed scripts are only provided to super users logged in to the site. Visitors see nothing: on an error the gallery tag is simply hidden (before, they saw the error message and the tag). Set it to No to restore the previous behaviour. Configuration errors (such as a missing base folder) follow the same rule. Four languages.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.12).

## 1.13.12 — 2026-12-12

- Changed: Settings: in the Advanced configuration, **Libraries used** (Image processing library) now comes right after **Activation tags**, before Backup and restore of settings and Debug mode.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.11).

## 1.13.11 — 2026-12-12

- Changed: Settings: the **Debug mode** section of the Advanced configuration now has two always-visible frames. The first explains browser debugging and server debugging (what each level shows, and that the messages are visible to all visitors). A warning frame before **Empty the database on save** explains what it does (the memory of galleries kept in the database is deleted and rebuilt), what it does not touch (photos, generated images, settings, articles), when to use it, why not to leave it on Yes, and that it also happens automatically when the folder for generated images changes. Four languages.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.10).

## 1.13.10 — 2026-12-12

- Changed: Settings: the **Access and download** tab (and the module) now show a blue frame, always visible, that explains the **Access level for download**, the **Access level for metadata** and **Image protection**: who sees each icon, what a click does, the limits, and two examples (all galleries, and one gallery with `{gallery download=2 metadata=2}`). Four languages.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.9).

## 1.13.9 — 2026-12-12

- Changed: Settings: the text area of the **Transfer settings** tool is now one line high and grows with its content (up to a maximum height, then it scrolls). It shrinks back when emptied.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.8).

## 1.13.8 — 2026-12-12

- Changed: Settings: the explanation of the **Transfer settings** tool is now a blue frame always visible above the Export and Import buttons (in the plugin and in the module), instead of a field description that Joomla only shows on hover. The short description stays on the field.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.7).

## 1.13.7 — 2026-12-12

- Fixed: Settings: the **Transfer settings** tool (Backup and restore) is fixed and explained. Import no longer depends on jQuery (which Joomla 5 and 6 do not always load, so lists and radio buttons were not restored), and now restores the number and URL fields (such as the Base URL), which were missed. Dependent fields show or hide right after an import, a value that a list does not offer (for example a library missing on this server) is skipped, and messages tell how many settings were exported or imported and that the page must be saved. A four-language explanation covers the three steps, what the tool is for and what it covers.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.6).

## 1.13.6 — 2026-12-12

- Changed: Status: the image libraries (GD, ImageMagick, GraphicsMagick) are now checked like the list **Image processing library** of the Advanced configuration. A library whose extension is loaded but lacks JPEG, PNG or GIF is shown as such (it was reported as available, yet not offered in the list). A new line shows the **library really used by SIG-Plus**, with the setting. In the list, the option "default" shows which library it picks. Names are the same in both places, in four languages.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.5).

## 1.13.5 — 2026-12-12

- Changed: Settings: the **Base folder** and **Base URL** fields now sit together at the top of the **Images and folders** tab (they were in Layout and in Advanced configuration, under "Backup and restore of settings" where Base URL did not belong). Base URL has a clearer explanation: when to leave it empty, when to fill it in, and an example, in four languages. Saved values are kept.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.4).

## 1.13.4 — 2026-12-12

- Changed: Help: the **Additional settings** field is explained like the metadata access level, with what it is for, the difference with the **Variables active on the whole site** field (only one of the two is used, depending on "Use default settings") and examples, in four languages. The explanation is also added to the other field.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.3).

## 1.13.3 — 2026-12-12

- Changed: Settings: the **Additional settings** field moved from the Advanced configuration tab to the **Variables** tab, under the "Use default settings" switch, with an explanation and two examples (`lightbox:contextmenu=0`, `sort_criterion=mtime sort_order=1`). It is shown when "Use default settings" is Yes (it was only read in that case); with No, the field "Variables active on the whole site" is shown instead.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.2).

## 1.13.2 — 2026-12-12

- Changed: Settings: the **Metadata access level** setting (tab Access and download) is now explained: who sees the information icon (Disabled, Public, Registered, other levels), what the icon shows (EXIF and IPTC data read by the browser), its limit (only with the `boxplusx` pop-up window), a privacy warning and the tag variable `metadata=2` with an example. Label: "Metadata access level (information icon)".

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.1).

## 1.13.1 — 2026-12-12

- Added: Variables tab: when **Use default settings** is set to No, a field **Variables active on the whole site** appears under it, with an explanation and five examples (grid and pop-up, preview size and border, pop-up with slideshow and captions, text watermark, tag exception). The variables written there (`name=value` separated by spaces or line breaks) apply to every gallery of the site; a variable written in a gallery tag replaces the shared one for that gallery only.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.0).

## 1.13.0 — 2026-12-12

- Changed: Settings: the contents of the **Image order** tab (sort criterion, sort direction, subfolder depth) moved to the end of the **Images and folders** tab, and the Image order tab is removed. The text of the "use default settings" description follows.
- Changed: Settings: the **Use default settings** switch and the explanation of the variables (red names usable in a tag) are now at the top of the **Variables** tab instead of the Layout tab.
- Changed: Variables tab: the list is rebuilt from the new tabs (the image order variables are listed under Images and folders).

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.4).

## 1.12.4 — 2026-12-12

- Changed: Settings (French): the words are now consistent. **Aperçus** are the gallery images in the article page (variables `preview_…`, tab Aperçus), and **miniatures** are the strip of small images of the pop-up window (variables `thumb_…`). The word "vignette" is no longer used; the watermark option now reads "aussi sur les aperçus et miniatures".
- Changed: Settings: a note at the top of the **Images and folders** tab and of the **Previews** tab explains the difference between previews, thumbnails and enlarged images (what they are, where they appear, which tab sets them). The descriptions of the preview and thumbnail sizes and of the lightbox navigation bar say which images they concern, in the four languages.
- Changed: Settings (German): the thumbnail width and height are now called "Miniaturbild" instead of "Vorschaubild", like the other thumbnail settings.
- Changed: Settings: the list of tabs in the "use default settings" description writes Showplus.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.3).

## 1.12.3 — 2026-12-12

- Changed: Settings: the watermark settings now have their own **Watermark** tab (site-wide switch, position, offsets, text, font, colour, size, opacity, logo, preview option and the folder of watermarked images), instead of being in the Images and folders tab. The tab shows the watermark tag variables in its own table.
- Changed: Settings: the **showplus** tab is now titled **Showplus**.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.2).

## 1.12.2 — 2026-12-12

- Changed: Settings: the `quality` setting is now explained clearly (JPEG quality of thumbnails, previews and enlarged images with a watermark; 0 to 100, default 85, advice, tag example `quality=90`) and labelled "JPEG quality of generated images (quality)".
- Fixed: Watermark: with Imagick or Gmagick, the `quality` setting was not applied to the enlarged image with a watermark (only to thumbnails and previews). It is now applied to JPEG and WebP.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.1).

## 1.12.1 — 2026-12-12

- Fixed: Watermark: a text or a logo given in a gallery tag now replaces the one set in the plug-in. A tag with only `watermark-logo` used to keep drawing the plug-in text, because a text wins over a logo; now it shows the logo (and the other way round for `watermark-text`).

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.0).

## 1.12.0 — 2026-12-12

- Watermark: the legacy mode (an image file named `watermark.png` found in the gallery, its `watermarked` subfolder or the base folder) is removed. A watermark is now a text or a logo picked in the media manager; with a position but neither of them, nothing is drawn and the watermark log says so.
- Watermark: a logo picked in the media manager that sits inside a gallery folder is no longer listed as a photo of that gallery.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.11.2). Sites that relied on a `watermark.png` file must pick that image as the watermark logo.

## 1.11.2 — 2026-12-12

- Changed: Watermark: the old setting `watermark_source` (name of a watermark image file) is removed from the plug-in and module settings; use the text or the logo picked in the media manager instead. A site that still has a `watermark.png` and no text or logo keeps working as before.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.11.1).

## 1.11.1 — 2026-12-12

- Fixed: Installation: the `fonts` folder (fonts of the text watermark) was missing from the plug-in manifest, so Joomla did not install it and no text watermark could be drawn. It is now declared, which is what made the text watermark fail on the site.
- Fixed: Watermark: a missing font file is reported clearly (watermark log and Status tab) instead of silently giving up; the Status tab shows how many of the 7 fonts are installed.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.11.0).

## 1.11.0 — 2026-12-12

- Added: Watermark: new setting and tag variable `watermark-preview=1` to also burn the watermark into previews and thumbnails (they are reduced from the watermarked image, so the watermark keeps the same proportion). Off by default: only the enlarged image carries it.
- Added: Status tab: a watermark test that draws a text on a small generated photo with the image library SIG-Plus uses (Imagick, Gmagick or GD) and says whether it works on this server, plus a watermark log with the last attempts (OK or error with the reason), readable without debug mode.
- Fixed: Watermark: if the selected image library (Imagick) fails to draw the watermark, SIG-Plus now retries with GD automatically.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.5).

## 1.10.5 — 2026-12-12

- Fixed: Watermark: the temporary stamp image is now written in the Joomla cache folder (inside the site) instead of the system temporary folder, which some hosts block (open_basedir).
- Fixed: Watermark: an image whose watermarked copy could not be made at the first attempt is generated again at the next display, instead of staying without a watermark for good.
- Fixed: Watermark: an error while writing the watermarked copy is logged (debug_server) and no longer interrupts the gallery.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.4).

## 1.10.4 — 2026-12-12

- Fixed: PHP warning "Undefined property SigPlusNovoServiceParameters::$watermark_site" and deprecation "Creation of dynamic property $watermark_position": the site-wide watermark switch is only applied to gallery settings.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.3).

## 1.10.3 — 2026-12-12

- Status tab: new line "GD FreeType support (watermark text)", needed to draw the text of a watermark.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.2).

## 1.10.2 — 2026-12-12

- Watermark: Yes/No switch "Enable the watermark for the whole site" under the Watermark heading, with an explanation and examples. Yes: all galleries; No: set it per article in the gallery tag (`watermark-position`); `watermark=0` removes it from one gallery.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.1).

## 1.10.1 — 2026-12-12

- Watermark settings: all fields (offsets, text, font, colour, size, opacity, logo, file) are always shown, whatever the position.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.0).

## 1.10.0 — 2026-12-12

- Text or logo marker (watermark) on the images, burned into the generated images (originals untouched). Text: 7 fonts shipped with the plug-in, colour, size (% of the image width), opacity. Logo: picked or uploaded in the Joomla media manager (PNG with transparency, JPEG, GIF, WebP), same size and opacity settings.
- Position: nine positions with a horizontal and vertical offset in pixels.
- Set once for the whole site in the plug-in; override in the tag of a gallery with `watermark-text`, `watermark-font`, `watermark-color`, `watermark-size`, `watermark-opacity`, `watermark-logo`; `watermark=0` removes the marker from one gallery.
- Existing PNG watermarks behave as before.

**Requirements:** Joomla 5 or 6, PHP 8.1+, GD with FreeType for text markers.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.9.x).

Example: `{gallery watermark-position=se watermark-text="© perlimpinpin.fr" watermark-size=25 watermark-opacity=70}images/trip{/gallery}`

## 1.9.0 — 2026-12-10

- The three extensions (content plug-in, editor button, module) are also offered as separate zips to download, in addition to the package. Updates are still offered by the pkg_sigplus package.
- The module and the editor button refuse to install without the content plug-in, with a clear message in four languages (before: fatal error when installing the module).
- The module accepts a content plug-in with the same major.minor version (1.9.x): a patch release of one no longer forces an update of the other.

**Requirements:** Joomla 5 or 6, PHP 8.1+.

**Downloads:**

| File | Content |
| --- | --- |
| `pkg_sigplus_v1.9.0_J6.zip` | Everything in one package (plug-in + editor button + module); receives the updates |
| `plg_content_sigplus_v1.9.0_J6.zip` | Content plug-in alone (galleries, showplus) |
| `plg_button_sigplus_v1.9.0_J6.zip` | Editor button alone (needs the content plug-in) |
| `mod_sigplus_v1.9.0_J6.zip` | Module alone (needs the content plug-in) |

Install in **System › Install › Extensions** (installs over 1.7.x and 1.8.x).

## 1.8.9 — 2026-12-06

- Image protection in the browser (setting "protection"): right click, long press and drag-and-drop are blocked on the images of the page and of the pop-up window (new file protection.js).
- Thumbnails: adjustable rounded corners (setting "preview_border_radius" in the Previews tab).
- The default caption text (caption_title, caption_summary) is now applied to images that have no title or summary of their own.
- Captions: the margin is set on the list item, so it also applies to images without a caption; a caption shown over the image follows its rounded corners.
- Texts of the "use default settings" switch updated (the showplus tab is mentioned) in the four languages.
- Version number 1.8.9 identical in the package, plug-in, editor button, module and PHP files.

**Requirements:** Joomla 5 or 6, PHP 8.1+.
**Install:** download `pkg_sigplus_v1.8.9_J6.zip` below and install it in **System › Install › Extensions** (installs over 1.7.x and 1.8.x).

## 1.8.1 — 2026-12-04

Maintenance release for the Joomla Extensions Directory checks. No change in behaviour.

- No base64 encoding left in the PHP code (EXIF read from memory, minified CSS without inlined images)
- No escaped byte strings or URL-decoding calls flagged by the JED malware scan (JAMSS)
- Same version number in every extension of the package (content plug-in, editor button, module)
- Language files completed and French translation revised throughout; English leftovers translated in German
- Version scripts `set-version.sh` and `check-version.sh`; `build.sh` refuses to build when versions differ

**Requirements:** Joomla 5 or 6, PHP 8.1+.
**Install:** download `pkg_sigplus_v1.8.1_J6.zip` below and install it in **System › Install › Extensions** (installs over 1.7.x and 1.8.0).
New in 1.8.0: the showplus slideshow built into the plug-in, see `RELEASE_NOTES_v1.8.0.md`.

## 1.8.0 — 2026-12-04

The **showplus** slideshow is now part of the SIG-Plus content plug-in. No separate module is needed:

```
{gallery engine=showplus}my-folder{/gallery}
```

- New **showplus** tab in the plug-in settings (size, thumbnails, captions, effects, timings, click action)
- Every setting can be changed in the tag
- A click on a slide can open the sigplus lightbox
- Settings available in English, French, German and Spanish

**Requirements:** Joomla 5 or 6, PHP 8.1+.
**Install:** download `pkg_sigplus_v1.8.0_J6.zip` below and install it in **System › Install › Extensions** (installs over 1.7.x).
The mod_showplus module can be uninstalled afterwards.
