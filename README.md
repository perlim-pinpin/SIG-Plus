# Perlimpinpin Gallery

![Version](https://img.shields.io/badge/version-2.0.0-0594d0)
![Joomla](https://img.shields.io/badge/Joomla-5%20%7C%206-1a3867)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![Licence](https://img.shields.io/badge/licence-GPL--3.0--or--later-green)

**Image galleries, pop-up window, slider and showplus slideshow for Joomla 5 and 6 — with one simple tag.**

```
{gallery}my-folder{/gallery}
```

![Perlimpinpin Gallery](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-presentation.png)

Perlimpinpin Gallery is a further development of [sigplus Image Gallery Plus](https://hunyadi.info.hu/projects/sigplus) by Levente Hunyadi, maintained for Joomla 5 and 6 by [perlimpinpin.fr](https://www.perlimpinpin.fr).

🇫🇷 [Version française](README.fr.md)

> **Renamed in 2.0.0.** This extension was called **SIG-Plus** up to version 1.62.x. It is now **Perlimpinpin Gallery**, with its own extension names (`pkg_perlimpinpingallery`, `plg_content_perlimpinpingallery`, `plg_editors-xtd_perlimpinpingallery`, `mod_perlimpinpingallery`), because the names `sigplus` and `plg_content_sigplus` belong to the original sigplus in the Joomla Extensions Directory. The `{gallery}` tag and the CSS classes (`sigplus-*`) are unchanged, so articles and templates keep working. Installing 2.0.0 takes over the settings, switches the former plug-in off and moves existing module instances; see *Upgrading from SIG-Plus* below.


## Features

- **Galleries** from a folder on your server or from Flickr, several per article
- **Layouts**: fixed grid with slider, free flow, packed, or hidden (pop-up only); responsive
- **Pop-up window**: boxplus, Bootstrap Modal, Fancybox or Slimbox2
- **Slider and carousel**, horizontal or vertical
- **showplus slideshow** built into the plug-in: transition effects (fade, push, scan, Ken Burns…), captions, thumbnail bar — no separate module
- **Automatic thumbnails**, progressive loading, galleries of 100+ images
- **Captions** from a `labels.txt` file or from IPTC/EXIF metadata, multilingual
- **Watermark** (text with choice of font and colour, or logo from the media manager; position, size, opacity), download and metadata buttons with access levels
- **Defaults in the back-end**, each one can be changed per gallery in the tag
- **Editor button** and **module** included
- **Joomla! Update System** support
- **Languages**: English, Deutsch, Español, Français, Italiano, Polski, Português (PT), Русский, Українська, العربية

## Requirements

- Joomla 5.x or 6.x
- PHP 8.1 or later, with the GD, Imagick or Gmagick extension

## Installation

Perlimpinpin Gallery is made of three extensions that can be installed together or one by one:

| File | Content | Needs |
| --- | --- | --- |
| `pkg_perlimpinpingallery_v2.0.0_J6.zip` | Package with the three extensions below | |
| `plg_content_perlimpinpingallery_v2.0.0_J6.zip` | Content plug-in: galleries, pop-up window, showplus | |
| `plg_button_perlimpinpingallery_v2.0.0_J6.zip` | Editor button to insert a gallery | content plug-in |
| `mod_perlimpinpingallery_v2.0.0_J6.zip` | Module that shows a gallery | content plug-in |

1. Download the file(s) from the [Releases](../../releases) page or from [perlimpinpin.fr](https://www.perlimpinpin.fr/media/Perlimpinpin-Gallery/telechargements/pkg_perlimpinpingallery_v2.0.0_J6.zip).
2. In the Joomla administrator, go to **System › Install › Extensions** and upload the file. To install the extensions separately, install the content plug-in first: the button and the module refuse to install without it.
3. The content plug-in is enabled on install. Set the defaults in **System › Plugins › Content - Image gallery - Perlimpinpin Gallery**.

Updates are offered by the package (**System › Update › Extensions**); the separate zips are for reinstalling one extension.

Later versions are offered in **System › Update › Extensions**.

## Upgrading from SIG-Plus

Joomla's update system does not move an extension from one name to another: install the package of version 2.0.0 once by hand.

1. Make a backup of the site (files and database).
2. Upload `pkg_perlimpinpingallery_v2.0.0_J6.zip` in **System › Install › Extensions**.
3. The installation takes over the settings of the former content plug-in, switches the new plug-in and the new editor button on when the former ones were on, switches the former ones off (they are not uninstalled), and moves the existing module instances to the new module (same position, settings and menu assignment).
4. Open a page with a gallery. Thumbnails and cache data are rebuilt the first time each gallery is shown, in the new folders `cache/perlimpinpingallery` and `media/perlimpinpingallery`, and in new database tables (`#__perlimpinpingallery_*`). Fancybox 3, if used, is downloaded again to `media/perlimpinpingallery-fancybox3`.
5. When everything looks right, uninstall the former SIG-Plus package in **System › Manage › Extensions**. Leftover folders (`cache/sigplus`, `media/sigplus-fancybox3`) can be deleted by hand.

Your articles do not change: the `{gallery}` tag and the CSS classes (`sigplus-*`) are the same. Only custom CSS or links that point at files under `media/sigplus/` must be updated to `media/perlimpinpingallery/`.

## Usage

Put your images in a folder under `images/` (the default base folder), then write the tag in an article:

```
{gallery}holidays/2026{/gallery}
{gallery layout=flow preview_width=200 preview_height=150}holidays/2026{/gallery}
{gallery rows=1 cols=4 rotator_delay=3000}holidays/2026{/gallery}
{gallery lightbox=fancybox caption_position=below}holidays/2026{/gallery}
```

Every setting of the back-end tabs can be used in the tag. The **Variables** table at the bottom of each tab lists the names and values.

## showplus slideshow

Add `engine=showplus` to the tag:

```
{gallery engine=showplus}holidays/2026{/gallery}
{gallery engine=showplus showplus_height=500px showplus_effects=fade/kenburns}holidays/2026{/gallery}
```

| Setting | Values | Default |
| --- | --- | --- |
| `showplus_width` | CSS length (`100%`, `800px`) | `100%` |
| `showplus_height` | CSS length | `400px` |
| `showplus_navigation` | `bottom`, `top`, `start`, `end`, `hidden` | `bottom` |
| `showplus_buttons` | `1`, `0` | `1` |
| `showplus_captions` | `bottom`, `top`, `hidden` | `bottom` |
| `showplus_delay` | display time in ms | `3000` |
| `showplus_duration` | transition time in ms | `800` |
| `showplus_effects` | `fade`, `fold`, `push`, `scan`, `scan-horizontal`, `scan-vertical`, `circle`, `kenburns` | `fade/push/scan/kenburns` |
| `showplus_easing` | `linear`, `quad`, `cubic`, `quart`, `quint`, `expo`, `circ`, `sine`, `back` | `sine` |
| `showplus_order` | `normal`, `reverse`, `random` | `normal` |
| `showplus_click` | `lightbox`, `link`, `none` | `lightbox` |

Defaults are set in the **showplus** tab of the plug-in settings. Put values that contain `%` in quotes, e.g. `showplus_width='80%'`.

## Screenshots

| Layouts | Features | How it works |
| --- | --- | --- |
| ![Layouts](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-mises-en-page.png) | ![Features](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-fonctionnalites.png) | ![How it works](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-utilisation.png) |

## Changelog

See [CHANGELOG.md](CHANGELOG.md) or the [release notes](https://www.perlimpinpin.fr/media/Perlimpinpin-Gallery/changelog.html).

## For developers

### Building the package

```
./build.sh
```

Four installers are written to `dist/` (`pkg_perlimpinpingallery`, `plg_content_perlimpinpingallery`, `plg_button_perlimpinpingallery` and `mod_perlimpinpingallery`, each as `<name>_v<version>_J6.zip`). The SHA-256 checksum of the package is written into `update-server/updates.xml`.

### Releasing a new version

```
./set-version.sh 1.9.1      # sets the version everywhere (manifests, PHP constants, @version headers)
./check-version.sh          # checks that all versions match (build.sh runs it too)
```

Then complete `CHANGELOG.md` and `update-server/changelog.xml`, run `./build.sh` (it fills in the checksums), then publish the files of `update-server/` to `media/perlimpinpingallery/` and the four zips to `media/perlimpinpingallery/telechargements/` on the server.

### Repository layout

| Path | Content |
| --- | --- |
| `plg_content_perlimpinpingallery/` | Content plug-in (galleries, engines, showplus) |
| `plg_button_perlimpinpingallery/` | Editor button |
| `mod_perlimpinpingallery/` | Gallery module |
| `pkg_perlimpinpingallery.xml` | Package manifest |
| `language/` | Package language files (name and description) |
| `update-server/` | `updates.xml`, `changelog.xml` and `changelog.html` for the update server |
| `build.sh`, `set-version.sh`, `check-version.sh` | Build and version scripts |

## Support

Report a problem or suggest an improvement in the [Issues](../../issues) tab.

## Licence

GNU General Public License version 3 or later, see [LICENSE.txt](LICENSE.txt).

Original work © 2009-2026 Levente Hunyadi. showplus © 2011-2022 Levente Hunyadi. Further development, maintenance and Joomla 5/6 adaptation © 2026 perlimpinpin.fr. See [NOTICE.txt](NOTICE.txt).

## Automatic checks

On every push to GitHub (**Actions** tab), `check-all.sh` checks: the syntax of every PHP file (`php -l`, on PHP 8.1 and 8.3), the `defined('_JEXEC') or die` guard as the first statement of each PHP file, the consistency of the version numbers, the same keys in the 14 languages of every language file, the XML files and the JavaScript syntax. The same script runs by hand: `sh check-all.sh`.
