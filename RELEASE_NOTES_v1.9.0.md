## SIG-Plus 1.9.0

- The three extensions (content plug-in, editor button, module) are also offered as separate zips to download, in addition to the package. Updates are still offered by the pkg_sigplus package.
- The module and the editor button refuse to install without the content plug-in, with a clear message in four languages (before: fatal error when installing the module).
- The module accepts a content plug-in with the same major.minor version (1.9.x): a patch release of one no longer forces an update of the other.

**Requirements:** Joomla 5 or 6, PHP 8.1+.

**Downloads:**

| File | Content |
| --- | --- |
| `pkg_sigplus_v1.9.0_J6.zip` | Everything in one package (plug-in + editor button + module); receives the updates |
| `plg_content_sigplus_v1.9.0_J6.zip` | Content plug-in alone (galleries, showplus) |
| `plg_button_sigplus_v1.9.0_J6.zip` | Editor button alone (needs the content plug-in) |
| `mod_sigplus_v1.9.0_J6.zip` | Module alone (needs the content plug-in) |

Install in **System › Install › Extensions** (installs over 1.7.x and 1.8.x).
