# SIG-Plus — notes de version

Toutes les notes de version de SIG-Plus dans un seul fichier, de la plus récente à la plus ancienne. Le détail complet, version par version, est dans `CHANGELOG.md`.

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
