<?php
/**
* Checks the SQL files of the content plug-in: every table, constraint and index name carries the extension name
* (names of foreign keys must be unique in a whole database: a name shared with another extension, or with the former
* "sigplus" tables, makes CREATE TABLE fail with errno 121), and no name is longer than MySQL allows (64 characters,
* counted with a table prefix of up to 12 characters).
* Usage: php tools/check-sql.php plg_content_perlimpinpingallery/sql
*/
$dir = $argv[1] ?? '';
$element = 'perlimpinpingallery';
$errors = 0;
foreach (glob($dir.'/*.sql') ?: [] as $file) {
	$lines = file($file, FILE_IGNORE_NEW_LINES);
	$count = 0;
	foreach ($lines as $n => $line) {
		if (preg_match('/^\s*--/', $line)) {
			continue;
		}
		if (preg_match_all('/`(#__[^`]+)`/', $line, $m)) {
			foreach ($m[1] as $name) {
				$count++;
				$kind = preg_match('/CONSTRAINT\s+`'.preg_quote($name, '/').'`/', $line) ? 'constraint' : (preg_match('/INDEX\s+`'.preg_quote($name, '/').'`/', $line) ? 'index' : 'table');
				if (stripos($name, 'sigplus') !== false) {
					echo "$file:".($n + 1).": $kind name \"$name\" still contains sigplus\n"; $errors++;
				}
				if (!preg_match('/^#__(FK_|IX_)?'.$element.'(_|$)/', $name)) {
					echo "$file:".($n + 1).": $kind name \"$name\" does not start with the extension name\n"; $errors++;
				}
				if (strlen(substr($name, 3)) + 12 > 64) {
					echo "$file:".($n + 1).": $kind name \"$name\" may exceed 64 characters with a long table prefix\n"; $errors++;
				}
			}
		}
	}
	echo "sql    $file : $count names checked\n";
}
exit($errors > 0 ? 1 : 0);
