## SIG-Plus 1.11.1

- Fixed: Installation: the `fonts` folder (fonts of the text watermark) was missing from the plug-in manifest, so Joomla did not install it and no text watermark could be drawn. It is now declared, which is what made the text watermark fail on the site.
- Fixed: Watermark: a missing font file is reported clearly (watermark log and Status tab) instead of silently giving up; the Status tab shows how many of the 7 fonts are installed.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.11.0).
