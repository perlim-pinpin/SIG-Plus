## SIG-Plus 1.12.2

- Changed: Settings: the `quality` setting is now explained clearly (JPEG quality of thumbnails, previews and enlarged images with a watermark; 0 to 100, default 85, advice, tag example `quality=90`) and labelled "JPEG quality of generated images (quality)".
- Fixed: Watermark: with Imagick or Gmagick, the `quality` setting was not applied to the enlarged image with a watermark (only to thumbnails and previews). It is now applied to JPEG and WebP.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.12.1).
