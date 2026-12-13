# Changelog

## 1.14.5 — 2026-12-12

### Fixed
- Correction d'une erreur fatale sur le site (« Function () core.php:3184 ») qui bloquait l'affichage des galeries depuis la 1.14.3 : la vérification des outils de diagnostic lisait un réglage au mauvais endroit. Les 1.14.3 et 1.14.4 ne doivent pas être utilisées.

## 1.14.4 — 2026-12-12

### Changed
- Débogage et diagnostic réunis : le bouton « Outils de diagnostic (administrateurs) » de l'onglet Statut est le réglage unique pour afficher les erreurs au-dessus des galeries (encadré jaune avec la cause, encadré bleu d'information), et il remplace les messages d'erreur du Mode débogage. Le réglage « Réserver le débogage aux administrateurs » est supprimé : les messages, le journal détaillé et les scripts non compressés sont toujours réservés aux super utilisateurs connectés. Explications mises à jour en quatre langues.

## 1.14.3 — 2026-12-12

### Added
- Onglet Statut : même présentation que GPX-TrackMap, avec une introduction et quatre tableaux (Général, Bibliothèques d'images et filigrane, Formats et options, Base de données et dossiers) ; nouveau bouton Oui/Non « Outils de diagnostic (administrateurs) » et explication de la signification des couleurs ; avec le bouton sur Oui, les administrateurs connectés voient au-dessus de chaque galerie un encadré bleu (information) ou jaune (problème et sa cause). Textes en quatre langues.

## 1.14.2 — 2026-12-12

### Changed
- Onglet Variables : présentation reprise de GPX-TrackMap, avec un index des catégories et leur nombre de variables, un titre par onglet d'origine, un tableau Variable / Réglage et explication / Valeurs acceptées où la valeur par défaut est soulignée, et une introduction en liste (règle d'écriture, priorité de la balise). Textes en quatre langues.

## 1.14.1 — 2026-12-12

### Changed
- Onglet Images et dossiers : un encadré visible explique le dossier de base et l'URL de base (quand la laisser vide, quand la remplir, exemples), en quatre langues.

## 1.14.0 — 2026-12-12

### Changed
- Debugging is now reserved to administrators by default. A new switch **Reserve debugging to administrators** (Advanced configuration, Debug mode, default Yes) means that error messages, the detailed log and the uncompressed scripts are only provided to super users logged in to the site. Visitors see nothing: on an error the gallery tag is simply hidden (before, they saw the error message and the tag). Set it to No to restore the previous behaviour. Configuration errors (such as a missing base folder) follow the same rule. Four languages.

## 1.13.12 — 2026-12-12

### Changed
- Settings: in the Advanced configuration, **Libraries used** (Image processing library) now comes right after **Activation tags**, before Backup and restore of settings and Debug mode.

## 1.13.11 — 2026-12-12

### Changed
- Settings: the **Debug mode** section of the Advanced configuration now has two always-visible frames. The first explains browser debugging and server debugging (what each level shows, and that the messages are visible to all visitors). A warning frame before **Empty the database on save** explains what it does (the memory of galleries kept in the database is deleted and rebuilt), what it does not touch (photos, generated images, settings, articles), when to use it, why not to leave it on Yes, and that it also happens automatically when the folder for generated images changes. Four languages.

## 1.13.10 — 2026-12-12

### Changed
- Settings: the **Access and download** tab (and the module) now show a blue frame, always visible, that explains the **Access level for download**, the **Access level for metadata** and **Image protection**: who sees each icon, what a click does, the limits, and two examples (all galleries, and one gallery with `{gallery download=2 metadata=2}`). Four languages.

## 1.13.9 — 2026-12-12

### Changed
- Settings: the text area of the **Transfer settings** tool is now one line high and grows with its content (up to a maximum height, then it scrolls). It shrinks back when emptied.

## 1.13.8 — 2026-12-12

### Changed
- Settings: the explanation of the **Transfer settings** tool is now a blue frame always visible above the Export and Import buttons (in the plugin and in the module), instead of a field description that Joomla only shows on hover. The short description stays on the field.

## 1.13.7 — 2026-12-12

### Fixed
- Settings: the **Transfer settings** tool (Backup and restore) is fixed and explained. Import no longer depends on jQuery (which Joomla 5 and 6 do not always load, so lists and radio buttons were not restored), and now restores the number and URL fields (such as the Base URL), which were missed. Dependent fields show or hide right after an import, a value that a list does not offer (for example a library missing on this server) is skipped, and messages tell how many settings were exported or imported and that the page must be saved. A four-language explanation covers the three steps, what the tool is for and what it covers.

## 1.13.6 — 2026-12-12

### Changed
- Status: the image libraries (GD, ImageMagick, GraphicsMagick) are now checked like the list **Image processing library** of the Advanced configuration. A library whose extension is loaded but lacks JPEG, PNG or GIF is shown as such (it was reported as available, yet not offered in the list). A new line shows the **library really used by SIG-Plus**, with the setting. In the list, the option "default" shows which library it picks. Names are the same in both places, in four languages.

## 1.13.5 — 2026-12-12

### Changed
- Settings: the **Base folder** and **Base URL** fields now sit together at the top of the **Images and folders** tab (they were in Layout and in Advanced configuration, under "Backup and restore of settings" where Base URL did not belong). Base URL has a clearer explanation: when to leave it empty, when to fill it in, and an example, in four languages. Saved values are kept.

## 1.13.4 — 2026-12-12

### Changed
- Help: the **Additional settings** field is explained like the metadata access level, with what it is for, the difference with the **Variables active on the whole site** field (only one of the two is used, depending on "Use default settings") and examples, in four languages. The explanation is also added to the other field.

## 1.13.3 — 2026-12-12

### Changed
- Settings: the **Additional settings** field moved from the Advanced configuration tab to the **Variables** tab, under the "Use default settings" switch, with an explanation and two examples (`lightbox:contextmenu=0`, `sort_criterion=mtime sort_order=1`). It is shown when "Use default settings" is Yes (it was only read in that case); with No, the field "Variables active on the whole site" is shown instead.

## 1.13.2 — 2026-12-12

### Changed
- Settings: the **Metadata access level** setting (tab Access and download) is now explained: who sees the information icon (Disabled, Public, Registered, other levels), what the icon shows (EXIF and IPTC data read by the browser), its limit (only with the `boxplusx` pop-up window), a privacy warning and the tag variable `metadata=2` with an example. Label: "Metadata access level (information icon)".

## 1.13.1 — 2026-12-12

### Added
- Variables tab: when **Use default settings** is set to No, a field **Variables active on the whole site** appears under it, with an explanation and five examples (grid and pop-up, preview size and border, pop-up with slideshow and captions, text watermark, tag exception). The variables written there (`name=value` separated by spaces or line breaks) apply to every gallery of the site; a variable written in a gallery tag replaces the shared one for that gallery only.

## 1.13.0 — 2026-12-12

### Changed
- Settings: the contents of the **Image order** tab (sort criterion, sort direction, subfolder depth) moved to the end of the **Images and folders** tab, and the Image order tab is removed. The text of the "use default settings" description follows.
- Settings: the **Use default settings** switch and the explanation of the variables (red names usable in a tag) are now at the top of the **Variables** tab instead of the Layout tab.
- Variables tab: the list is rebuilt from the new tabs (the image order variables are listed under Images and folders).

## 1.12.4 — 2026-12-12

### Changed
- Settings (French): the words are now consistent. **Aperçus** are the gallery images in the article page (variables `preview_…`, tab Aperçus), and **miniatures** are the strip of small images of the pop-up window (variables `thumb_…`). The word "vignette" is no longer used; the watermark option now reads "aussi sur les aperçus et miniatures".
- Settings: a note at the top of the **Images and folders** tab and of the **Previews** tab explains the difference between previews, thumbnails and enlarged images (what they are, where they appear, which tab sets them). The descriptions of the preview and thumbnail sizes and of the lightbox navigation bar say which images they concern, in the four languages.
- Settings (German): the thumbnail width and height are now called "Miniaturbild" instead of "Vorschaubild", like the other thumbnail settings.
- Settings: the list of tabs in the "use default settings" description writes Showplus.

## 1.12.3 — 2026-12-12

### Changed
- Settings: the watermark settings now have their own **Watermark** tab (site-wide switch, position, offsets, text, font, colour, size, opacity, logo, preview option and the folder of watermarked images), instead of being in the Images and folders tab. The tab shows the watermark tag variables in its own table.
- Settings: the **showplus** tab is now titled **Showplus**.

## 1.12.2 — 2026-12-12

### Changed
- Settings: the `quality` setting is now explained clearly (JPEG quality of thumbnails, previews and enlarged images with a watermark; 0 to 100, default 85, advice, tag example `quality=90`) and labelled "JPEG quality of generated images (quality)".

### Fixed
- Watermark: with Imagick or Gmagick, the `quality` setting was not applied to the enlarged image with a watermark (only to thumbnails and previews). It is now applied to JPEG and WebP.

## 1.12.1 — 2026-12-12

### Fixed
- Watermark: a text or a logo given in a gallery tag now replaces the one set in the plug-in. A tag with only `watermark-logo` used to keep drawing the plug-in text, because a text wins over a logo; now it shows the logo (and the other way round for `watermark-text`).

## 1.12.0 — 2026-12-12

### Removed
- Watermark: the legacy mode (an image file named `watermark.png` found in the gallery, its `watermarked` subfolder or the base folder) is removed. A watermark is now a text or a logo picked in the media manager; with a position but neither of them, nothing is drawn and the watermark log says so.
- Watermark: a logo picked in the media manager that sits inside a gallery folder is no longer listed as a photo of that gallery.

## 1.11.2 — 2026-12-12

### Changed
- Watermark: the old setting `watermark_source` (name of a watermark image file) is removed from the plug-in and module settings; use the text or the logo picked in the media manager instead. A site that still has a `watermark.png` and no text or logo keeps working as before.

## 1.11.1 — 2026-12-12

### Fixed
- Installation: the `fonts` folder (fonts of the text watermark) was missing from the plug-in manifest, so Joomla did not install it and no text watermark could be drawn. It is now declared, which is what made the text watermark fail on the site.
- Watermark: a missing font file is reported clearly (watermark log and Status tab) instead of silently giving up; the Status tab shows how many of the 7 fonts are installed.

## 1.11.0 — 2026-12-12

### Added
- Watermark: new setting and tag variable `watermark-preview=1` to also burn the watermark into previews and thumbnails (they are reduced from the watermarked image, so the watermark keeps the same proportion). Off by default: only the enlarged image carries it.
- Status tab: a watermark test that draws a text on a small generated photo with the image library SIG-Plus uses (Imagick, Gmagick or GD) and says whether it works on this server, plus a watermark log with the last attempts (OK or error with the reason), readable without debug mode.

### Fixed
- Watermark: if the selected image library (Imagick) fails to draw the watermark, SIG-Plus now retries with GD automatically.

## 1.10.5 — 2026-12-12

### Fixed
- Watermark: the temporary stamp image is now written in the Joomla cache folder (inside the site) instead of the system temporary folder, which some hosts block (open_basedir).
- Watermark: an image whose watermarked copy could not be made at the first attempt is generated again at the next display, instead of staying without a watermark for good.
- Watermark: an error while writing the watermarked copy is logged (debug_server) and no longer interrupts the gallery.

## 1.10.4 — 2026-12-12

### Fixed
- PHP warning "Undefined property SigPlusNovoServiceParameters::$watermark_site" and deprecation "Creation of dynamic property $watermark_position" after saving the settings: the site-wide watermark switch is now only applied to gallery settings.

## 1.10.3 — 2026-12-12

### Added
- Status tab: new line "GD FreeType support (watermark text)", needed to draw the text of a watermark.

## 1.10.2 — 2026-12-12

### Added
- Watermark: a Yes/No switch "Enable the watermark for the whole site" right under the Watermark heading, with an explanation (Yes: all galleries; No: set it article by article in the gallery tag, `watermark-position`; `watermark=0` removes it from one gallery) and examples.

## 1.10.1 — 2026-12-12

### Changed
- Watermark settings: all fields (offsets, text, font, colour, size, opacity, logo, file) are always shown, whatever the position.

## 1.10.0 — 2026-12-12

### Added
- Text or logo marker (watermark) on the images, burned into the generated images (originals untouched): text with a choice of font (7 fonts shipped with the plug-in), colour, size (% of the image width) and opacity; logo picked or uploaded in the Joomla media manager (PNG with transparency, JPEG, GIF, WebP) with the same size and opacity settings.
- Position of the marker: the nine positions of the watermark with a horizontal and vertical offset in pixels (settings watermark_position, watermark_x, watermark_y, unchanged).
- Site-wide setting in the plug-in, overridable in the tag of a gallery: `watermark-text`, `watermark-font`, `watermark-color`, `watermark-size`, `watermark-opacity`, `watermark-logo`; `watermark=0` removes the marker from one gallery.
- Fonts (DejaVu, Liberation) in the new `fonts` folder with their licences.

### Changed
- Existing watermark images (PNG file) behave as before and keep their already generated images.

## 1.9.0 — 2026-12-10

### Changed
- The three extensions (content plug-in, editor button, module) are also offered as separate zips to download, in addition to the package. Updates are still offered by the pkg_sigplus package.
- The module and the editor button refuse to install without the content plug-in, with a clear message in four languages (before: fatal error when installing the module).
- The module accepts a content plug-in with the same major.minor version (1.9.x): a patch release of one no longer forces an update of the other.

## 1.8.9 — 2026-12-06

### Added
- Image protection in the browser (setting "protection"): right click, long press and drag-and-drop are blocked on the images of the page and of the pop-up window (new file protection.js).
- Thumbnails: adjustable rounded corners (setting "preview_border_radius" in the Previews tab).

### Fixed
- The default caption text (caption_title, caption_summary) is now applied to images that have no title or summary of their own.
- Captions: the margin is set on the list item, so it also applies to images without a caption; a caption shown over the image follows its rounded corners.
- Texts of the "use default settings" switch updated (the showplus tab is mentioned) in the four languages.
- Version number 1.8.9 identical in the package, plug-in, editor button, module and PHP files.

## 1.8.1 — 2026-12-04

### Fixed
- Same version number in every extension of the package, PHP constant and file header.
- No more base64 encoding in the PHP code (JED checker): EXIF read from memory, minified CSS without inlined images.
- No escaped byte strings or URL-decoding calls flagged by the JED malware scan (JAMSS).
- Language files: no empty strings, missing French and German texts added, French language files for the editor button.
- French translation revised throughout (settings, error messages, installer messages, module); English leftovers translated in German; download links in module messages now point to perlimpinpin.fr.
- Editor button texts also defined in the content plug-in language files (loaded by the button), for the JED language check.
- Package and module names are now language keys (PKG_SIGPLUS, MOD_SIGPLUS) with their own .sys.ini files in four languages, as expected by the JED checker.
- Version scripts `set-version.sh` and `check-version.sh`; `build.sh` refuses to build when versions differ.

## 1.8.0 — 2026-12-04

### Added
- showplus slideshow built into the content plug-in: `{gallery engine=showplus}folder{/gallery}`, no separate module needed.
- New **showplus** tab in the plug-in settings: size, thumbnail bar, buttons, captions, background color, timings, effects, easing, order and click action.
- Every showplus setting can be changed in the tag (e.g. `showplus_height=500px`).
- Clicking a slide can open the sigplus pop-up window (lightbox).

### Changed
- showplus settings translated into French, English, German and Spanish.
- Update server moved to `https://www.perlimpinpin.fr/media/SIG-Plus/updates.xml`.

### Notes
- The mod_showplus module is no longer needed and can be uninstalled.
