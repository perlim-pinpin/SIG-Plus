## SIG-Plus 1.10.5

- Fixed: Watermark: the temporary stamp image is now written in the Joomla cache folder (inside the site) instead of the system temporary folder, which some hosts block (open_basedir).
- Fixed: Watermark: an image whose watermarked copy could not be made at the first attempt is generated again at the next display, instead of staying without a watermark for good.
- Fixed: Watermark: an error while writing the watermarked copy is logged (debug_server) and no longer interrupts the gallery.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.4).
