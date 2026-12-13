## SIG-Plus 1.13.7

- Fixed: Settings: the **Transfer settings** tool (Backup and restore) is fixed and explained. Import no longer depends on jQuery (which Joomla 5 and 6 do not always load, so lists and radio buttons were not restored), and now restores the number and URL fields (such as the Base URL), which were missed. Dependent fields show or hide right after an import, a value that a list does not offer (for example a library missing on this server) is skipped, and messages tell how many settings were exported or imported and that the page must be saved. A four-language explanation covers the three steps, what the tool is for and what it covers.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.6).
