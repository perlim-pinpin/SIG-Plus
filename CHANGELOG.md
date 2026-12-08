# Changelog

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
