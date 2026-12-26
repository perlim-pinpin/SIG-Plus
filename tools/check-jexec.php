<?php
/**
 * Checks the Joomla security guard of PHP files: `defined('_JEXEC') or die` must be the first statement of a file, after the header comment and
 * the `declare`, `namespace` and `use` statements (this is what the Joomla Extensions Directory checks), and `declare(strict_types=1)` appears once.
 * Usage: php tools/check-jexec.php file.php [file.php ...]   (exit code 1 when a file does not comply)
 */
$errors = 0;
foreach (array_slice($argv, 1) as $file) {
	$tokens = token_get_all((string) file_get_contents($file));
	$statement = '';   // text of the statement being read
	$declares = 0;
	$guard = false;
	$problem = '';
	foreach ($tokens as $token) {
		if (is_array($token)) {
			if (in_array($token[0], array(T_OPEN_TAG, T_COMMENT, T_DOC_COMMENT), true)) {
				continue;
			}
			$statement .= $token[0] === T_WHITESPACE ? ' ' : $token[1];
		} else {
			$statement .= $token;
		}
		if ($token === ';' || $token === '{') {
			$s = trim($statement);
			$statement = '';
			if (preg_match('/^declare\s*\(/i', $s)) {
				$declares++;
				continue;
			}
			if (preg_match('/^(namespace|use)\b/i', $s)) {
				continue;
			}
			if (preg_match('/^\\\\?defined\s*\(\s*[\'"]_JEXEC[\'"]\s*\)\s*or\s*(die|exit)\b/i', $s)) {
				$guard = true;
			} else {
				$problem = 'the first statement is not the _JEXEC guard: '.substr(preg_replace('/\s+/', ' ', $s), 0, 60);
			}
			break;
		}
	}
	if ($problem === '' && !$guard) {
		$problem = 'no _JEXEC guard';
	}
	if ($problem === '' && $declares > 1) {
		$problem = 'declare() written '.$declares.' times';
	}
	if ($problem !== '') {
		echo 'JEXEC  '.$file.' : '.$problem."\n";
		$errors++;
	}
}
exit($errors > 0 ? 1 : 0);
