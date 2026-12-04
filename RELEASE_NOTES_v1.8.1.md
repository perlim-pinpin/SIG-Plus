## SIG-Plus 1.8.1

Maintenance release for the Joomla Extensions Directory checks. No change in behaviour.

- No base64 encoding left in the PHP code (EXIF read from memory, minified CSS without inlined images)
- No escaped byte strings or URL-decoding calls flagged by the JED malware scan (JAMSS)
- Same version number in every extension of the package (content plug-in, editor button, module)
- Language files completed and French translation revised throughout; English leftovers translated in German
- Version scripts `set-version.sh` and `check-version.sh`; `build.sh` refuses to build when versions differ

**Requirements:** Joomla 5 or 6, PHP 8.1+.
**Install:** download `pkg_sigplus_v1.8.1_J6.zip` below and install it in **System › Install › Extensions** (installs over 1.7.x and 1.8.0).
New in 1.8.0: the showplus slideshow built into the plug-in, see `RELEASE_NOTES_v1.8.0.md`.
