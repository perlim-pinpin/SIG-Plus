## SIG-Plus 1.11.0

- Added: Watermark: new setting and tag variable `watermark-preview=1` to also burn the watermark into previews and thumbnails (they are reduced from the watermarked image, so the watermark keeps the same proportion). Off by default: only the enlarged image carries it.
- Added: Status tab: a watermark test that draws a text on a small generated photo with the image library SIG-Plus uses (Imagick, Gmagick or GD) and says whether it works on this server, plus a watermark log with the last attempts (OK or error with the reason), readable without debug mode.
- Fixed: Watermark: if the selected image library (Imagick) fails to draw the watermark, SIG-Plus now retries with GD automatically.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.10.5).
