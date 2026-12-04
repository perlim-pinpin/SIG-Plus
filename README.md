# SIG-Plus

![Version](https://img.shields.io/badge/version-1.8.1-0594d0)
![Joomla](https://img.shields.io/badge/Joomla-5%20%7C%206-1a3867)
![PHP](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![Licence](https://img.shields.io/badge/licence-GPL--3.0--or--later-green)

**Image galleries, pop-up window, slider and showplus slideshow for Joomla 5 and 6 — with one simple tag.**

```
{gallery}my-folder{/gallery}
```

![SIG-Plus](https://www.perlimpinpin.fr/media/SIG-Plus/screenshots/sigplus-presentation.png)

SIG-Plus is a modernised version of [sigplus Image Gallery Plus](https://hunyadi.info.hu/projects/sigplus) by Levente Hunyadi, maintained for Joomla 5 and 6 by [perlimpinpin.fr](https://www.perlimpinpin.fr).

🇫🇷 [Version française](README.fr.md)

## Features

- **Galleries** from a folder on your server or from Flickr, several per article
- **Layouts**: fixed grid with slider, free flow, packed, or hidden (pop-up only); responsive
- **Pop-up window**: boxplus, Bootstrap Modal, Fancybox or Slimbox2
- **Slider and carousel**, horizontal or vertical
- **showplus slideshow** built into the plug-in: transition effects (fade, push, scan, Ken Burns…), captions, thumbnail bar — no separate module
- **Automatic thumbnails**, progressive loading, galleries of 100+ images
- **Captions** from a `labels.txt` file or from IPTC/EXIF metadata, multilingual
- **Watermark**, download and metadata buttons with access levels
- **Defaults in the back-end**, each one can be changed per gallery in the tag
- **Editor button** and **module** included
- **Joomla! Update System** support
- **Languages**: English, Deutsch, Español, Français

## Requirements

- Joomla 5.x or 6.x
- PHP 8.1 or later, with the GD, Imagick or Gmagick extension

## Installation

1. Download `pkg_sigplus_v1.8.1_J6.zip` from the [Releases](../../releases) page or from [perlimpinpin.fr](https://www.perlimpinpin.fr/media/SIG-Plus/telechargements).
2. In the Joomla administrator, go to **System › Install › Extensions** and upload the file.
3. The content plug-in is enabled on install. Set the defaults in **System › Plugins › Content - Image gallery - SIG-Plus**.

Later versions are offered in **System › Update › Extensions**.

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

See [CHANGELOG.md](CHANGELOG.md) or the [release notes](https://www.perlimpinpin.fr/media/SIG-Plus/changelog.html).

## For developers

### Building the package

```
./build.sh
```

The installable package is written to `dist/pkg_sigplus_v<version>_J6.zip`, followed by its SHA-256 checksum.

### Releasing a new version

```
./set-version.sh 1.8.2      # sets the version everywhere (manifests, PHP constants, @version headers)
./check-version.sh          # checks that all versions match (build.sh runs it too)
```

Then complete `CHANGELOG.md` and `update-server/changelog.xml`, run `./build.sh`, copy the zip name and SHA-256 checksum into `update-server/updates.xml`, and publish the files of `update-server/` and the zip to `media/SIG-Plus/` on the server.

### Repository layout

| Path | Content |
| --- | --- |
| `plg_content_sigplus/` | Content plug-in (galleries, engines, showplus) |
| `plg_button_sigplus/` | Editor button |
| `mod_sigplus/` | Gallery module |
| `pkg_sigplus.xml` | Package manifest |
| `language/` | Package language files (name and description) |
| `update-server/` | `updates.xml`, `changelog.xml` and `changelog.html` for the update server |
| `build.sh`, `set-version.sh`, `check-version.sh` | Build and version scripts |

## Support

Report a problem or suggest an improvement in the [Issues](../../issues) tab.

## Licence

GNU General Public License version 3 or later, see [LICENSE.txt](LICENSE.txt).

Original work © 2009-2026 Levente Hunyadi. showplus © 2011-2022 Levente Hunyadi. Modernisation for Joomla 5/6 © 2026 perlimpinpin.fr. See [NOTICE.txt](NOTICE.txt).
