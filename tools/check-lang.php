<?php
/**
 * Checks the language files: each `xx-XX.name.ini` has exactly the keys of its `fr-FR.name.ini` counterpart (same number, no missing or extra key,
 * no key written twice), and every line is a comment or `KEY="text"` with no double quote inside the text (Joomla would stop reading the file).
 * Usage: php tools/check-lang.php directory [directory ...]   (the directories that hold one folder per language; exit code 1 on a problem)
 */
$errors = 0;
function report(string $message): void {
	global $errors;
	echo 'LANG   '.$message."\n";
	$errors++;
}
function readKeys(string $file): array {
	$keys = array();
	foreach (file($file, FILE_IGNORE_NEW_LINES) as $number => $line) {
		$line = rtrim($line, "\r");
		if ($number === 0) {
			$line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
		}
		if (trim($line) === '' || $line[0] === ';') {
			continue;
		}
		if (!preg_match('/^([A-Z0-9_.-]+)="([^"]*)"$/', $line, $m)) {
			report($file.' line '.($number + 1).' : not KEY="text" without a double quote inside');
			continue;
		}
		if (isset($keys[$m[1]])) {
			report($file.' line '.($number + 1).' : key '.$m[1].' written twice');
		}
		$keys[$m[1]] = true;
	}
	return $keys;
}
foreach (array_slice($argv, 1) as $dir) {
	$reference = glob(rtrim($dir, '/').'/fr-FR/fr-FR.*.ini') ?: glob(rtrim($dir, '/').'/fr-FR/*.ini');
	if (!$reference) {
		report($dir.' : no reference file (fr-FR)');
		continue;
	}
	foreach ($reference as $ref) {
		$suffix = substr(basename($ref), strlen('fr-FR'));  // ".plg_content_perlimpinpingallery.ini" or ".ini"
		$ref_keys = readKeys($ref);
		$count = count($ref_keys);
		$languages = 0;
		foreach (glob(rtrim($dir, '/').'/*/') as $folder) {
			$code = basename($folder);
			$file = $folder.$code.$suffix;
			if ($code === 'fr-FR' || !is_file($file)) {
				if ($code !== 'fr-FR' && preg_match('/^[a-z]{2}-[A-Z]{2}$/', $code)) {
					report($file.' : file missing');
				}
				continue;
			}
			$languages++;
			$keys = readKeys($file);
			$missing = array_diff_key($ref_keys, $keys);
			$extra = array_diff_key($keys, $ref_keys);
			if ($missing) {
				report($file.' : '.count($missing).' key(s) missing, for example '.implode(', ', array_slice(array_keys($missing), 0, 3)));
			}
			if ($extra) {
				report($file.' : '.count($extra).' key(s) not in fr-FR, for example '.implode(', ', array_slice(array_keys($extra), 0, 3)));
			}
		}
		echo 'lang   '.$dir.' '.basename($ref).' : '.$count.' keys, '.($languages + 1).' languages checked'."\n";
	}
}
exit($errors > 0 ? 1 : 0);
