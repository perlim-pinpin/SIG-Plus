## SIG-Plus 1.10.0

- Text or logo marker (watermark) on the images, burned into the generated images (originals untouched). Text: 7 fonts shipped with the plug-in, colour, size (% of the image width), opacity. Logo: picked or uploaded in the Joomla media manager (PNG with transparency, JPEG, GIF, WebP), same size and opacity settings.
- Position: nine positions with a horizontal and vertical offset in pixels.
- Set once for the whole site in the plug-in; override in the tag of a gallery with `watermark-text`, `watermark-font`, `watermark-color`, `watermark-size`, `watermark-opacity`, `watermark-logo`; `watermark=0` removes the marker from one gallery.
- Existing PNG watermarks behave as before.

**Requirements:** Joomla 5 or 6, PHP 8.1+, GD with FreeType for text markers.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.9.x).

Example: `{gallery watermark-position=se watermark-text="© perlimpinpin.fr" watermark-size=25 watermark-opacity=70}images/trip{/gallery}`
