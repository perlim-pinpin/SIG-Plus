# Perlimpinpin Gallery

![Version](https://img.shields.io/badge/version-2.0.0-0594d0)
![Joomla](https://img.shields.io/badge/Joomla-5%20%7C%206-1a3867)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![Licence](https://img.shields.io/badge/licence-GPL--3.0--or--later-green)

**Galeries d'images, fenêtre pop-up, défilement et diaporama showplus pour Joomla 5 et 6 — avec un simple tag.**

```
{gallery}mon-dossier{/gallery}
```

![Perlimpinpin Gallery](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-presentation.png)

Perlimpinpin Gallery est une évolution de [sigplus Image Gallery Plus](https://hunyadi.info.hu/projects/sigplus) de Levente Hunyadi, maintenue pour Joomla 5 et 6 par [perlimpinpin.fr](https://www.perlimpinpin.fr).

🇬🇧 [English version](README.md)

> **Renommé en 2.0.0.** Cette extension s'appelait **SIG-Plus** jusqu'à la version 1.62.x. Elle s'appelle maintenant **Perlimpinpin Gallery**, avec ses propres noms d'extension (`pkg_perlimpinpingallery`, `plg_content_perlimpinpingallery`, `plg_editors-xtd_perlimpinpingallery`, `mod_perlimpinpingallery`), parce que les noms `sigplus` et `plg_content_sigplus` appartiennent au sigplus d'origine dans le Joomla Extensions Directory. Le tag `{gallery}` et les classes CSS (`sigplus-*`) ne changent pas : les articles et les modèles continuent de fonctionner. L'installation de la 2.0.0 reprend les réglages, désactive l'ancien plugin et déplace les modules existants ; voir *Passer de SIG-Plus à Perlimpinpin Gallery* plus bas.


## Fonctionnalités

- **Galeries** à partir d'un dossier de votre serveur ou de Flickr, plusieurs par article
- **Dispositions** : grille fixe avec défilement, fluide, condensée ou masquée (fenêtre pop-up seule) ; adaptées aux mobiles
- **Fenêtre pop-up** : boxplus, Bootstrap Modal, Fancybox ou Slimbox2
- **Défilement et carrousel**, horizontal ou vertical
- **Diaporama showplus** intégré au plugin : effets de transition (fondu, poussée, balayage, Ken Burns…), légendes, barre de miniatures — sans module séparé
- **Aperçus et miniatures automatiques**, chargement progressif, galeries de plus de 100 images
- **Légendes** depuis un fichier `labels.txt` ou les métadonnées IPTC/EXIF, multilingues
- **Marqueur / filigrane** (texte avec choix de la police et de la couleur, ou logo de la médiathèque ; position, taille, opacité), boutons de téléchargement et de métadonnées selon les niveaux d'accès
- **Réglages par défaut dans l'administration**, chacun modifiable galerie par galerie dans le tag
- **Bouton d'éditeur** et **module** inclus
- **Mises à jour** par le système de Joomla
- **Langues** : français, anglais, allemand, espagnol, italien, polonais, portugais (PT), russe, ukrainien, arabe

## Prérequis

- Joomla 5.x ou 6.x
- PHP 8.1 ou plus, avec l'extension GD, Imagick ou Gmagick

## Installation

Perlimpinpin Gallery se compose de trois extensions, installables ensemble ou une par une :

| Fichier | Contenu | Nécessite |
| --- | --- | --- |
| `pkg_perlimpinpingallery_v2.0.0_J6.zip` | Paquet avec les trois extensions ci-dessous | |
| `plg_content_perlimpinpingallery_v2.0.0_J6.zip` | Plugin de contenu : galeries, fenêtre pop-up, showplus | |
| `plg_button_perlimpinpingallery_v2.0.0_J6.zip` | Bouton d'éditeur pour insérer une galerie | plugin de contenu |
| `mod_perlimpinpingallery_v2.0.0_J6.zip` | Module qui affiche une galerie | plugin de contenu |

1. Téléchargez le ou les fichiers depuis la page [Releases](../../releases) ou sur [perlimpinpin.fr](https://www.perlimpinpin.fr/media/Perlimpinpin-Gallery/telechargements/pkg_perlimpinpingallery_v2.0.0_J6.zip).
2. Dans l'administration de Joomla : **Système › Installer › Extensions**, puis envoyez le fichier. Pour installer les extensions séparément, commencez par le plugin de contenu : le bouton et le module refusent de s'installer sans lui.
3. Le plugin de contenu est activé à l'installation. Réglez les valeurs par défaut dans **Système › Plugins › Contenu - Galerie d'images - Perlimpinpin Gallery**.

Les mises à jour sont proposées par le paquet (**Système › Mise à jour › Extensions**) ; les zips séparés servent à réinstaller une seule extension.

Les versions suivantes sont proposées dans **Système › Mise à jour › Extensions**.

## Passer de SIG-Plus à Perlimpinpin Gallery

Le système de mise à jour de Joomla ne fait pas passer une extension d'un nom à un autre : installez une fois à la main le paquet de la version 2.0.0.

1. Faites une sauvegarde du site (fichiers et base de données).
2. Envoyez `pkg_perlimpinpingallery_v2.0.0_J6.zip` dans **Système › Installer › Extensions**.
3. L'installation reprend les réglages de l'ancien plugin de contenu, active le nouveau plugin et le nouveau bouton d'éditeur si les anciens l'étaient, désactive les anciens (ils ne sont pas désinstallés) et déplace les modules existants vers le nouveau module (même position, mêmes réglages, mêmes menus).
4. Ouvrez une page qui contient une galerie. Les miniatures et les données de cache sont recréées au premier affichage de chaque galerie, dans les nouveaux dossiers `cache/perlimpinpingallery` et `media/perlimpinpingallery` et dans de nouvelles tables de base de données (`#__perlimpinpingallery_*`). Fancybox 3, s'il est utilisé, est de nouveau téléchargé dans `media/perlimpinpingallery-fancybox3`.
5. Quand tout est correct, désinstallez l'ancien paquet SIG-Plus dans **Système › Gérer › Extensions**. Les dossiers restants (`cache/sigplus`, `media/sigplus-fancybox3`) peuvent être supprimés à la main.

Vos articles ne changent pas : le tag `{gallery}` et les classes CSS (`sigplus-*`) sont les mêmes. Seuls un CSS personnalisé ou des liens qui visent des fichiers de `media/sigplus/` doivent être changés en `media/perlimpinpingallery/`.

## Utilisation

Placez vos images dans un dossier sous `images/` (le dossier de base par défaut), puis écrivez le tag dans un article :

```
{gallery}vacances/2026{/gallery}
{gallery layout=flow preview_width=200 preview_height=150}vacances/2026{/gallery}
{gallery rows=1 cols=4 rotator_delay=3000}vacances/2026{/gallery}
{gallery lightbox=fancybox caption_position=below}vacances/2026{/gallery}
```

Chaque réglage des onglets de l'administration peut être utilisé dans le tag. Le tableau **Variables** en bas de chaque onglet en donne les noms et les valeurs.

## Diaporama showplus

Ajoutez `engine=showplus` dans le tag :

```
{gallery engine=showplus}vacances/2026{/gallery}
{gallery engine=showplus showplus_height=500px showplus_effects=fade/kenburns}vacances/2026{/gallery}
```

| Réglage | Valeurs | Par défaut |
| --- | --- | --- |
| `showplus_width` | longueur CSS (`100%`, `800px`) | `100%` |
| `showplus_height` | longueur CSS | `400px` |
| `showplus_navigation` | `bottom`, `top`, `start`, `end`, `hidden` | `bottom` |
| `showplus_buttons` | `1`, `0` | `1` |
| `showplus_captions` | `bottom`, `top`, `hidden` | `bottom` |
| `showplus_delay` | durée d'affichage en ms | `3000` |
| `showplus_duration` | durée de transition en ms | `800` |
| `showplus_effects` | `fade`, `fold`, `push`, `scan`, `scan-horizontal`, `scan-vertical`, `circle`, `kenburns` | `fade/push/scan/kenburns` |
| `showplus_easing` | `linear`, `quad`, `cubic`, `quart`, `quint`, `expo`, `circ`, `sine`, `back` | `sine` |
| `showplus_order` | `normal`, `reverse`, `random` | `normal` |
| `showplus_click` | `lightbox`, `link`, `none` | `lightbox` |

Les valeurs par défaut se règlent dans l'onglet **showplus** du plugin. Mettez entre guillemets les valeurs qui contiennent `%`, par exemple `showplus_width='80%'`.

## Captures d'écran

| Dispositions | Fonctionnalités | Utilisation |
| --- | --- | --- |
| ![Dispositions](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-mises-en-page.png) | ![Fonctionnalités](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-fonctionnalites.png) | ![Utilisation](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-utilisation.png) |

## Notes de version

Voir [CHANGELOG.md](CHANGELOG.md) ou les [notes de version](https://www.perlimpinpin.fr/media/Perlimpinpin-Gallery/changelog.html).

## Pour les développeurs

### Construire le paquet

```
./build.sh
```

Quatre installateurs sont créés dans `dist/` (`pkg_perlimpinpingallery`, `plg_content_perlimpinpingallery`, `plg_button_perlimpinpingallery` et `mod_perlimpinpingallery`, chacun sous la forme `<nom>_v<version>_J6.zip`). L'empreinte SHA-256 du paquet est écrite dans `update-server/updates.xml`.

### Publier une nouvelle version

```
./set-version.sh 1.9.1      # change la version partout (manifestes, constantes PHP, en-têtes @version)
./check-version.sh          # vérifie que toutes les versions sont identiques (build.sh le lance aussi)
```

Complétez ensuite `CHANGELOG.md` et `update-server/changelog.xml`, lancez `./build.sh` (il renseigne les empreintes), puis publiez les fichiers de `update-server/` dans `media/perlimpinpingallery/` et les quatre zips dans `media/perlimpinpingallery/telechargements/` sur le serveur.

### Organisation du dépôt

| Chemin | Contenu |
| --- | --- |
| `plg_content_perlimpinpingallery/` | Plugin de contenu (galeries, moteurs, showplus) |
| `plg_button_perlimpinpingallery/` | Bouton d'éditeur |
| `mod_perlimpinpingallery/` | Module de galerie |
| `pkg_perlimpinpingallery.xml` | Manifeste du paquet |
| `language/` | Fichiers de langue du paquet (nom et description) |
| `update-server/` | `updates.xml`, `changelog.xml` et `changelog.html` pour le serveur de mises à jour |
| `build.sh`, `set-version.sh`, `check-version.sh` | Scripts de construction et de version |

## Support

Signalez un problème ou proposez une amélioration dans l'onglet [Issues](../../issues).

## Licence

GNU General Public License version 3 ou ultérieure, voir [LICENSE.txt](LICENSE.txt).

Œuvre originale © 2009-2026 Levente Hunyadi. showplus © 2011-2022 Levente Hunyadi. Évolution, maintenance et adaptation Joomla 5/6 © 2026 perlimpinpin.fr. Voir [NOTICE.txt](NOTICE.txt).

## Contrôles automatiques

À chaque envoi sur GitHub (onglet **Actions**), `check-all.sh` vérifie : la syntaxe de tous les fichiers PHP (`php -l`, en PHP 8.1 et 8.3), la garde `defined('_JEXEC') or die` en première instruction de chaque fichier PHP, la cohérence des numéros de version, les mêmes clés dans les 14 langues de chaque fichier de langue, les fichiers XML et la syntaxe JavaScript. Le même script se lance à la main : `sh check-all.sh`.
