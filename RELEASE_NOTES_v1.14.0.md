## SIG-Plus 1.14.0

- Changed: Debugging is now reserved to administrators by default. A new switch **Reserve debugging to administrators** (Advanced configuration, Debug mode, default Yes) means that error messages, the detailed log and the uncompressed scripts are only provided to super users logged in to the site. Visitors see nothing: on an error the gallery tag is simply hidden (before, they saw the error message and the tag). Set it to No to restore the previous behaviour. Configuration errors (such as a missing base folder) follow the same rule. Four languages.

Install in **System › Install › Extensions** (installs over 1.7.x to 1.13.12).
