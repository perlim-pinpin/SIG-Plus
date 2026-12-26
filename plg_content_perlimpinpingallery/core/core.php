<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    Levente Hunyadi (original work)
* @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @copyright (C) 2009-2026 Levente Hunyadi (original work)
* @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see       https://hunyadi.info.hu/projects/sigplus (original project)
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
*/

/*
* Perlimpinpin Gallery (derived from sigplus Image Gallery Plus by Levente Hunyadi) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* Perlimpinpin Gallery is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Perlimpinpin Gallery is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

declare(strict_types=1);

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'version.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'exception.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'filesystem.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'params.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'imagegenerator.php';  // spellchecker: disable-line
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'engines.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'gallery.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'photomap.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'zip.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'captionfilter.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'videolink.php';

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

define('PERLIMPINPINGALLERY_TEST', 0);
define('PERLIMPINPINGALLERY_CREATE', 1);
define('PERLIMPINPINGALLERY_CAPTION_CLIENT', true);  // apply template to caption text on client side

define('PERLIMPINPINGALLERY_DEFAULT_CAPTION_SOURCE', 'labels.txt');

/**
* Interface for logging services.
*/
interface PerlimpinpinGalleryLoggingService {
	public function appendStatus(string $message): void;
	public function appendError(string $message): void;
	public function appendCodeBlock(string $message, string $block): void;
	/** @return string|false|null */
	public function fetch();
}

/**
* A service that compiles a dynamic HTML-based log.
*/
class PerlimpinpinGalleryHTMLLogging implements PerlimpinpinGalleryLoggingService {
	/** Error log. */
	/** @var array<string> */
	private $log = array();

	/**
	* Appends an informational message to the log.
	*/
	public function appendStatus(string $message): void {
		$this->log[] = $message;
	}

	/**
	* Appends a critical error message to the log.
	*/
	public function appendError(string $message): void {
		$this->log[] = $message;
	}

	/**
	* Appends an informational message to the log with a code block.
	*/
	public function appendCodeBlock(string $message, string $block): void {
		$this->log[] = $message."\n".'<pre class="sigplus-log">'.htmlspecialchars($block).'</pre>';
	}

	/** @return string|false */
	public function fetch() {
		$document = Factory::getApplication()->getDocument();

		//$document->addScript(Uri::base(true).'/media/perlimpinpingallery/js/log.js');  // language-neutral
		$script = file_get_contents(JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'log.js');
		if ($script !== false) {
			$script = str_replace(array("'Show'","'Hide'"), array("'".Text::_('JSHOW')."'","'".Text::_('JHIDE')."'"), $script);
			$document->addScriptDeclaration($script);
		}

		ob_start();
			print '<ul class="sigplus-log" dir="ltr" lang="en">';
			foreach ($this->log as $log_entry) {
				print '<li>'.$log_entry.'</li>';
			}
			print '</ul>';
			$this->log = array();
		return ob_get_clean();
	}
}

/**
* A service that does not perform any actual logging.
*/
class PerlimpinpinGalleryNoLogging implements PerlimpinpinGalleryLoggingService {
	public function appendStatus(string $message): void {
	}

	public function appendError(string $message): void {
	}

	public function appendCodeBlock(string $message, string $block): void {
	}

	/** @return null */
	public function fetch() {
		return null;
	}
}

/**
* Logging services.
*/
class PerlimpinpinGalleryLogging {
	/**
	* Singleton instance.
	* @var ?PerlimpinpinGalleryLoggingService
	*/
	private static $instance;

	public static function setService(PerlimpinpinGalleryLoggingService $service): void {
		self::$instance = $service;
	}

	public static function appendStatus(string $message): void {
		/** @var PerlimpinpinGalleryLoggingService $instance */
		$instance = self::$instance;
		$instance->appendStatus($message);
	}

	public static function appendError(string $message): void {
		/** @var PerlimpinpinGalleryLoggingService $instance */
		$instance = self::$instance;
		$instance->appendError($message);
	}

	public static function appendCodeBlock(string $message, string $block): void {
		/** @var PerlimpinpinGalleryLoggingService $instance */
		$instance = self::$instance;
		$instance->appendCodeBlock($message, $block);
	}

	/** @return string|false|null */
	public static function fetch() {
		/** @var PerlimpinpinGalleryLoggingService $instance */
		$instance = self::$instance;
		return $instance->fetch();
	}
}
PerlimpinpinGalleryLogging::setService(new PerlimpinpinGalleryNoLogging());  // disable logging

class PerlimpinpinGalleryUser {
	/**
	* The normalized user group title for the currently logged-in user.
	* @return string|false Name of the group, or `false` if not logged in or no group found.
	*/
	public static function getCurrentUserGroup() {
		$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
		if ($user->guest) {
			return false;
		}

		// get all groups the user is member of, but not inherited groups
		$groups = Joomla\CMS\Access\Access::getGroupsByUser($user->id, false);
		if (count($groups) < 1) {
			return false;  // not a member of any group
		}

		// get first group out of all groups the user may be a member of
		/** @var int */
		$group = $groups[0];

		// get the group title from the database
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$query = $db->getQuery(true);
		$query
			->select('grp.title')
			->from('#__usergroups AS grp')  # spellchecker:disable-line
			->where('grp.id = '.$group)
		;
		$db->setQuery($query);
		/** @var ?string */
		$group_name = $db->loadResult();

		if ($group_name) {
			return $group_name;
		} else {
			return false;
		}
	}
}

/**
* Database layer.
*/
class PerlimpinpinGalleryDatabase {
	/**
	* Verifies if a string is encoded in UTF-8.
	* This function makes sure checks for UTF-8 are possible even if the PHP extension mbstring is not available.
	* @see https://www.w3.org/International/questions/qa-forms-utf-8.en
	* @param string $str The string whose internal encoding to check.
	* @return bool True if the string is encoded in UTF-8.
	*/
	private static function checkUTF8Encoding(string $str): bool {
		if (extension_loaded('mbstring') && function_exists('mb_check_encoding')) {
			return mb_check_encoding($str, 'utf-8');
		} else {
			return preg_match('//u', $str) === 1;  // the u modifier makes PCRE reject invalid UTF-8
		}
	}

	/**
	* Returns a string suitable as an SQL LIKE pattern that checks whether strings start with a prefix.
	* @param string $prefix The string the database table value is expected to start with.
	* @return string A SQL LIKE pattern string.
	*/
	public static function sql_starts_with(string $prefix): string {
		return str_replace(array('\\','%','_'), array('\\\\','\\%','\\_'), $prefix).'%';
	}

	/**
	* Convert a wildcard pattern to an SQL LIKE pattern.
	* @param string $pattern The wildcard pattern to convert.
	* @return string The SQL LIKE pattern.
	*/
	public static function sql_pattern(string $pattern): string {
		// replace "*" and "?" with LIKE expression equivalents "%" and "_"
		$pattern = str_replace(array('\\','%','_'), array('\\\\','\\%','\\_'), $pattern);
		$pattern = str_replace(array('*','?'), array('%','_'), $pattern);
		return $pattern;
	}

	/**
	* Convert a timestamp to "yyyy-mm-dd hh:nn:ss" format.
	* @param int|string|null $timestamp The timestamp as a Unix timestamp integer, an ISO date string, or `null` for the current time.
	* @return string|false The timestamp formatted as "yyyy-mm-dd hh:nn:ss", or `false` on failure.
	*/
	public static function sql_date($timestamp) {
		if (isset($timestamp)) {
			if (is_int($timestamp)) {
				return gmdate('Y-m-d H:i:s', $timestamp);
			} else {
				return $timestamp;
			}
		} else {
			return gmdate('Y-m-d H:i:s');
		}
	}

	/** @return \Joomla\Database\DatabaseInterface */
	public static function getDriver(): object {
		if (version_compare(JVERSION, '4.0') >= 0) {
			/** @var \Joomla\Database\DatabaseInterface */
			$db = Factory::getContainer()->get(Joomla\Database\DatabaseInterface::class);
			return $db;
		} else {
			/** @var \Joomla\Database\DatabaseInterface */
			$db = Factory::getDBO();
			return $db;
		}
	}

	/**
	* Quote column identifier names.
	* @param array<string> $cols The column names to quote.
	* @return array<string> The quoted column names.
	*/
	private static function quoteColumns(array $cols): array {
		$db = self::getDriver();

		// quote identifier names
		foreach ($cols as &$col) {
			/** @var string $col */
			$col = $db->quoteName($col);
		}
		return $cols;
	}

	/**
	* Type-safe value quoting.
	* @param mixed $value The value to convert to a SQL literal.
	* @return string
	*/
	public static function quoteValue($value) {
		if (is_string($value)) {
			if (self::checkUTF8Encoding($value)) {
				$db = self::getDriver();
				return $db->quote($value);
			} else {
				return '0x'.bin2hex($value);
			}
		} elseif (is_bool($value)) {
			return $value ? '1' : '0';
		} elseif (!is_numeric($value)) {
			return 'NULL';
		} else {
			return (string) $value;
		}
	}

	/**
	* Type-safe value quoting.
	* @param array<mixed> $row The row of values to convert to SQL literals.
	* @return array<string>
	*/
	public static function quoteValues(array $row): array {
		$db = self::getDriver();
		/** @var array<string> */
		$rows_sql = array();
		foreach ($row as $entry) {
			if (is_string($entry)) {
				if (self::checkUTF8Encoding($entry)) {
					$rows_sql[] = $db->quote($entry);
				} else {
					$rows_sql[] = '0x'.bin2hex($entry);
				}
			} elseif (is_bool($entry)) {
				$rows_sql[] = $entry ? '1' : '0';
			} elseif (is_numeric($entry)) {
				$rows_sql[] = (string) $entry;
			} else {
				$rows_sql[] = 'NULL';
			}
		}
		return $rows_sql;
	}

	/**
	* The database identifier that belongs to an ISO language code.
	* @return ?int
	*/
	public static function getLanguageId(string $language) {
		$db = self::getDriver();
		$db->setQuery(
			'SELECT'.PHP_EOL.
				$db->quoteName('langid').PHP_EOL.  // spellchecker:disable-line
			'FROM '.$db->quoteName('#__perlimpinpingallery_language').PHP_EOL.
			'WHERE'.PHP_EOL.
				$db->quoteName('lang').' = '.$db->quote($language)
		);
		/** @var ?int */
		$result = $db->loadResult();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
		}
		return $result;
	}

	/**
	* The database identifier that belongs to an ISO country code.
	* @return ?int
	*/
	public static function getCountryId(string $country) {
		$db = self::getDriver();
		$db->setQuery(
			'SELECT'.PHP_EOL.
				$db->quoteName('countryid').PHP_EOL.  // spellchecker:disable-line
			'FROM '.$db->quoteName('#__perlimpinpingallery_country').PHP_EOL.
			'WHERE'.PHP_EOL.
				$db->quoteName('country').' = '.$db->quote($country)
		);
		/** @var ?int */
		$result = $db->loadResult();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
		}
		return $result;
	}

	/**
	* Inserts several rows into a table, updating duplicates if insertion fails (e.g. when a unique key matches).
	* @param string $table The name of the table to update or insert the row into.
	* @param array<string> $match_keys A list of primary or unique key columns used to find matching table rows.
	* @param array<string> $cols The name of the columns the values correspond to.
	* @param array<array<mixed>> $rows A collection of values for each row to insert or overwrite existing values with.
	* @param ?array<string> $keys A list of columns that form the key for detecting duplicates.
	* @param ?array<string,mixed> $constants A list of constant values to append to each row.
	* @return string|false
	*/
	public static function getInsertBatchStatement(string $table, array $match_keys, array $cols, array $rows, ?array $keys = null, ?array $constants = null) {
		$db = self::getDriver();

		$table = $db->quoteName($table);

		// quote identifier names
		if (isset($keys)) {
			$keys = self::quoteColumns($keys);
		}

		// build column name array and quote column names
		if (isset($constants)) {
			$cols = array_merge(array_values($cols), array_keys($constants));  // append constant value columns
		}
		$cols = self::quoteColumns($cols);
		$columns = implode(',', $cols);

		// build clause for list of values to be inserted or updated
		/** @var array<string> $rows_sql */
		$rows_sql = array();
		foreach ($rows as $row) {
			$row_sql = self::quoteValues($row);

			if (isset($constants)) {
				foreach ($constants as $constant) {  // append constants
					$row_sql[] = self::quoteValue($constant);
				}
			}

			$rows_sql[] = '('.implode(',',$row_sql).')';
		}
		unset($row);
		$values = implode(',', $rows_sql);

		if (!empty($rows)) {
			switch ($server_type = $db->getServerType()) {
				case 'mysql':
					// build update clause
					$update = array();
					foreach ($cols as $col) {
						if (!isset($keys) || !in_array($col, $keys)) {  // there are no keys or column is not a key
							$update[] = $col.' = VALUES('.$col.')';
						}
					}
					$update_clause = implode(', ', $update);

					$query =
						"INSERT INTO {$table} ({$columns})".PHP_EOL.
						"VALUES {$values}".PHP_EOL.
						"ON DUPLICATE KEY UPDATE {$update_clause}";
					return $query;
				case 'mssql':
					// build join clause for merge
					$match_criteria = array();
					foreach ($match_keys as $key) {
						$key = $db->quoteName($key);
						$match_criteria[] = "target.{$key} = source.{$key}";
					}
					$match_condition = implode(' AND ', $match_criteria);

					// build update clause
					$update = array();
					foreach ($cols as $col) {
						if (!isset($keys) || !in_array($col, $keys)) {  // there are no keys or column is not a key
							$update[] = "target.{$col} = source.{$col}";
						}
					}
					$update_clause = implode(', ', $update);

					// build insert clause
					$insert = array();
					foreach ($cols as $col) {
						$insert[] = "source.{$col}";
					}
					$insert_clause = implode(', ', $insert);

					$query =
						"MERGE INTO {$table} WITH (HOLDLOCK) AS target".PHP_EOL.
						"USING (VALUES {$values}) AS source ({$columns})".PHP_EOL.
						"ON {$match_condition}".PHP_EOL.
						"WHEN MATCHED THEN UPDATE SET {$update_clause}".PHP_EOL.
						"WHEN NOT MATCHED THEN INSERT ({$columns}) VALUES ({$insert_clause})".PHP_EOL.
						";";
					return $query;
				default:
					throw new RuntimeException('Unsupported database server type: '.$server_type);
			}
		}
		return false;
	}

	/**
	* Insert multiple rows into the database in a batch with updates.
	* @param string $table The name of the table to update or insert the row into.
	* @param array<string> $match_keys A list of primary or unique key columns used to find matching table rows.
	* @param array<string> $cols The name of the columns the values correspond to.
	* @param array<array<mixed>> $rows A collection of values for each row to insert or overwrite existing values with.
	* @param ?array<string> $keys A list of columns that form the key for detecting duplicates.
	* @param ?array<string,mixed> $constants A list of constant values to append to each row.
	*/
	public static function insertBatch(string $table, array $match_keys, array $cols, array $rows, ?array $keys = null, ?array $constants = null): void {
		if (($statement = self::getInsertBatchStatement($table, $match_keys, $cols, $rows, $keys, $constants)) !== false) {
			$db = self::getDriver();
			$db->setQuery($statement);
			$db->execute();
		}
	}

	/**
	* Inserts a single row into a table, or updates a duplicate if insertion fails (e.g. when a unique key matches).
	*
	* @template T of string|null
	* @param string $table The name of the table to update or insert the row into.
	* @param array<string> $match_keys A list of primary or unique key columns used to find matching table rows.
	* @param array<string> $cols The name of the columns the values correspond to.
	* @param array<mixed> $values The values to insert or overwrite existing values with.
	* @param T $auto_key The name of the auto-increment column, or null to return null.
	* @return (T is null ? null : int) The auto-increment value for the updated or inserted row when `auto_key` is provided, otherwise `null`.
	*/
	public static function insertSingleUnique(string $table, array $match_keys, array $cols, array $values, ?string $auto_key = null): ?int {
		$db = self::getDriver();

		$table = $db->quoteName($table);

		// quote identifier names
		$cols = self::quoteColumns($cols);
		if (isset($auto_key)) {
			$auto_key = $db->quoteName($auto_key);
		}

		// build insert clause
		$values = self::quoteValues($values);
		$values = implode(',', $values);
		$columns = implode(',', $cols);

		/** @var ?int $auto_value */
		$auto_value = null;
		switch ($server_type = $db->getServerType()) {
			case 'mysql':
				// build update clause
				$update = array();

				// If a table contains an AUTO_INCREMENT column and INSERT ... UPDATE inserts a row,
				// the LAST_INSERT_ID() function returns the AUTO_INCREMENT value but if the statement updates
				// a row instead, LAST_INSERT_ID() is not meaningful. However, you can work around this by using
				// LAST_INSERT_ID(expr). Suppose that `id` is the AUTO_INCREMENT column. To make LAST_INSERT_ID()
				// meaningful for updates, add an artificial update assignment: id=LAST_INSERT_ID(id).
				if (isset($auto_key)) {
					$update[] = $auto_key.' = LAST_INSERT_ID('.$auto_key.')';
				}
				foreach ($cols as $col) {
					$update[] = $col.' = VALUES('.$col.')';
				}
				$update_clause = implode(', ', $update);

				$db->setQuery(
					"INSERT INTO {$table} ({$columns})".PHP_EOL.
					"VALUES ({$values})".PHP_EOL.
					"ON DUPLICATE KEY UPDATE {$update_clause}"
				);
				$db->execute();
				/** @var int $result */
				$result = $db->insertid();
				if (PerlimpinpinGalleryDatabaseTypes::check()) {
					$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
				}
				$auto_value = $result;
				break;
			case 'mssql':
				// build join clause for merge
				$match_criteria = array();
				foreach ($match_keys as $key) {
					$key = $db->quoteName($key);
					$match_criteria[] = "target.{$key} = source.{$key}";
				}
				$match_condition = implode(' AND ', $match_criteria);

				// build update clause
				$update = array();
				foreach ($cols as $col) {
					$update[] = "target.{$col} = source.{$col}";
				}
				$update_clause = implode(', ', $update);

				$query =
					"MERGE INTO {$table} WITH (HOLDLOCK) AS target".PHP_EOL.
					"USING (VALUES ({$values})) AS source ({$columns})".PHP_EOL.
					"ON {$match_condition}".PHP_EOL.
					"WHEN MATCHED THEN UPDATE SET {$update_clause}".PHP_EOL.
					"WHEN NOT MATCHED THEN INSERT ({$columns}) VALUES ({$values})";
				if (isset($auto_key)) {
					$query .= PHP_EOL."OUTPUT INSERTED.{$auto_key}";
				}
				$query .= ";";
				$db->setQuery($query);
				if (isset($auto_key)) {
					/** @var ?int $result */
					$result = $db->loadResult();
					if (PerlimpinpinGalleryDatabaseTypes::check()) {
						$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
					}
					$auto_value = $result;
				} else {
					$db->execute();
				}
				break;
			default:
				throw new RuntimeException('Unsupported database server type: '.$server_type);
		}

		if (isset($auto_key)) {
			return $auto_value;
		} else {
			return null;
		}
	}

	/**
	* Deletes an existing and inserts a new row into a table.
	* @param string $table The name of the table to update or insert the row into.
	* @param array<string> $cols The name of the columns the values correspond to.
	* @param array<mixed> $values The values to insert or overwrite existing values with.
	* @param array<string,mixed> $match_keys_values The key-value pairs used to identify the row to replace.
	* @return int The auto-increment value for the newly inserted row.
	*/
	public static function replaceSingle(string $table, array $match_keys_values, array $cols, array $values): int {
		$db = self::getDriver();

		$table = $db->quoteName($table);

		// quote identifier names
		$cols = self::quoteColumns($cols);
		$columns = implode(',', $cols);

		// build insert clause
		$values = self::quoteValues($values);
		$values = implode(',', $values);

		switch ($server_type = $db->getServerType()) {
			case 'mysql':
				$db->setQuery(
					"REPLACE INTO {$table} ({$columns})".PHP_EOL.
					"VALUES ({$values})"
				);
				$db->execute();
				break;
			case 'mssql':
				$match_criteria = array();
				foreach ($match_keys_values as $key => $value) {
					$key = $db->quoteName($key);
					$value = self::quoteValue($value);
					$match_criteria[] = "{$key} = {$value}";
				}
				$match_condition = implode(' AND ', $match_criteria);

				$db->setQuery(
					"DELETE FROM {$table} WHERE {$match_condition}"
				);
				$db->execute();
				$db->setQuery(
					"INSERT INTO {$table} ({$columns})".PHP_EOL.
					"VALUES ({$values})"
				);
				$db->execute();
				break;
			default:
				throw new RuntimeException('Unsupported database server type: '.$server_type);
		}
		/** @var int */
		$result = $db->insertid();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
		}
		return $result;
	}

	/**
	* Executes multiple SQL queries sequentially.
	* @param array<string> $queries The SQL queries to execute.
	*/
	public static function executeAll(array $queries): void {
		$db = self::getDriver();

		foreach ($queries as $query) {
			$db->setQuery($query);
			$db->execute();
		}
	}
}

/**
* Measures execution time and prevents time-outs.
*/
class PerlimpinpinGalleryTimer {
	/** @var int */
	private static $timeout_count = 0;

	private static function getStartedTime(): int {
		return time();  // save current timestamp
	}

	private static function getMaximumDuration(): int {
		$duration = ini_get('max_execution_time');
		if ($duration) {
			$duration = (int)$duration;
		} else {
			$duration = 0;
		}

		if ($duration >= 10) {
			return $duration - 2;
		} else {
			return 10;  // a feasible guess
		}
	}

	/**
	* Short-circuit plug-in activation if allotted execution time has already been used up.
	*/
	public static function checkTimeout(): bool {
		return PerlimpinpinGalleryTimer::$timeout_count > 0;
	}

	/**
	* Check whether execution time is within the allotted maximum limit.
	* @param int $margin Seconds to keep in reserve (before a slow operation such as AVIF encoding).
	*/
	/** @var bool Whether the last gallery was shown with some images still to be prepared. */
	private static $incomplete = false;

	public static function markIncomplete(): void {
		PerlimpinpinGalleryTimer::$incomplete = true;
	}

	/** Returns whether the gallery just built is incomplete, and resets the flag. */
	public static function takeIncomplete(): bool {
		$value = PerlimpinpinGalleryTimer::$incomplete;
		PerlimpinpinGalleryTimer::$incomplete = false;
		return $value;
	}

	/** Number of images encoded during this request, weighted by the cost of the format. */
	private static $encoded_cost = 0;

	/**
	* Limits the work done in a single page request so that a large folder is processed over several page loads.
	* Each created preview or thumbnail has a cost that depends on the format (AVIF is slow, WebP medium, JPEG fast).
	* @param string $ext File extension of the image about to be written.
	*/
	public static function spendEncoding(string $ext): void {
		$ext = strtolower($ext);
		$cost = $ext === 'avif' ? 8 : ($ext === 'webp' ? 3 : 1);
		if (PerlimpinpinGalleryTimer::$encoded_cost > 0 && PerlimpinpinGalleryTimer::$encoded_cost + $cost > 96) {
			// the gallery is shown with the images prepared so far; reloading the page continues with the remaining images
			throw new PerlimpinpinGalleryTimeoutException();
		}
		PerlimpinpinGalleryTimer::$encoded_cost += $cost;
	}

	public static function checkpoint(int $margin = 0): void {
		/** @var ?int */
		static $started_time;
		/** @var ?int */
		static $maximum_duration;

		// initialize static variables
		isset($started_time) || $started_time = PerlimpinpinGalleryTimer::getStartedTime();
		isset($maximum_duration) || $maximum_duration = PerlimpinpinGalleryTimer::getMaximumDuration();

		if (time() >= $started_time + $maximum_duration - $margin) {
			PerlimpinpinGalleryTimer::$timeout_count++;
			throw new PerlimpinpinGalleryTimeoutException();
		}
	}
}

/**
* Waiting notice shown in place of a gallery whose images are still being created: a spinning wheel, a message, and a page that reloads
* itself every couple of seconds until the work is finished (like the preparation of a ZIP archive). After thirty reloads in a row
* the page stops reloading and says so, so that an image that never gets done cannot keep the page busy forever.
*/
abstract class PerlimpinpinGalleryWaiting {
	/** @var bool Whether the style and the script have already been added to the page. */
	private static $added = false;

	/**
	* HTML of the notice. The page is marked as not cacheable, because it changes with the progress of the work.
	* @param bool $partial True when the gallery is shown with the images that are ready: the notice is then small and goes under it.
	*/
	public static function html(bool $partial = false): string {
		$app = Factory::getApplication();
		if (method_exists($app, 'allowCache')) {
			$app->allowCache(false);
		}
		if (method_exists($app, 'setHeader')) {
			$app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
			$app->setHeader('X-LiteSpeed-Cache-Control', 'no-cache', true);
		}
		self::addAssets();
		$text = Text::_('PERLIMPINPINGALLERY_WAITING');
		$link = Text::_('PERLIMPINPINGALLERY_WAITING_LINK');
		return '<div class="sigplus-waiting'.($partial ? ' sigplus-partial' : '').'" role="status" aria-live="polite" style="margin:1em 0;padding:.8em 1em;border:1px solid #ccc;border-radius:6px">'
			.'<span class="sigplus-spinner" aria-hidden="true"></span>'
			.'<span class="sigplus-waiting-text">'.htmlspecialchars($text, ENT_QUOTES, 'UTF-8').'</span> '
			.'<a href="" class="sigplus-waiting-link" onclick="location.reload();return false;">'.htmlspecialchars($link, ENT_QUOTES, 'UTF-8').'</a>'
			.'</div>';
	}

	private static function addAssets(): void {
		if (self::$added) {
			return;
		}
		self::$added = true;
		$css = '.sigplus-spinner{display:inline-block;width:1.1em;height:1.1em;border:3px solid #ccc;border-top-color:#555;border-radius:50%;animation:sigplus-spin 1s linear infinite;vertical-align:-.2em;margin-inline-end:.6em}'
			.'@keyframes sigplus-spin{to{transform:rotate(360deg)}}'
			.'@media (prefers-reduced-motion:reduce){.sigplus-spinner{animation:none;border-top-color:#ccc}}';
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
		$js = '(function(){var STUCK='.json_encode(Text::_('PERLIMPINPINGALLERY_WAITING_STUCK'), $flags).',MAX=30,DELAY=2000;'
			.<<<'JS'
function go(){
var k="sigplus-wait:"+location.pathname+location.search,n=0,t=0,now=Date.now();
try{var v=(sessionStorage.getItem(k)||"").split("|");n=parseInt(v[0],10)||0;t=parseInt(v[1],10)||0;}catch(e){}
if(now-t>120000){n=0;}
var boxes=document.querySelectorAll(".sigplus-waiting");if(!boxes.length){return;}
if(n>=MAX){for(var i=0;i<boxes.length;i++){var s=boxes[i].querySelector(".sigplus-spinner");if(s){s.style.display="none";}var x=boxes[i].querySelector(".sigplus-waiting-text");if(x){x.textContent=STUCK;}}return;}
try{sessionStorage.setItem(k,(n+1)+"|"+now);}catch(e){}
setTimeout(function(){location.reload();},DELAY);}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",go);}else{go();}})();
JS;
		$document = Factory::getApplication()->getDocument();
		if ($document instanceof HtmlDocument) {
			$wa = $document->getWebAssetManager();
			$wa->addInlineStyle($css);
			$wa->addInlineScript($js);
		}
	}
}

abstract class PerlimpinpinGalleryMediaTypes {
	/**
	* Returns the list of recognized image file extensions.
	* @return array<string> The recognized image file extensions.
	*/
	private static function getImageFileExtensions(): array {
		/** @var array<string> $extensions */
		static $extensions = array('jpg','jpeg','png','gif','webp','svg');
		return $extensions;
	}

	/**
	* Returns the list of recognized video file extensions.
	* @return array<string> The recognized video file extensions.
	*/
	private static function getVideoFileExtensions(): array {
		/** @var array<string> $extensions */
		static $extensions = array('mp4','mpg','mpeg','ogg','webm','avi','flv','mov');
		return $extensions;
	}

	/**
	* Checks whether a file has one of the specified extensions.
	* @param string $file The file to check.
	* @param array<string> $extensions The list of allowed extensions.
	* @return bool True if the file has one of the specified extensions.
	*/
	private static function isFileOfType(string $file, array $extensions): bool {
		$lowercase_extensions = array_map('strtolower', $extensions);
		$uppercase_extensions = array_map('strtoupper', $extensions);
		$extension = pathinfo($file, PATHINFO_EXTENSION);
		return in_array($extension, $lowercase_extensions, true) || in_array($extension, $uppercase_extensions, true);
	}

	/**
	* True if the file extension indicates a recognized image format.
	*/
	public static function isImageFile(string $file): bool {
		return self::isFileOfType($file, self::getImageFileExtensions());
	}

	/**
	* True if the file extension indicates a recognized video format.
	*/
	public static function isVideoFile(string $file): bool {
		return self::isFileOfType($file, self::getVideoFileExtensions());
	}

	/**
	* @param array<string> $extensions
	* @return string|false
	*/
	private static function getMatchingResource(string $resource_path, array $extensions) {
		$root = pathinfo($resource_path, PATHINFO_DIRNAME).DIRECTORY_SEPARATOR.pathinfo($resource_path, PATHINFO_FILENAME).'.';  // path up to (and including) terminating dot character
		$matches = array_filter($extensions, function(string $extension) use ($root): bool {
			return file_exists_case_insensitive($root.$extension) !== false;
		});
		if (!empty($matches)) {
			$match = reset($matches);  // pick extension with highest precedence
			return $root.$match;
		} else {
			return false;
		}
	}

	/**
	* Returns a poster image that is paired with the moving picture.
	* @return string|false
	*/
	public static function getPosterImage(string $resource_path) {
		return self::getMatchingResource($resource_path, self::getImageFileExtensions());
	}

	/**
	* Returns a moving picture that is paired with the static image.
	* @return string|false
	*/
	public static function getMovingPicture(string $resource_path) {
		return self::getMatchingResource($resource_path, self::getVideoFileExtensions());
	}
}

class PerlimpinpinGalleryLabels {
	/** @var bool */
	private $multilingual = false;
	/** @var string */
	private $caption_source = PERLIMPINPINGALLERY_DEFAULT_CAPTION_SOURCE;

	public function __construct(PerlimpinpinGalleryConfigurationParameters $config) {
		$this->multilingual = $config->service->multilingual;
		$this->caption_source = $config->gallery->caption_source;
	}

	public function isLabelsFileAvailable(string $image_folder): bool {
		// get labels source file name components
		$labels_name = pathinfo($this->caption_source, PATHINFO_FILENAME);
		$labels_ext = pathinfo($this->caption_source, PATHINFO_EXTENSION);
		$labels_suf = '.'.( $labels_ext ? $labels_ext : 'txt' );

		// read default (language-neutral) labels file
		$file = $image_folder.DIRECTORY_SEPARATOR.$labels_name.$labels_suf;  // filesystem path to labels file
		if (is_file($file)) {
			return true;
		}

		if ($this->multilingual) {
			$lang = Factory::getApplication()->getLanguage();
			$tag = $lang->getTag();  // use site default language
			$file = $image_folder.DIRECTORY_SEPARATOR.$labels_name.'.'.$tag.$labels_suf;
			if (is_file($file)) {
				return true;
			}
		}

		return false;
	}

	/**
	* Finds language-specific labels files.
	* @param string $image_folder An absolute path or URL to a directory with labels files.
	* @return array<string,string> A list of full paths to the language-specific labels files.
	*/
	public function getLabelsFilePaths(string $image_folder): array {
		$sources = array();

		// get labels source file name components
		$labels_name = pathinfo($this->caption_source, PATHINFO_FILENAME);
		$labels_ext = pathinfo($this->caption_source, PATHINFO_EXTENSION);
		$labels_suf = '.'.( $labels_ext ? $labels_ext : 'txt' );

		// read default (language-neutral) labels file
		$file = $image_folder.DIRECTORY_SEPARATOR.$labels_name.$labels_suf;  // filesystem path to labels file
		if (is_file($file)) {
			$lang = Factory::getApplication()->getLanguage();
			$tag = $lang->getTag();  // use site default language
			$sources[$tag] = $file;  // language tag has format hu-HU or en-GB
		}

		if ($this->multilingual) {
			// look for language-specific labels files in folder
			$files = fsx::scandir($image_folder);
			if ($files !== false) {
				foreach ($files as $file) {
					if (preg_match('#^'.preg_quote($labels_name, '#').'[._]([a-z]{2,3}-[A-Z]{2,3})'.preg_quote($labels_suf, '#').'$#Su', $file, $matches)) {
						$tag = $matches[1];
						$file = $image_folder.DIRECTORY_SEPARATOR.$labels_name.'.'.$tag.$labels_suf;
						if (is_file($file)) {
							$sources[$tag] = $file;  // assignment may overwrite entry for default language
						}
					}
				}
			}
		}

		return $sources;
	}

	/**
	* Extract short captions and descriptions attached to images from a "labels.txt" file.
	* @param array<\stdClass&object{file:string,index:int,title:string,summary:string}> $captions
	* @param array<\stdClass&object{match:string,priority:int,title:string,summary:string}> $patterns
	*/
	private function parseLabels(string $labels_path, array &$captions, array &$patterns): bool {
		$entries = array();
		$patterns = array();

		$image_folder = dirname($labels_path);

		// read file contents
		$contents = file_get_contents($labels_path);
		if ($contents === false) {
			return false;
		}

		// verify file type
		if (!strcmp('{\rtf', substr($contents,0,5))) {  // file has type "rich text format" (RTF)
			throw new PerlimpinpinGalleryTextFormatException($labels_path);
		}

		// remove UTF-8 BOM and normalize line endings
		if (!strcmp(chr(0xEF).chr(0xBB).chr(0xBF), substr($contents,0,3))) {  // file starts with UTF-8 BOM
			$contents = substr($contents, 3);  // remove UTF-8 BOM
		}
		$contents = str_replace("\r", "\n", $contents);  // normalize line endings

		// split into lines
		$matches = array();
		preg_match_all('/^([^|\n]+)(?:[|]([^|\n]*)(?:[|]([^\n]*))?)?$/mu', $contents, $matches, PREG_SET_ORDER);
		switch (preg_last_error()) {
			case PREG_BAD_UTF8_ERROR:
				throw new PerlimpinpinGalleryTextFormatException($labels_path);
		}

		// parse individual entries
		$priority = 0;
		$index = 0;  // counter for entry order
		foreach ($matches as $match) {
			$image_file = $match[1];
			$title = $match[2] ?? null;
			$summary = $match[3] ?? null;

			if (strpos($image_file, '*') !== false || strpos($image_file, '?') !== false) {  // contains wildcard character
				/** @var \stdClass&object{match:string,priority:int,title:string,summary:string} */
				$pattern = new stdClass;
				$pattern->match = PerlimpinpinGalleryDatabase::sql_pattern($image_file);  // replace "*" and "?" with LIKE expression equivalents "%" and "_"
				$pattern->priority = ++$priority;
				$pattern->title = $title;
				$pattern->summary = $summary;
				$patterns[] = $pattern;
			} else {
				if (is_url_http($image_file)) {  // a URL to a remote image
					$image_location = safe_url_encode($image_file);
				} else {  // a local image
					$image_file = str_replace('/', DIRECTORY_SEPARATOR, $image_file);
					$image_path = $image_folder.DIRECTORY_SEPARATOR.$image_file;

					// normalize image file name, comparing "labels.txt" and file system directory listing
					$image_file = file_exists_case_insensitive($image_path);
					if ($image_file === false) {  // also checks that image file truly exists
						continue;
					}

					$image_location = $image_folder.DIRECTORY_SEPARATOR.$image_file;
				}

				// prepare data for injection into database
				/** @var \stdClass&object{file:string,index:int,title:string,summary:string} */
				$entry = new stdClass;
				$entry->file = $image_location;
				$entry->index = ++$index;
				$entry->title = $title;
				$entry->summary = $summary;
				$entries[$image_location] = $entry;
			}
		}

		$captions = array_values($entries);
		return true;
	}

	public function populate(string $image_folder, int $folder_id): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$queries = array();

		// force type to prevent SQL injection
		$folder_id = (int)$folder_id;

		// delete existing data
		$queries[] =
			'DELETE FROM '.$db->quoteName('#__perlimpinpingallery_foldercaption').PHP_EOL.  // spellchecker: disable-line
			'WHERE'.PHP_EOL.
				$db->quoteName('folderid').' = '.$folder_id  // spellchecker: disable-line
			;

		// set condition for treating a caption data entry as one that needs a check for a potential update
		$db_type = $db->getServerType();
		switch ($db_type) {
			case 'mssql':
				$date_condition = 'DATEADD(hour, -1, GETDATE())';  // spellchecker: disable-line
				break;
			default:
				$date_condition = 'DATE_SUB(NOW(), INTERVAL 1 HOUR)';
		}

		// invalidate existing labels data
		$queries[] =
			'DELETE c'.PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_caption').' AS c'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				'ON c.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').PHP_EOL.  // spellchecker: disable-line
			'WHERE'.PHP_EOL.
				'i.'.$db->quoteName('folderid').' = '.$folder_id  // spellchecker: disable-line
			;

		$sources = $this->getLabelsFilePaths($image_folder);
		foreach ($sources as $language_tag => $source) {
			// fetch language and country database identifier
			list($language, $country) = explode('-', $language_tag);
			$lang_id = (int)PerlimpinpinGalleryDatabase::getLanguageId($language);
			$country_id = (int)PerlimpinpinGalleryDatabase::getCountryId($country);
			if (!$lang_id || !$country_id) {  // language does not exist
				continue;
			}

			// extract captions and patterns from labels source
			$entries = array();
			$patterns = array();
			$this->parseLabels($source, $entries, $patterns);
			PerlimpinpinGalleryLogging::appendStatus(count($entries).' caption(s) and '.count($patterns).' pattern(s) extracted from <code>'.$source.'</code>.');

			// update title and description patterns
			if (!empty($patterns)) {
				$rows = array();
				foreach ($patterns as $pattern) {
					$row = PerlimpinpinGalleryDatabase::quoteValues(
						array(
							$folder_id,
							$pattern->match,
							$lang_id,
							$country_id,
							$pattern->priority,
							$pattern->title,
							$pattern->summary
						)
					);
					$rows[] = '('.implode(',',$row).')';
				}

				// add captions matched with patterns
				$queries[] =
					// spellchecker:disable
					'INSERT INTO '.$db->quoteName('#__perlimpinpingallery_foldercaption').' ('.
						$db->quoteName('folderid').','.
						$db->quoteName('pattern').','.
						$db->quoteName('langid').','.
						$db->quoteName('countryid').','.
						$db->quoteName('priority').','.
						$db->quoteName('title').','.
						$db->quoteName('summary').
					')'.PHP_EOL.
					'VALUES '.implode(',',$rows)
					// spellchecker:enable
				;
			}

			// insert new labels data
			if (!empty($entries)) {
				$rows = array();
				foreach ($entries as $entry) {
					$row = array(
						// look up image identifier that belongs to unique file URL
						// spellchecker:disable-next-line
						'(SELECT '.$db->quoteName('imageid').' FROM '.$db->quoteName('#__perlimpinpingallery_image').' WHERE '.$db->quoteName('fileurl').' = '.$db->quote($entry->file).')',
						(string)$lang_id,
						(string)$country_id,
						(string)$entry->index,
						$db->quote($entry->title),
						$db->quote($entry->summary)
					);
					$rows[] = '('.implode(',',$row).')';
				}

				// add captions
				$queries[] =
					// spellchecker:disable
					'INSERT INTO '.$db->quoteName('#__perlimpinpingallery_caption').' ('.
						$db->quoteName('imageid').','.
						$db->quoteName('langid').','.
						$db->quoteName('countryid').','.
						$db->quoteName('ordnum').','.
						$db->quoteName('title').','.
						$db->quoteName('summary').
					')'.PHP_EOL.
					'VALUES '.implode(',',$rows)
					// spellchecker:enable
				;
			}
		}

		PerlimpinpinGalleryDatabase::executeAll($queries);
	}
}

class PerlimpinpinGalleryImageMetadata {
	/** @var string */
	private $image_path;
	/** @var array<string,mixed>|false */
	private $metadata;
	/** @var ?array<string,int> */
	private static $property_map;

	private static function loadPropertyMap(): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		/** @var string */
		$property_id_column = $db->quoteName('propertyid');  // spellchecker: disable-line
		/** @var string */
		$property_name_column = $db->quoteName('propertyname');  // spellchecker: disable-line
		/** @var string */
		$property_table = $db->quoteName('#__perlimpinpingallery_property');
		$db->setQuery(
			'SELECT '.$property_id_column.', '.$property_name_column.' FROM '.$property_table
		);
		/** @var list<array{int,string}> */
		$properties = $db->loadRowList();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$properties = PerlimpinpinGalleryDatabaseTypes::rows($properties, array(0));
		}
		self::$property_map = array();
		foreach ($properties as $property) {
			self::$property_map[$property[1]] = (int) $property[0];
		}
	}

	/** @return int|false */
	private static function getPropertyId(string $key) {
		if (!isset(self::$property_map)) {
			self::loadPropertyMap();
		}
		if (!isset(self::$property_map[$key]) && PerlimpinpinGalleryMetadataServices::getPropertyNumericKey($key) !== false) {
			self::synchronizeProperties();
		}
		if (isset(self::$property_map[$key])) {
			return self::$property_map[$key];
		} else {
			return false;
		}
	}

	private static function synchronizeProperties(): void {
		self::loadPropertyMap();
		$entries = array();
		foreach (PerlimpinpinGalleryMetadataServices::getProperties() as $property) {
			if (!isset(self::$property_map[$property])) {
				$entries[] = array($property);
			}
		}
		PerlimpinpinGalleryDatabase::insertBatch(
			'#__perlimpinpingallery_property',
			array('propertyname'),  // spellchecker:disable-line
			array('propertyname'),  // spellchecker:disable-line
			$entries
		);
		self::loadPropertyMap();
	}

	/**
	* Fetches metadata associated with an image.
	*/
	public function __construct(string $image_path, string $type) {
		$this->image_path = $image_path;

		require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'metadata.php';
		$this->metadata = PerlimpinpinGalleryMetadataServices::getImageMetadata($image_path, $type);
	}

	/**
	* Adds image metadata to the database.
	*/
	public function inject(int $image_id): void {
		if (!empty($this->metadata)) {
			// insert image metadata
			PerlimpinpinGalleryLogging::appendStatus('Metadata available in image <code>'.$this->image_path.'</code> [id='.$image_id.'].');
			$entries = array();

			foreach ($this->metadata as $key => $meta_value) {
				$key_id = self::getPropertyId($key);
				if ($key_id) {  // key maps to a numeric identifier
					if (is_array($meta_value)) {
						$string_values = array();
						foreach ($meta_value as $element) {
							if (is_scalar($element)) {
								$string_values[] = (string) $element;
							}
						}
						$value = implode(';', $string_values);
					} elseif (is_string($meta_value)) {
						if (substr($meta_value, 0, 4) === "8BIM") {
							// 8BIM is the signature for Photoshop Image Resource Block (IRB)
							continue;
						}
						$value = $meta_value;
					} elseif (is_scalar($meta_value)) {
						$value = (string) $meta_value;
					} else {
						continue;
					}
					$value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'utf-8');
					$entries[] = array($key_id, $value);
				}
			}

			PerlimpinpinGalleryDatabase::insertBatch(
				'#__perlimpinpingallery_data',
				array('imageid','propertyid'),  // spellchecker:disable-line
				array('propertyid','textvalue'),  // spellchecker:disable-line
				$entries,
				null,
				array('imageid' => $image_id)  // spellchecker:disable-line
			);
		}
	}
}

/**
* Base class for gallery generators.
*/
abstract class PerlimpinpinGalleryGalleryBase {
	/** @var PerlimpinpinGalleryConfigurationParameters */
	protected $config;

	public function __construct(PerlimpinpinGalleryConfigurationParameters $config) {
		$this->config = $config;
	}

	/**
	* Returns the width, height, and MIME type of the specified image.
	* @param string $image_path Absolute path to the image file.
	* @return array{int<1,max>,int<1,max>,mime?:string}|false An array containing the width, height, and MIME type of the image.
	*/
	protected static function getImageSize(string $image_path) {
		if ('svg' != strtolower(pathinfo($image_path, PATHINFO_EXTENSION))) {
			$image_dims = fsx::getimagesize($image_path);
			if ($image_dims !== false) {
				return $image_dims;
			} else {
				return false;
			}
		} else {
			$xml = simplexml_load_file($image_path, 'SimpleXMLElement', LIBXML_NONET);
			if ($xml !== false) {
				$xml_attributes = $xml->attributes();
				if (isset($xml_attributes->width) && isset($xml_attributes->height)) {
					// string to number conversion in PHP drops trailing part not consisting of digits such as optional suffix "px"
					/** @var int<1,max> */
					$width = (int) $xml_attributes->width;
					/** @var int<1,max> */
					$height = (int) $xml_attributes->height;
					return array(
						0 => $width,
						1 => $height,
						'mime' => 'image/svg+xml'
					);
				}
			}
			return false;
		}
	}

	public function update(string $url, PerlimpinpinGalleryFolderParameters $folder_params): ?int {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$db_type = $db->getServerType();
		try {
			switch ($db_type) {
				case 'mssql':
					sqlsrv_begin_transaction($db->getConnection());
					break;
				default:
					$db->transactionStart(true);
			}
			$result = $this->populate($url, $folder_params);
			switch ($db_type) {
				case 'mssql':
					sqlsrv_commit($db->getConnection());
					break;
				default:
					$db->transactionCommit(true);
			}
			return $result;
		} catch (Exception $e) {
			switch ($db_type) {
				case 'mssql':
					sqlsrv_rollback($db->getConnection());
					break;
				default:
					$db->transactionRollback(true);
			}
			throw $e;
		}
	}

	public abstract function populate(string $url, PerlimpinpinGalleryFolderParameters $folder_params): ?int;

	/**
	* Query a folder identifier for a folder with matching parameters.
	* @return int|false
	*/
	private function getFolder(string $url, PerlimpinpinGalleryFolderParameters $folder_params) {
		$datetime = PerlimpinpinGalleryDatabase::sql_date($folder_params->time);

		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$query = $db->getQuery(true);
		$query
			->select(array('folderid','foldertime','entitytag'))  // spellchecker: disable-line
			->from('#__perlimpinpingallery_folder')
			->where('folderurl = '.$db->quote($url))  // spellchecker: disable-line
		;
		$db->setQuery($query);
		/** @var array{int,?string,?string}|null */
		$row = $db->loadRow();
		if (!empty($row)) {
			if (PerlimpinpinGalleryDatabaseTypes::check()) {
				$row = PerlimpinpinGalleryDatabaseTypes::row($row, array(0));
			}
			list($folder_id, $folder_time, $entity_tag) = $row;
			if ($datetime == $folder_time && $entity_tag == $folder_params->entity_tag) {  // no changes to folder
				return $folder_id;
			}
		}
		return false;
	}

	/**
	* Insert or update data associated with a folder URL.
	* @param string $url The folder URL.
	* @param PerlimpinpinGalleryFolderParameters $folder_params The folder parameters.
	* @param bool $replace Whether to replace existing data.
	* @param array<int> $ancestors The ancestor folder IDs.
	* @return int The folder ID.
	*/
	private function updateFolder(string $url, PerlimpinpinGalleryFolderParameters $folder_params, bool $replace = false, array $ancestors = array()): int {
		$datetime = PerlimpinpinGalleryDatabase::sql_date($folder_params->time);

		// insert folder data
		if ($replace) {
			// delete and insert data
			$folder_id = PerlimpinpinGalleryDatabase::replaceSingle(
				'#__perlimpinpingallery_folder',
				array('folderurl' => $url),  // spellchecker: disable-line
				array('folderurl', 'foldertime', 'entitytag'),  // spellchecker: disable-line
				array($url, $datetime, $folder_params->entity_tag)
			);
		} else {
			if (!($folder_id = $this->getFolder($url, $folder_params))) {
				// insert folder data with replacement on duplicate key
				$folder_id = PerlimpinpinGalleryDatabase::insertSingleUnique(
					'#__perlimpinpingallery_folder',
					array('folderurl'),  // spellchecker: disable-line
					array('folderurl', 'foldertime', 'entitytag'),  // spellchecker: disable-line
					array($url, $datetime, $folder_params->entity_tag),
					'folderid'  // spellchecker: disable-line
				);
			}
		}

		// insert folder hierarchy data
		$entries = array(
			array($folder_id, 0)
		);
		$ancestors = array_values($ancestors);  // re-index array
		foreach ($ancestors as $depth => $ancestor) {
			$entries[] = array($ancestor, $depth + 1);
		}
		PerlimpinpinGalleryDatabase::insertBatch(
			// spellchecker:disable
			'#__perlimpinpingallery_hierarchy',
			array('ancestorid','descendantid'),
			array(
				'ancestorid',
				'depthnum'
			),
			$entries,
			null,
			array('descendantid' => $folder_id)
			// spellchecker:enable
		);

		return $folder_id;
	}

	/** @param array<int> $ancestors */
	protected function insertFolder(string $url, PerlimpinpinGalleryFolderParameters $folder_params, array $ancestors = array()): int {
		return $this->updateFolder($url, $folder_params, false, $ancestors);
	}

	/** @param array<int> $ancestors */
	protected function replaceFolder(string $url, PerlimpinpinGalleryFolderParameters $folder_params, array $ancestors = array()): int {
		return $this->updateFolder($url, $folder_params, true, $ancestors);
	}

	/**
	* @param ?int<1,max> $width
	* @param ?int<1,max> $height
	* @param bool $crop
	* @return string
	*/
	private static function getSizeHashBase(?int $width, ?int $height, bool $crop): string {
		$width = (int) $width;
		$height = (int) $height;
		$cross = ($crop ? 'x' : 's');
		return "{$width}{$cross}{$height}";
	}

	protected function getViewHash(int $folder_id): string {
		$config = $this->config->gallery;
		$parts = array(
			$folder_id,
			self::getSizeHashBase($config->preview_width, $config->preview_height, $config->preview_crop),
			self::getSizeHashBase($config->thumb_width, $config->thumb_height, $config->thumb_crop)
		);
		if (isset($config->watermark_position)) {
			$parts[] = "{$config->watermark_x}{$config->watermark_position}{$config->watermark_y}";
			$parts[] = $config->getWatermarkSignature();
			$preview_tag = $config->getPreviewWatermarkTag();
			if ($preview_tag !== '') {  // previews and thumbnails carry the watermark too
				$parts[] = 'wp'.$preview_tag;
			}
		}
		if ($config->caption_source != PERLIMPINPINGALLERY_DEFAULT_CAPTION_SOURCE) {
			$parts[] = rawurlencode((string) $config->caption_source);  // ensure safety with special characters in file name
		}
		if ($config->image_format !== 'original') {  // previews in another file format form a separate view
			$parts[] = 'fmt'.$config->image_format.($config->isFullConverted() ? 'F' : '');
		}
		return md5(implode(':', $parts), true);
	}

	protected function getView(int $folder_id): ?int {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$folder_id = (int) $folder_id;
		$hash = $this->getViewHash($folder_id);

		// verify if preview image parameters for the folder have changed
		$query = $db->getQuery(true);
		$query
			->select('viewid')  // spellchecker: disable-line
			->from('#__perlimpinpingallery_view')
			->where(
				array(
					'folderid = '.$folder_id,  // spellchecker: disable-line
					'hash = '.PerlimpinpinGalleryDatabase::quoteValue($hash)
				)
			)
		;
		$db->setQuery($query);
		/** @var ?int */
		$result = $db->loadResult();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
		}
		return $result;
	}

	/** Identifier of the view of a folder with the current settings, if it exists. */
	public function findViewId(int $folder_id): ?int {
		return $this->getView($folder_id);
	}

	protected function insertView(int $folder_id): int {
		$folder_id = (int) $folder_id;
		if ($view_id = $this->getView($folder_id)) {
			return $view_id;
		} else {
			return PerlimpinpinGalleryDatabase::insertSingleUnique(
				'#__perlimpinpingallery_view',
				array('hash'),
				array('folderid', 'hash', 'preview_width', 'preview_height', 'preview_crop'),  // spellchecker: disable-line
				array($folder_id, $this->getViewHash($folder_id), (int) $this->config->gallery->preview_width, (int) $this->config->gallery->preview_height, (int) $this->config->gallery->preview_crop),
				'viewid'  // spellchecker: disable-line
			);
		}
	}

	/**
	* Cleans up image views associated with the specified image ID(s) and/or view ID(s).
	* @param int|array<int>|null $image_id The ID(s) of the image(s) to clean views for, or null to ignore.
	* @param int|array<int>|null $view_id The ID(s) of the view(s) to clean, or null to ignore.
	*/
	protected function cleanImageViews($image_id, $view_id): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$conditions = array();

		if (is_array($image_id)) {
			$image_id = array_map('intval', $image_id);
			$conditions[] = $db->quoteName('imageid').' IN ('.implode(',',$image_id).')';  // spellchecker:disable-line
		} elseif (isset($image_id)) {
			$image_id = (int) $image_id;
			$conditions[] = $db->quoteName('imageid').' = '.$image_id;  // spellchecker:disable-line
		}

		if (is_array($view_id)) {
			$view_id = array_map('intval', $view_id);
			$conditions[] = $db->quoteName('viewid').' IN ('.implode(',',$view_id).')';  // spellchecker:disable-line
		} elseif (isset($view_id)) {
			$view_id = (int) $view_id;
			$conditions[] = $db->quoteName('viewid').' = '.$view_id;  // spellchecker:disable-line
		}

		if (is_array($image_id) && is_array($view_id)) {
			$condition = implode(' OR ', $conditions);
		} else {
			$condition = implode(' AND ', $conditions);
		}

		$db->setQuery(
			'DELETE FROM '.$db->quoteName('#__perlimpinpingallery_imageview').PHP_EOL.  // spellchecker:disable-line
			'WHERE '.$condition
		);
		$db->execute();
	}

	protected function replaceView(int $folder_id): int {
		// explicitly clean dependent views; some database engines do not allow multiple cascade paths
		$view_id = $this->getView($folder_id);
		if ($view_id) {
			$this->cleanImageViews(null, $view_id);
		}

		// replace view
		$hash = $this->getViewHash($folder_id);
		return PerlimpinpinGalleryDatabase::replaceSingle(
			'#__perlimpinpingallery_view',
			array('hash' => $hash),
			array('folderid', 'hash', 'preview_width', 'preview_height', 'preview_crop'),  // spellchecker: disable-line
			array($folder_id, $hash, (int) $this->config->gallery->preview_width, (int) $this->config->gallery->preview_height, (int) $this->config->gallery->preview_crop)
		);
	}

	private function unlinkGeneratedImage(?string $path, ?string $file_time): void {
		if ($path && file_exists($path) && $file_time == fsx::filemdate($path)) {
			unlink($path);
		}
	}

	/**
	* Removes an image from the file system that has been obsoleted by updated configuration settings.
	*/
	protected function cleanGeneratedImages(int $image_id, ?int $view_id = null): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$image_id = (int) $image_id;

		if (isset($view_id)) {
			$view_id = (int) $view_id;
			$cond = ' AND '.$db->quoteName('viewid').' = '.$view_id;  // spellchecker:disable-line
		} else {
			$cond = '';
		}

		// verify if preview image parameters for the folder have changed
		$db->setQuery(
			// spellchecker:disable
			'SELECT'.PHP_EOL.
				$db->quoteName('thumb_fileurl').','.PHP_EOL.
				$db->quoteName('thumb_filetime').','.PHP_EOL.
				$db->quoteName('preview_fileurl').','.PHP_EOL.
				$db->quoteName('preview_filetime').','.PHP_EOL.
				$db->quoteName('retina_fileurl').','.PHP_EOL.
				$db->quoteName('retina_filetime').','.PHP_EOL.
				$db->quoteName('watermark_fileurl').','.PHP_EOL.
				$db->quoteName('watermark_filetime').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_imageview').PHP_EOL.
			'WHERE'.PHP_EOL.
				$db->quoteName('imageid').' = '.$image_id.$cond
			// spellchecker:enable
		);
		/** @var list<array{?string,?string,?string,?string,?string,?string,?string,?string}> */
		$rows = $db->loadRowList();

		if (!empty($rows)) {
			foreach ($rows as $row) {
				list(
					$thumb_path, $thumb_file_time,
					$preview_path, $preview_file_time,
					$retina_file_url, $retina_file_time,
					$watermark_path, $watermark_file_time
				) = $row;

				// delete obsoleted images
				$this->unlinkGeneratedImage($retina_file_url, $retina_file_time);
				$this->unlinkGeneratedImage($preview_path, $preview_file_time);
				$this->unlinkGeneratedImage($thumb_path, $thumb_file_time);
				$this->unlinkGeneratedImage($watermark_path, $watermark_file_time);
			}

			// remove entries from the database
			$this->cleanImageViews($image_id, $view_id);
		}
	}

	/**
	* Cleans the database of image files that no longer exist.
	*/
	protected function purgeFolder(int $folder_id): void {
		// purge images
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$folder_id = (int) $folder_id;
		$db->setQuery(
			// spellchecker:disable
			'SELECT'.PHP_EOL.
				$db->quoteName('imageid').','.PHP_EOL.
				$db->quoteName('fileurl').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').PHP_EOL.
			'WHERE '.$db->quoteName('folderid').' = '.$folder_id
			// spellchecker:enable
		);
		/** @var list<array{int,string}> */
		$rows = $db->loadRowList();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$rows = PerlimpinpinGalleryDatabaseTypes::rows($rows, array(0));
		}

		if (!empty($rows)) {
			$missing = array();

			// find image entries that point to files that have been removed from the file system
			foreach ($rows as $row) {
				list($id, $url) = $row;

				if (is_absolute_path($url) && !file_exists($url)) {
					$this->cleanGeneratedImages($id);
					PerlimpinpinGalleryLogging::appendStatus('Image <code>'.$url.'</code> is about to be removed from the database.');
					$missing[] = $id;
				}
			}

			if (!empty($missing)) {
				// explicitly clean dependent views; some database engines do not allow multiple cascade paths
				$this->cleanImageViews($missing, null);

				$db->setQuery(
					'DELETE FROM '.$db->quoteName('#__perlimpinpingallery_image').PHP_EOL.
					'WHERE '.$db->quoteName('imageid').' IN ('.implode(',',$missing).')'  // spellchecker: disable-line
				);
				$db->execute();
			}
		}

		// purge deleted previews and thumbnails
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$folder_id = (int) $folder_id;
		$db->setQuery(
			// spellchecker:disable
			'SELECT'.PHP_EOL.
				'i.'.$db->quoteName('imageid').','.PHP_EOL.
				'i.'.$db->quoteName('viewid').','.PHP_EOL.
				'i.'.$db->quoteName('thumb_fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('preview_fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('retina_fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('watermark_fileurl').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_imageview').' AS i'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_view').' AS f'.PHP_EOL.
				'ON i.'.$db->quoteName('viewid').' = f.'.$db->quoteName('viewid').PHP_EOL.
			'WHERE f.'.$db->quoteName('folderid').' = '.$folder_id
			// spellchecker:enable
		);
		/** @var list<array{int,int,?string,?string,?string,?string}> */
		$rows = $db->loadRowList();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$rows = PerlimpinpinGalleryDatabaseTypes::rows($rows, array(0, 1));
		}

		if (!empty($rows)) {
			PerlimpinpinGalleryLogging::appendStatus('Cleaning deleted preview and thumbnail images from database.');

			// find image entries that point to files that have been removed from the file system
			foreach ($rows as $row) {
				list(
					$image_id,
					$view_id,
					$thumb_url,
					$preview_url,
					$retina_url,
					$watermark_url
				) = $row;

				$thumb_missing = isset($thumb_url) && is_absolute_path($thumb_url) && !file_exists($thumb_url);
				$preview_missing = isset($preview_url) && is_absolute_path($preview_url) && !file_exists($preview_url);
				$retina_missing = isset($retina_url) && is_absolute_path($retina_url) && !file_exists($retina_url);
				$watermark_missing = isset($watermark_url) && is_absolute_path($watermark_url) && !file_exists($watermark_url);

				if ($thumb_missing || $preview_missing || $retina_missing || $watermark_missing) {
					$this->cleanGeneratedImages($image_id, $view_id);
				}
			}
		}
	}

	/**
	* Remove image views that have been persisted in the cache but removed manually.
	*/
	protected function purgeCache(): void {
		switch ($this->config->service->cache_image) {
			case 'cache':  // images are set to be generated in the Joomla cache folder
				/** @var string */
				$storage_dir = Factory::getApplication()->get('cache_path', JPATH_CACHE);
				break;
			case 'media':  // images are set to be generated in the Joomla media folder
				$storage_dir = JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER;
				break;
			default:
				return;  // generated images are not to be cleaned automatically
		}

		$thumb_folder = str_replace('/', DIRECTORY_SEPARATOR, $this->config->service->folder_thumb);
		$preview_folder = str_replace('/', DIRECTORY_SEPARATOR, $this->config->service->folder_preview);
		$thumb_dir = $storage_dir.DIRECTORY_SEPARATOR.$thumb_folder;
		$preview_dir = $storage_dir.DIRECTORY_SEPARATOR.$preview_folder;
		if (file_exists($thumb_dir) && file_exists($preview_dir)) {
			return;  // thumb and preview folder not removed
		}

		PerlimpinpinGalleryLogging::appendStatus('Manual removal of cache folders detected.');
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();

		// remove views from database with deleted image files
		$db->setQuery(
			'DELETE FROM '.$db->quoteName('#__perlimpinpingallery_imageview')  // spellchecker: disable-line
		);
		$db->execute();
	}
}

abstract class PerlimpinpinGalleryLocalBase extends PerlimpinpinGalleryGalleryBase {
	/**
	* Index the images of the folder only, without making any view (preview, thumbnail, watermark).
	* @var bool
	*/
	public $index_only = false;

	/**
	* Creates a thumbnail image, a preview image, and a watermarked image for an original.
	* Images are generated only if they do not already exist.
	* A separate thumbnail image is generated if the preview is too large to act as a thumbnail.
	* @param string $resource_path An absolute file system path to an image-like resource.
	* @return string An absolute file system path to an image.
	*/
	private function getGeneratedImages(string $resource_path) {
		PerlimpinpinGalleryTimer::checkpoint();

		$image_path = $resource_path;
		if (PerlimpinpinGalleryMediaTypes::isVideoFile($resource_path)) {
			$poster_image = PerlimpinpinGalleryMediaTypes::getPosterImage($resource_path);
			if ($poster_image !== false) {
				$image_path = $poster_image;
			}
		}

		$image_size = self::getImageSize($image_path);
		if ($image_size !== false) {
			list($image_width, $image_height) = $image_size;
		} else {
			$image_width = 100;
			$image_height = 100;
		}

		// current image generation parameters
		$preview_params = new PerlimpinpinGalleryPreviewParameters($this->config->gallery);
		$thumb_params = new PerlimpinpinGalleryThumbParameters($this->config->gallery);
		$watermark_params = new PerlimpinpinGalleryWatermarkParameters($this->config->gallery);

		$image_library = PerlimpinpinGalleryImageLibrary::instantiate($this->config->service->library_image);

		$source_path = $image_path;  // file from which previews and thumbnails are generated
		$preview_watermark = ($this->config->gallery->getPreviewWatermarkTag() !== '');

		// the watermark is not applied to the images listed in `watermark_exclude`
		$watermark_active = isset($this->config->gallery->watermark_position) && !$this->config->gallery->isWatermarkExcluded($image_path);

		// WebP/AVIF copy of the large image (pop-up window) without watermark; the original file is kept
		if (!$watermark_active && $this->config->gallery->isFullConverted() && $resource_path == $image_path
			&& in_array(strtolower(pathinfo($image_path, PATHINFO_EXTENSION)), array('jpg', 'jpeg', 'png'), true)) {
			$converted_path = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_TEST);
			if ($converted_path === false || !(fsx::filemtime($converted_path) >= fsx::filemtime($image_path))) {
				$converted_path = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_CREATE);
				$converted_ok = false;
				try {
					$converted_ok = $image_library->createThumbnail($image_path, array(
						new PerlimpinpinGalleryThumbnailProperties($converted_path, $image_width, $image_height, false, $watermark_params->quality)
					));
				} catch (\Throwable $exception) {  // a failing conversion must not break the gallery: the original is shown
					PerlimpinpinGalleryLogging::appendError('Unable to convert <code>'.htmlspecialchars($image_path).'</code>. '.htmlspecialchars($exception->getMessage()));
				}
				if (!$converted_ok || !is_file($converted_path) || filesize($converted_path) === 0) {
					@unlink($converted_path);
				} else {
					PerlimpinpinGalleryLogging::appendStatus('Saved converted image to <code>'.$converted_path.'</code>.');
				}
			}
		}

		// create watermarked image
		// an animated GIF cannot be stamped without losing its animation: it is shown as it is, without a watermark (and without an error in the log)
		if ($watermark_active && $resource_path == $image_path && strtolower(pathinfo($image_path, PATHINFO_EXTENSION)) === 'gif' && PerlimpinpinGalleryImageLibraryGD::isAnimated($image_path)) {
			$watermark_active = false;
		}
		if ($watermark_active && $resource_path == $image_path) {
			$watermarked_path = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_TEST);
			if ($watermarked_path === false || !(fsx::filemtime($watermarked_path) >= fsx::filemtime($image_path))) {  // watermarked image does not yet exist
				$watermark_temporary = false;
				$watermark_path = $this->prepareWatermark($image_path, $image_width, $watermark_params, $watermark_temporary);
				if ($watermark_path !== false) {
					$watermarked_path = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_CREATE);
					$watermark_properties = new PerlimpinpinGalleryWatermarkProperties(
						$this->config->gallery->watermark_position,
						$this->config->gallery->watermark_x,
						$this->config->gallery->watermark_y,
						$preview_params->quality  // GD cannot extract quality parameter from stored image, use quality set by user
					);
					$result = false;
					$error = '';
					try {
						$result = $image_library->createWatermarked($image_path, $watermark_path, $watermarked_path, $watermark_properties);
					} catch (\Throwable $exception) {  // a failing watermark must not break the gallery
						$error = $exception->getMessage();
					}
					if ((!$result || !is_file($watermarked_path)) && !($image_library instanceof PerlimpinpinGalleryImageLibraryGD) && is_gd_supported()) {
						// the selected library failed to draw the watermark, try again with GD
						PerlimpinpinGalleryWatermarkStamp::log('Library failed ('.$error.'), retrying with GD: '.basename($image_path));
						try {
							$gd_library = new PerlimpinpinGalleryImageLibraryGD();
							$result = $gd_library->createWatermarked($image_path, $watermark_path, $watermarked_path, $watermark_properties);
							$error = '';
						} catch (\Throwable $exception) {
							$result = false;
							$error = $exception->getMessage();
						}
					}
					if ($watermark_temporary) {
						@unlink($watermark_path);
					}
					if ($result && is_file($watermarked_path)) {
						PerlimpinpinGalleryLogging::appendStatus('Saved watermarked image to <code>'.$watermarked_path.'</code>.');
						PerlimpinpinGalleryWatermarkStamp::log('OK '.basename($image_path));
					} else {
						PerlimpinpinGalleryLogging::appendError('Unable to save watermarked image to <code>'.$watermarked_path.'</code>. '.htmlspecialchars($error));
						PerlimpinpinGalleryWatermarkStamp::log('ERROR '.basename($image_path).' - could not save the watermarked image. '.$error);
					}
				}
			}
			if ($preview_watermark) {
				$watermarked_ready = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_TEST);
				if ($watermarked_ready !== false) {
					$source_path = $watermarked_ready;  // previews and thumbnails are reduced copies of the watermarked image
				}
			}
		}
		$source_time = fsx::filemtime($source_path);

		$out_params = array();

		// create thumbnail image
		if ($this->isThumbnailRequired($preview_params, $thumb_params)) {
			$thumb_path = $this->getThumbnailPath($image_path, $thumb_params, PERLIMPINPINGALLERY_TEST);
			if ($thumb_path === false || !(fsx::filemtime($thumb_path) >= $source_time)) {  // separate thumbnail image is required
				$thumb_path = $this->getThumbnailPath($image_path, $thumb_params, PERLIMPINPINGALLERY_CREATE);
				list($thumb_width, $thumb_height) = image_fit_dimensions($image_width, $image_height, $thumb_params->width, $thumb_params->height, $thumb_params->crop);
				$out_param = new PerlimpinpinGalleryThumbnailProperties($thumb_path, $thumb_width, $thumb_height, $thumb_params->crop, $thumb_params->quality);
				$out_params[] = $out_param;
				PerlimpinpinGalleryLogging::appendStatus('Saving thumbnail to <code>'.$thumb_path.'</code>');
			}
		}

		// create preview image
		$preview_path = $this->getPreviewPath($image_path, $preview_params, PERLIMPINPINGALLERY_TEST);
		if ($preview_path === false || !(fsx::filemtime($preview_path) >= $source_time)) {  // create image on-the-fly if does not exist
			$preview_path = $this->getPreviewPath($image_path, $preview_params, PERLIMPINPINGALLERY_CREATE);
			list($preview_width, $preview_height) = image_fit_dimensions($image_width, $image_height, $preview_params->width, $preview_params->height, $preview_params->crop);
			$out_param = new PerlimpinpinGalleryThumbnailProperties($preview_path, $preview_width, $preview_height, $preview_params->crop, $preview_params->quality);
			$out_params[] = $out_param;
			PerlimpinpinGalleryLogging::appendStatus('Saving preview image to <code>'.$preview_path.'</code>');
		}

		// create preview image for retina display
		$preview_retina_scale = $this->config->gallery->preview_retina_scale;
		if ($preview_retina_scale > 1) {
			$retina_params = clone $preview_params;
			/** @var int<1,max> */
			$retina_scaled_width = (int) ($retina_params->width * $preview_retina_scale);
			$retina_params->width = $retina_scaled_width;
			/** @var int<1,max> */
			$retina_scaled_height = (int) ($retina_params->height * $preview_retina_scale);
			$retina_params->height = $retina_scaled_height;
			$retina_path = $this->getPreviewPath($image_path, $retina_params, PERLIMPINPINGALLERY_TEST);
			if ($retina_path === false || !(fsx::filemtime($retina_path) >= $source_time)) {  // create image on-the-fly if does not exist
				$retina_path = $this->getPreviewPath($image_path, $retina_params, PERLIMPINPINGALLERY_CREATE);
				list($retina_width, $retina_height) = image_fit_dimensions($image_width, $image_height, $retina_params->width, $retina_params->height, $retina_params->crop);
				$out_param = new PerlimpinpinGalleryThumbnailProperties($retina_path, $retina_width, $retina_height, $retina_params->crop, $retina_params->quality);
				$out_params[] = $out_param;
				PerlimpinpinGalleryLogging::appendStatus('Saving retina preview image to <code>'.$retina_path.'</code>');
			}
		}

		if (!empty($out_params)) {
			$result = $image_library->createThumbnail($source_path, $out_params);
			if (!$result) {
				PerlimpinpinGalleryLogging::appendError('Some images could not be generated.');
			}
		}

		return $image_path;
	}

	/**
	* Creates a directory if it does not already exist.
	* @param string $directory The full path to the directory.
	*/
	private function createDirectoryOnDemand(string $directory): void {
		if (!is_dir($directory)) {  // directory does not exist
			@mkdir($directory, 0755, true);  // try to create it
			if (!is_dir($directory)) {
				throw new PerlimpinpinGalleryFolderCreateException($directory);
			}
			// create an index.html to prevent getting a web directory listing
			@file_put_contents($directory.DIRECTORY_SEPARATOR.'index.html', '<html><body></body></html>');
		}
	}

	/**
	* Returns the image to superimpose on a photo: a temporary image drawn from a text or from a scaled and
	* translucent logo.
	* @param string $image_path The full path to the photo.
	* @param int $image_width The width of the photo in pixels.
	* @param bool $temporary Set to true when the returned file is temporary and has to be deleted after use.
	* @return string|false The full path to the watermark image, or false if there is none.
	*/
	private function prepareWatermark(string $image_path, int $image_width, PerlimpinpinGalleryWatermarkParameters $params, bool &$temporary) {
		$temporary = false;
		$logo = $this->getWatermarkPath();
		if ($this->config->gallery->watermark_text === null && $logo === false) {
			PerlimpinpinGalleryLogging::appendError('The watermark needs a text or a logo.');
			PerlimpinpinGalleryWatermarkStamp::log('ERROR '.basename($image_path).' - the watermark needs a text or a logo (the logo file was not found or no text is set).');
			return false;
		}
		if ($this->config->gallery->watermark_text !== null && !PerlimpinpinGalleryWatermarkStamp::isTextSupported()) {
			PerlimpinpinGalleryLogging::appendError('A text watermark needs the GD extension with FreeType support.');
			PerlimpinpinGalleryWatermarkStamp::log('ERROR '.basename($image_path).' - the text watermark needs the GD extension with FreeType support.');
			return false;
		}
		/** @var string */
		$cache_path = Factory::getApplication()->get('cache_path', JPATH_CACHE);  // inside the site, so that open_basedir restrictions do not apply
		if ($this->config->gallery->watermark_text !== null) {
			$font = PerlimpinpinGalleryWatermarkStamp::fontPath($this->config->gallery->watermark_font);
			if (!is_file($font)) {
				PerlimpinpinGalleryLogging::appendError('Watermark font file not found: <code>'.htmlspecialchars($font).'</code>.');
				PerlimpinpinGalleryWatermarkStamp::log('ERROR '.basename($image_path).' - font file not found: '.$font.' (the fonts folder was not installed; reinstall the package).');
				return false;
			}
		}
		$stamp = PerlimpinpinGalleryWatermarkStamp::render($this->config->gallery, $logo, $image_width, $cache_path);
		if ($stamp === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to prepare the watermark.');
			PerlimpinpinGalleryWatermarkStamp::log('ERROR '.basename($image_path).' - unable to prepare the watermark (text, font or logo).');
			return false;
		}
		$temporary = true;
		return $stamp;
	}

	/**
	* The full path to an image used for watermarking.
	* @param string $image_directory The full path to a directory where images to watermark are to be found.
	* @return string|false The full path to a watermark image, or false if none is found.
	*/
	private function getWatermarkPath() {
		// logo picked in the media manager (path relative to the site root)
		$logo = $this->config->gallery->watermark_logo;
		if ($logo !== null) {
			$logo_path = JPATH_ROOT.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $logo);
			if (is_file($logo_path)) {
				return $logo_path;
			}
		}
		return false;
	}

	/**
	* Test or create full path to a generated image (e.g. preview image or thumbnail) based on configuration settings.
	* @template T of int
	* @param string $generated_folder The folder where generated images are to be stored.
	* @param string $image_path The path to the original image file.
	* @param PerlimpinpinGalleryCachingParameters $params Image parameters for hashing.
	* @param T $action PERLIMPINPINGALLERY_TEST to test for existence, PERLIMPINPINGALLERY_CREATE to create the directory path.
	* @return (T is 1 ? string : string|false) Returns the path to the target file, or `false` on error.
	*/
	private function getGeneratedImagePath(string $generated_folder, string $image_path, PerlimpinpinGalleryCachingParameters $params, int $action = PERLIMPINPINGALLERY_TEST) {
		switch ($this->config->service->cache_image) {
			case 'cache':  // images are set to be generated in the Joomla cache folder
			default:
				/** @var string */
				$cache_path = Factory::getApplication()->get('cache_path', JPATH_CACHE);
				$directory = $cache_path.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $generated_folder);
				$path = $directory.DIRECTORY_SEPARATOR.$params->getHash($image_path, $this->config->service->base_folder);  // hash original image file paths to avoid name conflicts
				break;
			case 'media':  // images are set to be generated in the Joomla media folder
				$directory = JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $generated_folder);
				$path = $directory.DIRECTORY_SEPARATOR.$params->getHash($image_path, $this->config->service->base_folder);  // hash original image file paths to avoid name conflicts
				break;
			case 'source':  // images are set to be generated inside folders within the directory where the images are
				$directory = dirname($image_path).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $generated_folder);
				$subfolder = $params->getNamingPrefix();
				if ($subfolder) {
					$directory .= DIRECTORY_SEPARATOR.$subfolder;
				}
				$file_name = basename($image_path);
				if (property_exists($params, 'format') && ($params->format === 'webp' || $params->format === 'avif') && preg_match('/\.(jpe?g|png)$/i', $file_name)) {
					$file_name = (string) preg_replace('/\.[^.]+$/', '.'.$params->format, $file_name);  // WebP/AVIF copy keeps the name of the original
				}
				$path = $directory.DIRECTORY_SEPARATOR.$file_name;
				break;
		}
		switch ($action) {
			case PERLIMPINPINGALLERY_TEST:
				if (is_file($path)) {
					return $path;
				}
				break;
			case PERLIMPINPINGALLERY_CREATE:
				$this->createDirectoryOnDemand($directory);
				return $path;
		}
		return false;
	}

	/**
	* Test or create the full path to a watermarked image based on configuration settings.
	* @template T of int
	* @param string $image_path Absolute path to an image file.
	* @param T $action PERLIMPINPINGALLERY_TEST to test for existence, PERLIMPINPINGALLERY_CREATE to create the directory path.
	* @return (T is 1 ? string : string|false) The full path to a watermarked image, or `false` on error.
	*/
	private function getWatermarkedPath(string $image_path, PerlimpinpinGalleryWatermarkParameters $params, int $action = PERLIMPINPINGALLERY_TEST) {
		return $this->getGeneratedImagePath($this->config->service->folder_watermarked, $image_path, $params, $action);
	}

	/**
	* Test or create the full path to a preview image based on configuration settings.
	* @template T of int
	* @param string $image_path Absolute path to an image file.
	* @return string|false
	* @param T $action PERLIMPINPINGALLERY_TEST to test for existence, PERLIMPINPINGALLERY_CREATE to create the directory path.
	* @return (T is 1 ? string : string|false) The full path to a preview image, or `false` on error.
	*/
	private function getPreviewPath(string $image_path, PerlimpinpinGalleryPreviewParameters $params, int $action = PERLIMPINPINGALLERY_TEST) {
		return $this->getGeneratedImagePath($this->config->service->folder_preview, $image_path, $params, $action);
	}

	/**
	* Test or create the full path to an image thumbnail based on configuration settings.
	* @template T of int
	* @param string $image_path Absolute path to an image file.
	* @param T $action PERLIMPINPINGALLERY_TEST to test for existence, PERLIMPINPINGALLERY_CREATE to create the directory path.
	* @return (T is 1 ? string : string|false) The full path to an image thumbnail, or `false` on error.
	*/
	private function getThumbnailPath(string $image_path, PerlimpinpinGalleryThumbParameters $params, int $action = PERLIMPINPINGALLERY_TEST) {
		return $this->getGeneratedImagePath($this->config->service->folder_thumb, $image_path, $params, $action);
	}

	/**
	* Test whether a separate preview and thumbnail image is required or the preview image can be re-used as a thumbnail image.
	* @return bool True if separate images are required, false if parameters allow re-use.
	*/
	private function isThumbnailRequired(PerlimpinpinGalleryPreviewParameters $preview, PerlimpinpinGalleryThumbParameters $thumb): bool {
		return $preview->width != $thumb->width || $preview->height != $thumb->height || $preview->crop != $thumb->crop || $preview->quality != $thumb->quality;
	}

	/**
	* Updates an image database entry if necessary.
	* @param string $resource_path An absolute path to an image-like resource (e.g. an image or video).
	* @param ?string $image_path An absolute path to an image file (e.g. the image itself or a poster image for a video).
	* @param int $folder_id
	* @return int|false
	*/
	protected function populateImage(string $resource_path, int $folder_id, ?string $image_path = null) {
		if (empty($image_path)) {
			$image_path = $resource_path;
		}

		// check if file has been modified since its data have been injected into the database
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$db->setQuery('SELECT '.$db->quoteName('filetime').' FROM '.$db->quoteName('#__perlimpinpingallery_image').' WHERE '.$db->quoteName('fileurl').' = '.$db->quote($resource_path));  // spellchecker: disable-line
		/** @var ?string */
		$time = $db->loadResult();
		$file_time = fsx::filemdate($resource_path);
		if ($time == $file_time) {
			PerlimpinpinGalleryLogging::appendStatus('Resource <code>'.$resource_path.'</code> has <em>not</em> changed.');
			return false;
		}

		if (isset($this->config->gallery->watermark_position) && isset($this->config->gallery->watermark_logo)) {
			$logo_path = realpath(JPATH_ROOT.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $this->config->gallery->watermark_logo));
			if ($logo_path !== false && $logo_path === realpath($resource_path)) {
				PerlimpinpinGalleryLogging::appendStatus('Skipping resource <code>'.$resource_path.'</code>, which acts as a watermark logo.');
				return false;
			}
		}

		// extract image metadata from file
		$metadata = new PerlimpinpinGalleryImageMetadata($resource_path, $this->config->service->metadata_filter);

		// image size
		$image_size = self::getImageSize($image_path);
		if ($image_size !== false) {
			list($width, $height) = $image_size;
		} else {
			$width = 100;
			$height = 100;
		}
		PerlimpinpinGalleryLogging::appendStatus('Image <code>'.$image_path.'</code> ['.$width.'x'.$height.'] has been added or updated.');

		// image filename and size
		$file_name = basename($resource_path);
		$file_size = fsx::filesize($resource_path);

		// insert main image data into database
		$image_id = PerlimpinpinGalleryDatabase::replaceSingle(  // deletes rows related via foreign key constraints
			'#__perlimpinpingallery_image',
			array('fileurl' => $resource_path),  // spellchecker: disable-line
			array('folderid','fileurl','filename','filetime','filesize','width','height'),  // spellchecker: disable-line
			array($folder_id, $resource_path, $file_name, $file_time, $file_size, $width, $height)
		);
		PerlimpinpinGalleryLogging::appendStatus('Resource <code>'.$resource_path.'</code> [id='.$image_id.', folder='.$folder_id.'] has been recorded in the database.');

		$metadata->inject($image_id);

		return $image_id;
	}

	/**
	* Get image data including path, modification time, width, and height.
	* @param string $path The path to the image file.
	* @return array{string,int<1,max>,int<1,max>}|false The existence flag, modification time, width, and height.
	*/
	private function getImageData(string $path) {
		if (file_exists($path)) {
			$time = fsx::filemdate($path);
			$image_size = self::getImageSize($path);
			if ($time !== false && $image_size !== false) {
				list($width, $height) = $image_size;
				return array($time, $width, $height);
			}
		}
		return false;
	}

	protected function populateImageView(string $resource_path, int $image_id, int $view_id): void {
		$gallery = $this->config->gallery;
		$format = $gallery->image_format;
		if ($format !== 'original') {
			// WebP/AVIF copies: if one cannot be written, this image keeps its original format instead of showing a broken picture
			$failed = false;
			try {
				$image_path = $this->getGeneratedImages($resource_path);
				$preview = $this->getPreviewPath($image_path, new PerlimpinpinGalleryPreviewParameters($gallery), PERLIMPINPINGALLERY_TEST);
				$failed = ($preview === false || !is_file($preview) || filesize($preview) === 0);
				if ($failed && $preview !== false && is_file($preview)) {
					@unlink($preview);  // empty file left by a failed conversion
				}
			} catch (\PerlimpinpinGalleryTimeoutException $exception) {
				throw $exception;
			} catch (\Throwable $exception) {
				$failed = true;
				PerlimpinpinGalleryLogging::appendError('Conversion to '.htmlspecialchars($format).' failed for <code>'.htmlspecialchars($resource_path).'</code>: '.htmlspecialchars($exception->getMessage()));
			}
			if ($failed) {
				PerlimpinpinGalleryLogging::appendStatus('Falling back to the original format for <code>'.$resource_path.'</code>.');
				$gallery->image_format = 'original';
				try {
					$this->populateImageViewOf($resource_path, $image_id, $view_id);
				} finally {
					$gallery->image_format = $format;
				}
				return;
			}
		}
		$this->populateImageViewOf($resource_path, $image_id, $view_id);
	}

	private function populateImageViewOf(string $resource_path, int $image_id, int $view_id): void {
		// generate missing images
		$image_path = $this->getGeneratedImages($resource_path);

		// current image generation parameters
		$preview_params = new PerlimpinpinGalleryPreviewParameters($this->config->gallery);
		$thumb_params = new PerlimpinpinGalleryThumbParameters($this->config->gallery);

		// image preview path and parameters
		$preview_path = $this->getPreviewPath($image_path, $preview_params, PERLIMPINPINGALLERY_TEST);
		$preview_time = null;
		$preview_width = null;
		$preview_height = null;
		if ($preview_path) {
			$preview_image_data = $this->getImageData($preview_path);
			if ($preview_image_data) {
				list($preview_time, $preview_width, $preview_height) = $preview_image_data;
			}
		}

		// image thumbnail path and parameters
		$thumb_path = $preview_path;
		$thumb_time = $preview_time;
		$thumb_width = $preview_width;
		$thumb_height = $preview_height;
		if ($this->isThumbnailRequired($preview_params, $thumb_params)) {
			$path = $this->getThumbnailPath($image_path, $thumb_params, PERLIMPINPINGALLERY_TEST);
			if ($path) {
				$thumb_image_data = $this->getImageData($path);
				if ($thumb_image_data) {
					$thumb_path = $path;
					list($thumb_time, $thumb_width, $thumb_height) = $thumb_image_data;
				}
			}
		}

		// image preview path and parameters for retina display
		$retina_path = $preview_path;
		$retina_time = $preview_time;
		$retina_width = $preview_width;
		$retina_height = $preview_height;
		$preview_retina_scale = $this->config->gallery->preview_retina_scale;
		if ($preview_retina_scale > 1) {
			$retina_params = clone $preview_params;

			/** @var int<1,max> */
			$preview_scaled_width = (int) ($retina_params->width * $preview_retina_scale);
			$retina_params->width = $preview_scaled_width;
			/** @var int<1,max> */
			$preview_scaled_height = (int) ($retina_params->height * $preview_retina_scale);
			$retina_params->height = $preview_scaled_height;

			$path = $this->getPreviewPath($image_path, $retina_params, PERLIMPINPINGALLERY_TEST);
			if ($path) {
				$retina_image_data = $this->getImageData($path);
				if ($retina_image_data) {
					$retina_path = $path;
					list($retina_time, $retina_width, $retina_height) = $retina_image_data;
				}
			}
		}

		// watermarked image
		$watermark_path = null;
		$watermark_time = null;
		$watermark_params = new PerlimpinpinGalleryWatermarkParameters($this->config->gallery);
		if ($resource_path == $image_path) {  // watermarking can only be applied to image files, not image-like resources (e.g. video)
			$path = $this->getWatermarkedPath($image_path, $watermark_params, PERLIMPINPINGALLERY_TEST);
			if ($path) {
				$watermark_image_data = $this->getImageData($path);
				if ($watermark_image_data) {
					$watermark_path = $path;
					list($watermark_time) = $watermark_image_data;
				}
			}
		}

		// insert image view
		PerlimpinpinGalleryDatabase::insertSingleUnique(
			// spellchecker:disable
			'#__perlimpinpingallery_imageview',
			array('imageid','viewid'),
			array(
				'imageid','viewid',
				'thumb_fileurl','thumb_filetime','thumb_width','thumb_height',
				'preview_fileurl','preview_filetime','preview_width','preview_height',
				'retina_fileurl','retina_filetime','retina_width','retina_height',
				'watermark_fileurl','watermark_filetime'
			),
			// spellchecker:enable
			array(
				$image_id, $view_id,
				$thumb_path, $thumb_time, $thumb_width, $thumb_height,
				$preview_path, $preview_time, $preview_width, $preview_height,
				$retina_path, $retina_time, $retina_width, $retina_height,
				$watermark_path, $watermark_time
			)
		);
	}

	/**
	* Finds images that have no preview or thumbnail image.
	* @return array<array{string,int}>
	*/
	protected function getMissingImageViews(int $folder_id, int $view_id): array {
		// add depth condition
		if ($this->config->gallery->depth >= 0) {
			$depth_condition = ' AND depthnum <= '.((int) $this->config->gallery->depth);  // spellchecker: disable-line
		} else {
			$depth_condition = '';
		}

		$folder_id = (int) $folder_id;
		$view_id = (int) $view_id;
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		// when a watermark is active, a view without a watermarked image (e.g. a failed earlier attempt) is generated again
		$watermark_condition = isset($this->config->gallery->watermark_position) ? ' AND v.'.$db->quoteName('watermark_fileurl').' IS NOT NULL' : '';
		if ($this->config->gallery->image_format !== 'original') {  // a view left without preview by an earlier failed WebP/AVIF attempt is generated again
			$watermark_condition .= ' AND v.'.$db->quoteName('preview_fileurl').' IS NOT NULL';
		}
		$db->setQuery(
			// spellchecker:disable
			'SELECT'.PHP_EOL.
				'i.'.$db->quoteName('fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('imageid').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
				'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
				'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.
			'WHERE h.'.$db->quoteName('ancestorid').' = '.$folder_id.' AND NOT EXISTS (SELECT * FROM '.$db->quoteName('#__perlimpinpingallery_imageview').' AS v WHERE i.'.$db->quoteName('imageid').' = v.'.$db->quoteName('imageid').' AND v.'.$db->quoteName('viewid').' = '.$view_id.$watermark_condition.')'.$depth_condition
			// spellchecker:enable
		);
		/** @var array<array{string,int}> */
		$result = $db->loadRowList();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$result = PerlimpinpinGalleryDatabaseTypes::rows($result, array(1));
		}
		return $result;
	}

	/**
	* Get last modified time of folder with consideration of changes to labels file.
	* @param string $folder A folder in which the labels file is to be found.
	* @param int $last_modified A base value for the last modified time, typically obtained with a recursive scan of descendant folders.
	*/
	protected function getLabelsLastModified(string $folder, int $last_modified): string {
		// get last modified time of labels file
		$labels = new PerlimpinpinGalleryLabels($this->config);  // get labels file manager
		$sources = $labels->getLabelsFilePaths($folder);

		// update last modified time if labels file has been changed
		foreach ($sources as $source) {
			$source_timestamp = fsx::filemtime($source);
			if ($source_timestamp !== false) {
				$last_modified = max($last_modified, $source_timestamp);
			}
		}
		return gmdate('Y-m-d H:i:s', $last_modified);  // use SQL DATE format "yyyy-mm-dd hh:nn:ss"
	}
}

/**
* A gallery hosted in the file system.
*/
class PerlimpinpinGalleryLocalGallery extends PerlimpinpinGalleryLocalBase {
	/**
	* Removes all images and related generated images associated with a folder that has been deleted.
	*/
	private function purgeLocalFolder(string $url): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$db->setQuery(
			// spellchecker:disable
			'SELECT '.$db->quoteName('folderid').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_folder').PHP_EOL.
			'WHERE '.$db->quoteName('folderurl').' = '.$db->quote($url)
			// spellchecker:enable
		);
		/** @var ?int */
		$folder_id = $db->loadResult();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$folder_id = PerlimpinpinGalleryDatabaseTypes::integer($folder_id);
		}
		if ($folder_id) {
			$this->purgeFolder($folder_id);
		}
	}

	/**
	* Populates a database equivalent of a folder with images in the folder.
	* @param array<string> $files
	* @param array<string> $folders
	* @param array<int> $ancestors
	*/
	public /*private*/ function populateFolder(string $path, array $files, array $folders, array $ancestors): int {
		// add folder
		$folder_params = new PerlimpinpinGalleryFolderParameters();
		$timestamp = fsx::filemtime($path);  // directory timestamp
		$folder_params->time = $timestamp !== false ? gmdate('Y-m-d H:i:s', $timestamp) : null;
		$folder_id = $this->insertFolder($path, $folder_params, $ancestors);

		// remove entries that correspond to non-existent images
		$this->purgeFolder($folder_id);

		// scan list of files
		$entries = array();
		foreach ($files as $file) {
			$resource_path = $path.DIRECTORY_SEPARATOR.$file;
			if (PerlimpinpinGalleryMediaTypes::isImageFile($resource_path)) {
				$movie_path = PerlimpinpinGalleryMediaTypes::getMovingPicture($resource_path);
				if ($movie_path === false) {  // image that is not a poster image for a moving picture
					$entry = $this->populateImage($resource_path, $folder_id);
					if ($entry !== false) {
						$entries[] = $entry;
					}
				}
			} elseif (PerlimpinpinGalleryMediaTypes::isVideoFile($resource_path)) {
				$image_path = PerlimpinpinGalleryMediaTypes::getPosterImage($resource_path);
				if ($image_path !== false) {  // moving picture that has a poster image
					$entry = $this->populateImage($resource_path, $folder_id, $image_path);
					if ($entry !== false) {
						$entries[] = $entry;
					}
				}
			}
		}

		return $folder_id;
	}

	/**
	* Populates the view of a database equivalent of a folder.
	*/
	protected function populateFolderViews(int $folder_id): int {
		// add folder view
		$view_id = $this->insertView($folder_id);

		// collect images that have no preview or thumbnail image
		$rows = $this->getMissingImageViews($folder_id, $view_id);
		if (!empty($rows)) {
			foreach ($rows as $row) {
				list($path, $image_id) = $row;
				try {
					$this->populateImageView($path, $image_id, $view_id);
				} catch (\PerlimpinpinGalleryTimeoutException $e) {
					PerlimpinpinGalleryTimer::markIncomplete();  // show the images prepared so far, the rest follows on the next page load
					break;
				}
			}
		} else {
			PerlimpinpinGalleryLogging::appendStatus('Folder view [id='.$view_id.'] has not changed.');
		}
		return $view_id;
	}

	/**
	* Generate an image gallery whose images come from the local file system.
	*/
	public function populate(string $image_folder, PerlimpinpinGalleryFolderParameters $folder_params): ?int {
		// check whether cache folder has been removed manually by user
		$this->purgeCache();

		if (!file_exists($image_folder)) {
			$this->purgeLocalFolder($image_folder);
			return null;
		}

		// get last modified time of folder
		$folder_last_modified = get_folder_last_modified($image_folder, $this->config->gallery->depth);
		if ($folder_last_modified !== false) {
			$last_modified = $this->getLabelsLastModified($image_folder, $folder_last_modified);
		} else {
			$last_modified = null;
		}

		if (!isset($folder_params->time) || $last_modified === null || strcmp($last_modified, $folder_params->time) > 0) {
			// get list of direct child and indirect descendant folders and files inside root folder
			$exclude = array(
				$this->config->service->folder_thumb,
				$this->config->service->folder_preview,
				$this->config->service->folder_watermarked,
				$this->config->service->folder_fullsize
			);
			$exclude = array_filter($exclude);  // remove null values from array
			walkdir(
				$image_folder,
				$exclude,
				$this->config->gallery->depth,
				/**
				* @param string $path
				* @param array<string> $files
				* @param array<string> $folders
				* @param array<int> $ancestors
				* @return int
				*/
				function(string $path, array $files, array $folders, array $ancestors): int {
					return $this->populateFolder($path, $files, $folders, $ancestors);
				},
				array()
			);

			// update folder entry with last modified date
			$folder_params->time = $last_modified;
			$folder_id = $this->insertFolder($image_folder, $folder_params);

			// populate labels from external file
			$labels = new PerlimpinpinGalleryLabels($this->config);  // get labels file manager
			$labels->populate($image_folder, $folder_id);
		} else {
			$folder_id = $folder_params->id;
			PerlimpinpinGalleryLogging::appendStatus('Folder <code>'.$image_folder.'</code> has not changed since <code>'.$last_modified.'</code>.');
		}

		return $this->index_only ? 0 : $this->populateFolderViews($folder_id);  // no previews when only the list of images is needed
	}
}

abstract class PerlimpinpinGalleryXMLGallery extends PerlimpinpinGalleryGalleryBase {
	public function __construct(PerlimpinpinGalleryConfigurationParameters $config) {
		parent::__construct($config);
	}

	protected function getFolderView(string $url, PerlimpinpinGalleryFolderParameters &$folder_params): ?int {
		// create folder if it does not yet exist
		$folder_params->id = $this->insertFolder($url, $folder_params);

		// get view identifier but do not create one if it does not already exist
		return $this->getView($folder_params->id);
	}
}

abstract class PerlimpinpinGalleryAtomFeedGallery extends PerlimpinpinGalleryXMLGallery {
	/** @return SimpleXMLElement|false */
	protected function requestFolder(string $feed_url, PerlimpinpinGalleryFolderParameters &$folder_params, string $url, ?int $view_id) {
		// determine whether gallery needs new view
		if ($view_id) {
			$entity_tag = $folder_params->entity_tag;
		} else {  // no corresponding view available, force retrieval by discarding HTTP entity tag
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Web album</a> view is to be re-populated.');
			$entity_tag = null;
		}

		// read data from URL only if modified
		list($feed_data, $response_headers) = http_fetch_modified($feed_url, $folder_params->time, $entity_tag);
		$folder_params->time = isset($response_headers['Last-Modified']) ? $response_headers['Last-Modified'] : null;
		$entity_tag = isset($response_headers['ETag']) ? $response_headers['ETag'] : null;
		if ($feed_data === true) {  // same HTTP ETag
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Web album</a> with ETag <code>'.$folder_params->entity_tag.'</code> has not changed.');
			return false;
		} elseif ($feed_data === false) {  // retrieval failure
			throw new PerlimpinpinGalleryRemoteException($url);
		}

		// get XML file of list of photos in an album
		$simple_xml = simplexml_load_string($feed_data, 'SimpleXMLElement', LIBXML_NONET);
		if ($simple_xml === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Atom feed for <code>'.htmlspecialchars($url).'</code>; cannot parse response as XML.');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}

		// update folder data (if necessary)
		if ($entity_tag != $folder_params->entity_tag) {  // update folder data
			$folder_params->entity_tag = $entity_tag;
			$folder_params->id = $this->replaceFolder($url, $folder_params);  // clears related image data as a side effect
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Web album</a> feed XML has been retrieved, new ETag is <code>'.$folder_params->entity_tag.'</code>.');
		} else {
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Web album</a> feed XML has not changed.');
		}

		return $simple_xml;
	}
}

class PerlimpinpinGalleryCaption {
	/** @var int */
	public $image_id;

	/** @var ?string */
	public $title;

	/** @var ?string */
	public $description;

	public function __construct(int $image_id, ?string $title, ?string $description) {
		$this->image_id = $image_id;
		$this->title = $title;
		$this->description = $description;
	}
}

class PerlimpinpinGalleryFlickrGallery extends PerlimpinpinGalleryXMLGallery {
	/**
	* Generates an image gallery whose images come from Flickr.
	* @see https://www.flickr.com/services/api/
	* @param string $url A URL that contains Flickr API key, user ID and album ID.
	*/
	public function populate(string $url, PerlimpinpinGalleryFolderParameters $folder_params): ?int {
		// parse album feed URL
		$url_parts = parse_url($url);
		if (!isset($url_parts['path']) || !preg_match('"^/services/"', $url_parts['path'])) {
			PerlimpinpinGalleryLogging::appendError('Invalid Flickr Web Album feed URL <code>'.$url.'</code>.');
			throw new PerlimpinpinGalleryFeedURLException($url);
		}

		// extract Flickr user identifier from feed URL
		$url_query = array();
		if (isset($url_parts['query'])) {
			parse_str($url_parts['query'], $url_query);
		}
		$api_key = $url_query['api_key'] ?? null;
		$user_id = $url_query['user_id'] ?? null;
		$photoset_id = $url_query['photoset_id'] ?? null;
		if (!is_string($api_key) || !is_string($user_id) || !is_string($photoset_id)) {
			PerlimpinpinGalleryLogging::appendError('Invalid Flickr Web Album feed URL <code>'.$url.'</code>.');
			throw new PerlimpinpinGalleryFeedURLException($url);
		}

		$flickr_url = "https://www.flickr.com/photos/{$user_id}/albums/{$photoset_id}";

		$view_id = $this->getFolderView($url, $folder_params);

		// build URL to check if album has changed
		$feed_query = array(
			'method' => 'flickr.photosets.getInfo',
			'api_key' => $api_key,
			'user_id' => $user_id,
			'photoset_id' => $photoset_id,
			'format' => 'rest'
		);
		$feed_url = 'https://api.flickr.com/services/rest/?'.http_build_query($feed_query);

		// send request
		list($feed_data, $response_headers) = http_fetch_always($feed_url);
		if ($feed_data === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; cannot access Flickr API.');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}
		$simple_xml = simplexml_load_string($feed_data, 'SimpleXMLElement', LIBXML_NONET);
		if ($simple_xml === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; cannot parse response as XML.');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}
		$error = $simple_xml->err;
		if ($error !== null && $error) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; query to Flickr API fails with code <code>'.htmlspecialchars((string) $error['code']).'</code> and message: <em>'.htmlspecialchars((string) $error['msg']).'</em>');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}

		// check if album has been updated and skip scanning images unless album has changed
		$last_modified = null;
		if (isset($simple_xml->photoset)) {
			$attrs = $simple_xml->photoset->attributes();
			$last_modified = gmdate('Y-m-d H:i:s', (int) $attrs['date_update']);
		}
		if (!isset($view_id) || $last_modified != $folder_params->time) {  // update folder data
			$folder_params->time = $last_modified;
			$folder_params->id = $this->replaceFolder($url, $folder_params);  // clears related image data as a side effect
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$flickr_url.'" target="_blank">Flickr web album</a> XML has been updated.');
		} else {
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$flickr_url.'" target="_blank">Flickr web album</a> XML has not changed.');
			return $view_id;
		}

		// build URL to fetch list of photos in (updated) album
		$feed_query = array(
			'method' => 'flickr.photosets.getPhotos',
			'api_key' => $api_key,
			'user_id' => $user_id,
			'photoset_id' => $photoset_id,
			'extras' => 'last_update,o_dims,url_o,description',
			'format' => 'rest'
		);
		$feed_url = 'https://api.flickr.com/services/rest/?'.http_build_query($feed_query);

		// send request
		PerlimpinpinGalleryLogging::appendStatus('Retrieving <a href="'.$flickr_url.'" target="_blank">Flickr web album</a>.');
		list($feed_data, $response_headers) = http_fetch_always($feed_url);
		if ($feed_data === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album photos with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; HTTP request failed.');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}
		$simple_xml = simplexml_load_string($feed_data, 'SimpleXMLElement', LIBXML_NONET);
		if ($simple_xml === false) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album photos with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; cannot parse response as XML.');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}
		$error = $simple_xml->err;
		if ($error !== null && $error) {
			PerlimpinpinGalleryLogging::appendError('Unable to retrieve Flickr Web Album photos with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code>; query to Flickr API fails with code <code>'.htmlspecialchars((string) $error['code']).'</code> and message: <em>'.htmlspecialchars((string) $error['msg']).'</em>');
			throw new PerlimpinpinGalleryXMLFeedException($url);
		}

		// parse XML response
		$entries = array();
		$captions = array();
		if (isset($simple_xml->photoset) && isset($simple_xml->photoset->photo)) {
			foreach ($simple_xml->photoset->photo as $photo) {  // enumerate album entries with XPath "/photoset/photo"
				$attrs = $photo->attributes();
				$id = (int) $attrs['id'];
				$image_url = (string) $attrs['url_o'];
				/** @var int<1,max> */
				$width = (int) $attrs['width_o'];
				/** @var int<1,max> */
				$height = (int) $attrs['height_o'];
				$last_modified = gmdate('Y-m-d H:i:s', (int) $attrs['lastupdate']);  // spellchecker: disable-line
				$title = (string) $attrs['title'];
				$description = (string) $photo->description;

				if (empty($image_url)) {
					PerlimpinpinGalleryLogging::appendError('The photo with ID <code>'.$id.'</code> in the Flickr Web Album with user ID <code>'.htmlspecialchars($user_id).'</code> and photo set ID <code>'.htmlspecialchars($photoset_id).'</code> has no URL. Do you have the right permissions in Flickr to access this image (from outside of Flickr)?');
					throw new PerlimpinpinGalleryXMLFeedException($url);
				}

				// dimensions required for Flickr Web Album previews and thumbnails
				$gallery_preview_width = $this->config->gallery->preview_width ?? 100;
				$gallery_preview_height = $this->config->gallery->preview_height ?? 100;
				$gallery_thumb_width = $this->config->gallery->thumb_width ?? 100;
				$gallery_thumb_height = $this->config->gallery->thumb_height ?? 100;

				$preview_retina_scale = $this->config->gallery->preview_retina_scale;
				/** @var int<1,max> */
				$preview_retina_scaled_width = (int) ($preview_retina_scale * $gallery_preview_width);
				/** @var int<1,max> */
				$preview_retina_scaled_height = (int) ($preview_retina_scale * $gallery_preview_height);

				// try to locate best-matching preview image size for retina display
				list($retina_url, $retina_width, $retina_height) = self::matchPresetSize(
					$attrs, $image_url, $width, $height,
					$preview_retina_scaled_width, $preview_retina_scaled_height
				);

				// try to locate best-matching preview image size
				list($preview_url, $preview_width, $preview_height) = self::matchPresetSize(
					$attrs, $image_url, $width, $height,
					$gallery_preview_width, $gallery_preview_height
				);

				// try to find best-matching thumbnail image size
				list($thumb_url, $thumb_width, $thumb_height) = self::matchPresetSize(
					$attrs, $image_url, $width, $height,
					$gallery_thumb_width, $gallery_thumb_height
				);

				// insert image data
				$image_id = PerlimpinpinGalleryDatabase::insertSingleUnique(
					// spellchecker:disable
					'#__perlimpinpingallery_image',
					array('fileurl'),
					array(
						'folderid',
						'fileurl',
						'filename',
						'filetime',
						'filesize',
						'width',
						'height'
					),
					array(
						$folder_params->id,
						$image_url,
						basename($image_url),
						$last_modified,
						0,  // information not available for Flickr albums
						$width,
						$height
					),
					'imageid'
					// spellchecker:enable
				);

				$entries[] = array(
					$image_id,
					$thumb_url,
					$thumb_width,
					$thumb_height,
					$preview_url,
					$preview_width,
					$preview_height,
					$retina_url,
					$retina_width,
					$retina_height
				);

				if (!empty($title) || !empty($description)) {
					$captions[] = new PerlimpinpinGalleryCaption($image_id, $title, $description);
				}
			}
		}

		// update folder view data
		$view_id = $this->replaceView($folder_params->id);  // clears all entries related to the folder as a side effect

		if (!empty($entries)) {
			// insert image data
			PerlimpinpinGalleryDatabase::insertBatch(
				// spellchecker:disable
				'#__perlimpinpingallery_imageview',
				array('imageid','viewid'),
				array(
					'imageid',
					'thumb_fileurl',
					'thumb_width',
					'thumb_height',
					'preview_fileurl',
					'preview_width',
					'preview_height',
					'retina_fileurl',
					'retina_width',
					'retina_height'
				),
				$entries,
				array('imageid'),
				array('viewid' => $view_id)
				// spellchecker:enable
			);
		}

		// update caption data
		if (!empty($captions)) {
			$this->populateCaptions($folder_params->id, $captions);
		}

		return $view_id;
	}

	/**
	* Finds the best preset size for the given image dimensions.
	* @param SimpleXMLElement $attrs The XML attributes of the image.
	* @param string $image_url The URL of the image.
	* @param int<1,max> $image_width The width of the image.
	* @param int<1,max> $image_height The height of the image.
	* @param int<1,max> $expected_width The expected width for the preset size.
	* @param int<1,max> $expected_height The expected height for the preset size.
	* @return array{string,int<1,max>,int<1,max>} The URL, width, and height of the matched preset size.
	*/
	private static function matchPresetSize(SimpleXMLElement $attrs, string $image_url, int $image_width, int $image_height, int $expected_width, int $expected_height): array {
		/** @var array<int,string> */
		static $sizes = array(
			100 => '_t',
			240 => '_m',
			320 => '_n',
			500 => '',
			640 => '_z',
			800 => '_c',
			1024 => '_b',
			1600 => '_h',
			2048 => '_k'
		);

		$photo_id = (string) $attrs['id'];
		$secret = (string) $attrs['secret'];
		$farm_id = (string) $attrs['farm'];
		$server_id = (string) $attrs['server'];

		// try to locate best-matching preview image size for retina display
		$url = $image_url;
		$width = $image_width;
		$height = $image_height;
		foreach ($sizes as $size => $key) {
			if ($size >= $expected_width && $size >= $expected_height) {
				$url = "https://farm{$farm_id}.staticflickr.com/{$server_id}/{$photo_id}_{$secret}{$key}.jpg";
				list($width, $height) = image_scale_dimensions($image_width, $image_height, $size, $size);
				break;
			}
		}
		return array($url, $width, $height);
	}

	/** @param list<PerlimpinpinGalleryCaption> $captions */
	private function populateCaptions(int $folder_id, array $captions): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$queries = array();

		// force type to prevent SQL injection
		$folder_id = (int)$folder_id;

		// invalidate existing labels data
		$queries[] =
			'DELETE c'.PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_caption').' AS c'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				'ON c.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').PHP_EOL.  // spellchecker: disable-line
			'WHERE'.PHP_EOL.
				'i.'.$db->quoteName('folderid').' = '.$folder_id  // spellchecker: disable-line
			;

		// fetch language and country database identifier
		$lang = Factory::getApplication()->getLanguage();
		$tag = $lang->getTag();  // use site default language
		list($language, $country) = explode('-', $tag);
		$lang_id = (int)PerlimpinpinGalleryDatabase::getLanguageId($language);
		$country_id = (int)PerlimpinpinGalleryDatabase::getCountryId($country);
		if (!$lang_id || !$country_id) {  // language does not exist
			return;
		}

		$rows = array();
		foreach ($captions as $index => $caption) {
			// insert new labels data
			$row = PerlimpinpinGalleryDatabase::quoteValues(
				array(
					$caption->image_id,
					$lang_id,
					$country_id,
					$index,
					$caption->title,
					$caption->description
				)
			);
			$rows[] = '('.implode(',',$row).')';
		}

		// add captions
		$queries[] =
			// spellchecker:disable
			'INSERT INTO '.$db->quoteName('#__perlimpinpingallery_caption').' ('.
				$db->quoteName('imageid').','.
				$db->quoteName('langid').','.
				$db->quoteName('countryid').','.
				$db->quoteName('ordnum').','.
				$db->quoteName('title').','.
				$db->quoteName('summary').
			')'.PHP_EOL.
			'VALUES '.implode(',',$rows)
			// spellchecker:enable
		;
		PerlimpinpinGalleryDatabase::executeAll($queries);
	}
}

class PerlimpinpinGalleryPicasaGallery extends PerlimpinpinGalleryAtomFeedGallery {
	/**
	* Generates an image gallery whose images come from Picasa Web Albums.
	* @see http://picasaweb.google.com
	* @param string $url The Picasa album RSS feed URL.
	*/
	public function populate(string $url, PerlimpinpinGalleryFolderParameters $folder_params): ?int {
		// parse album feed URL
		$url_parts = parse_url($url);

		// extract Picasa user identifier and album identifier from feed URL
		$regex = '"^/data/feed/(?:api|base)/user/([^/?#]+)/albumid/([^/?#]+)"';  // spellchecker: disable-line
		$match = array();
		if (!isset($url_parts['path']) || !preg_match($regex, $url_parts['path'], $match)) {
			throw new PerlimpinpinGalleryFeedURLException($url);
		}
		$user_id = $match[1];
		$album_id = $match[2];

		$view_id = $this->getFolderView($url, $folder_params);

		// extract feed URL parameters (including authorization key if any)
		$url_query = array();
		if (isset($url_parts['query'])) {
			parse_str($url_parts['query'], $url_query);
		}

		// define fixed thumbnail sizes provided by Picasa
		$sizes_cropped = array(32, 48, 64, 72, 104, 144, 150, 160);
		$sizes_uncropped = array_merge($sizes_cropped, array(94, 110, 128, 200, 220, 288, 320, 400, 512, 576, 640, 720, 800, 912, 1024, 1152, 1280, 1440, 1600));
		sort($sizes_uncropped);

		// set preferred width and height
		$pref_width = max(100, $this->config->gallery->preview_width);
		$pref_height = max(100, $this->config->gallery->preview_height);

		// choose cropped vs. uncropped
		if ($this->config->gallery->preview_crop) {
			$sizes = $sizes_cropped;
			$crop = 'c';
		} else {
			$sizes = $sizes_uncropped;
			$crop = 'u';
		}

		// get thumbnail size(s) that best match(es) expected preview image dimensions
		$min_dim = min($pref_width, $pref_height);  // smaller dimension
		$min_size = $sizes[0];
		for ($k = 0; $k < count($sizes) && $min_dim >= $sizes[$k]; $k++) {  // smaller than both width and height
			$min_size = $sizes[$k];
		}
		$preferred = array($min_size);
		$max_dim = max($pref_width, $pref_height);  // larger dimension
		for ($k = 0; $k < count($sizes) && $max_dim >= $sizes[$k]; $k++) {
			$preferred[] = $sizes[$k];
		}
		sort($preferred, SORT_REGULAR);
		$preferred = array_unique($preferred, SORT_REGULAR);

		// build URL query string to fetch list of photos in album
		$feed_query = array(
			'v' => '2.0',  // use Google Data Protocol v2.0
			// 'prettyprint' => 'true',  // for debugging purposes only
			'kind' => 'photo',
			'thumbsize' => implode($crop.',', $preferred).$crop,  // preferred thumb sizes  // spellchecker: disable-line
			'fields' => 'id,updated,entry(id,updated,media:group)'  // fetch only the listed XML elements
		);
		if ($this->config->gallery->maxcount > 0) {  // spellchecker: disable-line
			$feed_query['max-results'] = $this->config->gallery->maxcount;  // spellchecker: disable-line
		}
		if (isset($url_query['authkey'])) {  // pass on authorization key  // spellchecker: disable-line
			$feed_query['authkey'] = $url_query['authkey'];  // spellchecker: disable-line
		}

		// build URL to fetch list of photos in album
		$uri = Uri::getInstance();
		$scheme = $uri->isSSL() ? 'https:' : 'http:';
		$feed_url = $scheme.'//picasaweb.google.com/data/feed/api/user/'.$user_id.'/albumid/'.$album_id.'?'.http_build_query($feed_query, '', '&');  // spellchecker: disable-line

		// send request
		if (($simple_xml = $this->requestFolder($feed_url, $folder_params, $url, $view_id)) === false) {  // has not changed
			return $view_id;
		}

		// parse XML response
		$entries = array();
		foreach ($simple_xml->entry as $entry) {  // enumerate album entries with XPath "/feed/entry"
			$time = $entry->updated;

			$media = $entry->children('http://search.yahoo.com/mrss/');  // children with namespace "media"
			$mediagroup = $media->group;

			// get image title and description
			$title = (string) $mediagroup->title;  // TODO: image title currently unused
			$summary = (string) $mediagroup->description;  // TODO: image summary currently unused

			// get image URL
			$attrs = $mediagroup->content->attributes();
			$image_url = (string) $attrs['url'];  // <media:content url='...' height='...' width='...' type='image/jpeg' medium='image' />
			$width = (int) $attrs['width'];
			$height = (int) $attrs['height'];

			// get preview image URL
			$thumb_url = null;
			$thumb_width = 0;
			$thumb_height = 0;
			foreach ($mediagroup->thumbnail as $thumbnail) {
				$attrs = $thumbnail->attributes();
				$cur_width = (int) $attrs['width'];
				$cur_height = (int) $attrs['height'];

				// update thumbnail to use if it fits in image bounds
				if ($pref_width >= $cur_width && $pref_height >= $cur_height && ($cur_width > $thumb_width || $cur_height > $thumb_height)) {
					$thumb_url = (string) $attrs['url'];  // <media:thumbnail url='...' height='...' width='...' />
					$thumb_width = $cur_width;
					$thumb_height = $cur_height;
				}
			}

			// insert image data
			$image_id = PerlimpinpinGalleryDatabase::insertSingleUnique(
				// spellchecker:disable
				'#__perlimpinpingallery_image',
				array('fileurl'),
				array(
					'folderid',
					'fileurl',
					'filename',
					'filetime',
					'filesize',
					'width',
					'height'
				),
				array(
					$folder_params->id,
					$image_url,
					basename($image_url),
					$time,
					0,  // information not available for Picasa albums
					$width,
					$height
				),
				'imageid'
				// spellchecker:enable
			);

			$entries[] = array(
				$image_id,
				$thumb_url,
				$thumb_width,
				$thumb_height,
				$thumb_url,
				$thumb_width,
				$thumb_height,
				$thumb_url,
				$thumb_width,
				$thumb_height
			);
		}

		// update folder view data
		$view_id = $this->replaceView($folder_params->id);  // clears all entries related to the folder as a side effect

		// insert image data
		PerlimpinpinGalleryDatabase::insertBatch(
			// spellchecker:disable
			'#__perlimpinpingallery_imageview',
			array('imageid','viewid'),
			array(
				'imageid',
				'thumb_fileurl',
				'thumb_width',
				'thumb_height',
				'preview_fileurl',
				'preview_width',
				'preview_height',
				'retina_fileurl',
				'retina_width',
				'retina_height'
			),
			$entries,
			array('imageid'),
			array('viewid' => $view_id)
			// spellchecker:enable
		);

		return $view_id;
	}
}

/**
* A single image hosted on a remote server.
* The image is downloaded to a temporary file for metadata extraction. Properly assembled HTTP
* headers ensure the image is downloaded only if the remote file has been modified.
*/
class PerlimpinpinGalleryRemoteImage extends PerlimpinpinGalleryGalleryBase {
	public function populate(string $url, PerlimpinpinGalleryFolderParameters $folder_params): ?int {
		// update image data only if remote image has been modified
		list($image_data, $response_headers) = http_fetch_modified($url, $folder_params->time);
		$folder_params->time = isset($response_headers['Last-Modified']) ? $response_headers['Last-Modified'] : null;
		if ($image_data === true) {  // not modified since specified date
			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Remote image</a> not modified since <code>'.$folder_params->time.'</code>.');

			if ($view_id = $this->getView($folder_params->id)) {  // preview image is available for remote image
				return $view_id;
			}

			// preview image not available, retrieve image from remote server
			list($image_data, $response_headers) = http_fetch_always($url);
			if ($image_data === false) {  // unexpected response or retrieval failure
				throw new PerlimpinpinGalleryRemoteException($url);
			}

			PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Remote image</a> retrieved again as gallery parameters had changed.');
		} elseif ($image_data === false) {  // retrieval failure
			throw new PerlimpinpinGalleryRemoteException($url);
		}

		// update folder entry with last modified date
		PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Remote image</a> was last changed on <code>'.$folder_params->time.'</code>.');
		$folder_id = $this->insertFolder($url, $folder_params);

		$metadata = null;
		$file_size = 0;
		$width = null;
		$height = null;

		// create temporary image file and extract metadata
		/** @var string */
		$cache_path = Factory::getApplication()->get('cache_path', JPATH_CACHE);
		if ($image_path = tempnam($cache_path, 'perlimpinpingallery')) {
			if (file_put_contents($image_path, $image_data)) {
				PerlimpinpinGalleryLogging::appendStatus('Image data has been saved to temporary file <code>'.$image_path.'</code>.');

				// extract image metadata from file
				$metadata = new PerlimpinpinGalleryImageMetadata($image_path, $this->config->service->metadata_filter);

				// image file size and dimensions
				$file_size = fsx::filesize($image_path);
				$image_dims = self::getImageSize($image_path);
				if (isset($image_dims['mime'])) {
					$width = $image_dims[0];
					$height = $image_dims[1];
					PerlimpinpinGalleryLogging::appendStatus('<a href="'.$url.'">Remote image</a> has MIME type '.$image_dims['mime'].' and dimensions '.$width.'x'.$height.'.');
				} else {
					throw new PerlimpinpinGalleryImageFormatException($url);
				}
			}
			unlink($image_path);  // "tempnam", if succeeds, always creates the file
		}

		// insert image data into database
		$image_id = PerlimpinpinGalleryDatabase::replaceSingle(  // deletes rows related via foreign key constraints
			'#__perlimpinpingallery_image',
			array('fileurl' => $url),  // spellchecker: disable-line
			array('folderid','fileurl','filename','filetime','filesize','width','height'),  // spellchecker: disable-line
			array($folder_id, $url, basename($url), $folder_params->time, $file_size, $width, $height)
		);

		if (isset($metadata)) {
			$metadata->inject($image_id);
		}

		$view_id = $this->insertView($folder_id);
		// insert image view
		PerlimpinpinGalleryDatabase::insertSingleUnique(
			// spellchecker:disable
			'#__perlimpinpingallery_imageview',
			array('imageid','viewid'),
			array(
				'imageid','viewid',
				'preview_fileurl','preview_filetime','preview_width','preview_height'
			),
			array(
				$image_id, $view_id,
				$url, $folder_params->time, $width, $height
			)
			// spellchecker:enable
		);

		return $view_id;
	}
}

/**
* Exposes the sigplus public services.
*/
class PerlimpinpinGalleryCore {
	/** @var array<string,array<int,array<string,mixed>>> Photos with coordinates, per gallery identifier. */
	private $map_photos = array();

	/**
	* Global service configuration.
	* @var PerlimpinpinGalleryServiceParameters
	*/
	private $config;
	/**
	* Stack of local gallery configurations.
	* @var PerlimpinpinGalleryParameterStack
	*/
	private $param_stack;
	/**
	* Filter to keep whitelisted HTML tags and attributes in caption text but discard others.
	* @var \Joomla\CMS\Filter\InputFilter
	*/
	private $caption_filter;

	public function __construct(PerlimpinpinGalleryConfigurationParameters $config) {
		// set global service parameters
		PerlimpinpinGalleryLogging::appendCodeBlock('Service parameters are:', (string) json_encode($config->service, JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR));
		$this->config = $config->service;
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->debug = $this->config->debug_client && $this->config->debugVisible();  // uncompressed scripts only for those who may debug

		// set default parameters for image galleries
		PerlimpinpinGalleryLogging::appendCodeBlock('Default gallery parameters are:', (string) json_encode($config->gallery, JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR));
		$this->param_stack = new PerlimpinpinGalleryParameterStack($config->gallery);

		$this->caption_filter = new InputFilter(
			array(
				'a','abbr','address','b','bdi','bdo','blockquote','br','caption','cite','code','col','colgroup','data',
				'dd','del','details','dfn','div','dl','dt','em','figcaption','figure','h1','h2','h3','h4','h5','h6',
				'hgroup','hr','i','ins','kbd','li','mark','ol','p','pre','q','rp','rt','ruby','s','samp','small',
				'span','strong','sub','summary','sup','table','tbody','td','tfoot','th','thead','tr','u','ul','var',
				'wbr'
			),
			array(
				'aria-hidden','class','colspan','dir','download','hidden','href','hreflang','id','lang','rel','role',
				'rowspan','spellcheck','tabindex','target','title'
			)
		);
	}

	public function diagnosticVisible(): bool {
		return $this->config->diagnosticVisible();
	}

	public function verbosityLevel(): string {
		return $this->config->debugVisible() ? $this->config->debug_server : 'none';  // visitors see no error message when debugging is reserved to administrators
	}

	/**
	* Maps an image folder to a full file system path.
	* @param string $entry A simple directory entry (file or folder).
	*/
	private function getImageGalleryPath(string $entry): string {
		$root = $this->config->base_folder;
		if (!is_absolute_path($this->config->base_folder)) {
			$root = JPATH_ROOT.DIRECTORY_SEPARATOR.$root;
		}
		if ($entry) {
			return $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $entry);  // replace '/' with platform-specific directory separator
		} else {
			return $root;
		}
	}

	/**
	* Refuses a local gallery source that lies outside the site folder and outside the configured base folder
	* (for instance "../../private" or an absolute path elsewhere on the server). A source that does not exist is left to the usual error handling.
	* @param string $source Full path of the gallery folder, file or wildcard pattern.
	* @param string $image_source Source as written in the gallery tag, used in the error message.
	*/
	private function requireSourceInsideSite(string $source, string $image_source): void {
		$probe = (strpos($source, '*') !== false || strpos($source, '?') !== false) ? dirname($source) : $source;
		$real = realpath($probe);
		if ($real === false) {
			return;
		}
		foreach (array(JPATH_ROOT, $this->config->base_folder) as $root) {
			$root_real = realpath(is_absolute_path($root) ? $root : JPATH_ROOT.DIRECTORY_SEPARATOR.$root);
			if ($root_real !== false && is_inside_folder($real, $root_real)) {
				return;
			}
		}
		throw new PerlimpinpinGalleryImageSourceException($image_source);
	}

	/**
	* Names of the subfolders of a gallery folder that hold images or videos, sorted by name (descending with a descending sort order).
	* Folders that hold generated thumbnails, previews or full-size images, and hidden folders are skipped.
	* @param string $image_source Gallery folder relative to the base folder.
	* @return list<string>
	*/
	public function getSubfolders(string $image_source): array {
		$params = $this->param_stack->top();

		$path = $this->getImageGalleryPath(trim($image_source, '/\\'));
		if (!is_dir($path)) {
			return array();
		}
		$entries = scandir($path);
		if ($entries === false) {
			return array();
		}

		$names = array();
		foreach ($entries as $entry) {
			if ($this->isSkippedFolder($entry) || !is_dir($path.DIRECTORY_SEPARATOR.$entry)) {
				continue;
			}
			if ($this->folderHoldsImages($path.DIRECTORY_SEPARATOR.$entry, (int) $params->depth)) {
				$names[] = $entry;
			}
		}
		natcasesort($names);
		$names = array_values($names);
		if ($params->sort_order == PERLIMPINPINGALLERY_SORT_DESCENDING) {
			$names = array_reverse($names);
		}
		return $names;
	}

	/**
	* Number of images (videos are not counted) in a subfolder of a gallery folder, within the recursion depth of the gallery (-1 for no limit).
	* @param string $image_source Subfolder relative to the base folder.
	*/
	public function countFolderImages(string $image_source): int {
		$params = $this->param_stack->top();
		$path = $this->getImageGalleryPath(trim($image_source, '/\\'));
		return is_dir($path) ? $this->countImagesIn($path, (int) $params->depth) : 0;
	}

	private function countImagesIn(string $dir, int $depth): int {
		$entries = scandir($dir);
		if ($entries === false) {
			return 0;
		}
		$count = 0;
		foreach ($entries as $entry) {
			if ($this->isSkippedFolder($entry)) {
				continue;
			}
			$path = $dir.DIRECTORY_SEPARATOR.$entry;
			if (is_file($path)) {
				if (PerlimpinpinGalleryMediaTypes::isImageFile($entry)) {
					$count++;
				}
			} elseif ($depth != 0 && is_dir($path)) {
				$count += $this->countImagesIn($path, $depth > 0 ? $depth - 1 : $depth);
			}
		}
		return $count;
	}

	/**
	* True for folder names that are never a gallery: special entries, hidden folders and folders of generated images.
	*/
	private function isSkippedFolder(string $name): bool {
		if ($name === '' || $name[0] === '.') {
			return true;
		}
		foreach (array($this->config->folder_thumb, $this->config->folder_preview, $this->config->folder_fullsize) as $generated) {
			if (is_string($generated) && $generated !== '' && $name === $generated) {
				return true;
			}
		}
		return false;
	}

	/**
	* True if a folder holds an image or a video, or has a subfolder that does within the recursion depth (-1 for no limit).
	*/
	private function folderHoldsImages(string $dir, int $depth): bool {
		$entries = scandir($dir);
		if ($entries === false) {
			return false;
		}
		foreach ($entries as $entry) {
			if ($this->isSkippedFolder($entry)) {
				continue;
			}
			$path = $dir.DIRECTORY_SEPARATOR.$entry;
			if (is_file($path) && (PerlimpinpinGalleryMediaTypes::isImageFile($entry) || PerlimpinpinGalleryMediaTypes::isVideoFile($entry))) {
				return true;
			}
			if ($depth != 0 && is_dir($path) && $this->folderHoldsImages($path, $depth > 0 ? $depth - 1 : $depth)) {
				return true;
			}
		}
		return false;
	}

	/**
	* The full file system path to a high-resolution image version.
	* @param string $image_path An absolute path to an image file.
	*/
	private function getFullsizeImagePath(string $image_path): string {
		if (!$this->config->folder_fullsize) {
			return $image_path;
		}
		$full_size_path = dirname($image_path).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $this->config->folder_fullsize).DIRECTORY_SEPARATOR.basename($image_path);
		if (!is_file($full_size_path)) {
			return $image_path;
		}
		return $full_size_path;
	}

	private function getFilterExpression(PerlimpinpinGalleryFilter $filter): string {
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$expr = array();
		foreach ($filter->items as $item) {
			if ($item instanceof PerlimpinpinGalleryFilter && !$item->is_empty()) {
				// add filter sub-expression, e.g. "b or c" in "a and (b or c)"
				$expr[] = self::getFilterExpression($item);
			} elseif (is_string($item)) {
				// add a simple filter, e.g. "b" in "a and b and c"
				$expr[] = $db->quoteName('filename').' LIKE '.$db->quote(PerlimpinpinGalleryDatabase::sql_pattern($item));
			}
		}
		return '('.implode(' '.$filter->rel.' ', $expr).')';
	}

	/**
	* Replaces special characters in an identifier with their CSS character escape sequences.
	* @param string $id An HTML identifier.
	* @return string A valid CSS identifier string that can be used as `#id`.
	* @see https://mathiasbynens.be/notes/css-escapes
	*/
	private static function css_escape_special_chars(string $id): string {
		$result = preg_replace('/[-!"#$%&\'()*+,.\/:;<=>?@\[\\\\\]^`{|}~]/', '\\\\$0', $id);  // escape special characters like "+" to "\+"
		$id = $result ?? $id;
		$id = str_replace(array("\t","\n","\v","\f","\r"," "), array('\t','\n','\v','\f','\r','\ '), $id);  // escape whitespace like " " and linefeed to "\ " and "\n"
		$result = preg_replace('/^\d/', '\\\\3$0 ', $id);  // replace leading digit with Unicode code point and space, e.g. "1" becomes "\31 "
		$id = $result ?? $id;
		return $id;
	}

	private static function getFormattedSize(float $size): string {
		$units = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
		$power = $size > 0 ? (int) floor(log($size, 1000)) : 0;
		return number_format($size / pow(1000, $power), 2, '.', '') . ' ' . $units[$power];
	}

	/**
	* Get an image label with placeholder and default value substitutions.
	* @param string|false $file_name The file name of the image.
	*/
	private static function getSubstitutedLabel(?string $text, ?string $default, ?string $template, $file_name, int $index, int $total, int $file_size): ?string {
		// use default text if no text is explicitly given
		if (!isset($text) && isset($default)) {
			$text = $default;
		}

		// replace placeholders for file name, current image number and total image count with actual values in template
		if (isset($text) && isset($template)) {
			$name = $file_name !== false ? pathinfo($file_name, PATHINFO_FILENAME) : '';
			$text = str_replace(
				array('{$text}','{$name}','{$filename}','{$current}','{$total}','{$filesize}'),
				array($text, $name, $file_name !== false ? $file_name : '', (string) ($index+1), (string) $total, self::getFormattedSize($file_size)),
				$template
			);
		}

		return $text;
	}

	/**
	* Returns whether the label depends on server data not available on the client side.
	*/
	private static function isFileSizeRequired(?string $template): bool {
		// check if placeholders for server-dependent values are present in template string
		if (isset($template)) {
			return strpos($template, '{$filesize}') !== false;
		} else {
			return false;
		}
	}

	/**
	* Returns whether the label depends on server data not available on the client side.
	* @param bool $is_transformed_image True if a new image has been generated from the original
	* image on the server side (e.g. by means of watermarking).
	*/
	private static function isFileNameRequired(bool $is_transformed_image, ?string $template): bool {
		// check if placeholders for server-dependent values are present in template string
		if (isset($template) && $is_transformed_image) {
			return strpos($template, '{$file_name}') !== false;
		} else {
			return false;
		}
	}

	/**
	* Get an image label with placeholder and default substitutions as plain text with double quote escapes.
	* @phpstan-ignore method.unused
	*/
	private static function getLabel(?string $text, ?string $default, ?string $template, string $url, int $index, int $total, int $file_size): ?string {
		return self::getSubstitutedLabel($text, $default, $template, basename($url), $index, $total, $file_size);
	}

	/**
	* Ensures that a gallery identifier is unique across the page.
	* A gallery identifier is specified by the user or generated from a counter. Some extensions
	* may duplicate article content on the page (e.g. show a short article extract in a module
	* position), making an identifier no longer unique. This function adds an ordinal to prevent
	* conflicts when the same gallery would occur multiple times on the page, causing scripts
	* not to function properly.
	* @param ?string $gallery_id A preferred identifier, or `null` to have a new identifier generated.
	*/
	public function getUniqueGalleryId(?string $gallery_id = null): string {
		/** @var int */
		static $counter = 1000;
		/** @var array<string> */
		static $gallery_ids = array();

		if (empty($gallery_id) || in_array($gallery_id, $gallery_ids)) {  // look for identifier in script-lifetime container
			do {
				$counter++;
				$gid = 'sigplus_'.$counter;
			} while (in_array($gid, $gallery_ids));
			$gallery_id = $gid;
		}
		$gallery_ids[] = $gallery_id;
		return $gallery_id;
	}

	/**
	* CSS classes that align a gallery, or the text link that opens it, on the page (left, centre or right, with text wrap or clear).
	* The result starts with a space, or is empty when the alignment has no class.
	*/
	private function getAlignmentClasses(): string {
		$params = $this->param_stack->top();

		$style = '';
		switch ($params->alignment) {
			case 'left': case 'left-clear': case 'left-float': $style .= ' sigplus-left'; break;
			case 'center': $style .= ' sigplus-center'; break;
			case 'right': case 'right-clear': case 'right-float': $style .= ' sigplus-right'; break;
		}
		switch ($params->alignment) {
			case 'left': case 'left-float': case 'right': case 'right-float': $style .= ' sigplus-float'; break;
			case 'left-clear': case 'right-clear': $style .= ' sigplus-clear'; break;
		}
		return $style;
	}

	private function getGalleryStyle(): string {
		$params = $this->param_stack->top();

		$style = 'sigplus-gallery';

		// add custom class annotation
		if ($params->classname) {
			$style .= ' '.$params->classname;
		}

		if ($params->layout == 'hidden') {
			$style .= ' sigplus-hidden';
		}
		$style .= $this->getAlignmentClasses();

		if (isset($params->lightbox)) {
			$instance = PerlimpinpinGalleryEngineServices::instance();
			$lightbox = $instance->getLightboxEngine($params->lightbox);
			$style .= ' sigplus-lightbox-'.$lightbox->getIdentifier();
		} else {
			$style .= ' sigplus-lightbox-none';
		}

		return $style;
	}

	/**
	* Transforms a file system path into a URL.
	* @param bool $make_absolute Build absolute URL address with scheme, host and port.
	* @return string|false The URL corresponding to the given file system path, or `false` on failure.
	*/
	public function makeURL(string $url, bool $make_absolute = false) {
		if (is_absolute_path($url)) {
			if (strpos($url, JPATH_ROOT.DIRECTORY_SEPARATOR) === 0) {  // file is inside Joomla root folder (including cache or media cache folder)
				$path = substr($url, strlen(JPATH_ROOT.DIRECTORY_SEPARATOR));
				$url = Uri::base(true).'/'.path_url_encode($path);
			} elseif (strpos($url, $this->config->base_folder.DIRECTORY_SEPARATOR) === 0) {  // file is inside base folder
				$path = substr($url, strlen($this->config->base_folder.DIRECTORY_SEPARATOR));
				$url = $this->config->base_url.'/'.path_url_encode($path);
			} else {
				return false;
			}

			// transform relative URLs into absolute URLs if necessary
			if ($make_absolute && strpos($url, Uri::base(true).'/') === 0) {
				$url = Uri::base(false).substr($url, strlen(Uri::base(true)) + 1);
			}
		}
		return $url;
	}

	private function getDownloadAuthorization(): bool {
		$params = $this->param_stack->top();

		$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
		if (isset($params->download) && in_array($params->download, $user->getAuthorisedViewLevels())) {  // check if user is authorized to download image
			return true;
		} else {
			return false;  // access forbidden to user
		}
	}

	/**
	* Image download URL.
	* @return ?string
	*/
	private function getImageDownloadUrl(int $image_id): ?string {
		if (!$this->getDownloadAuthorization()) {
			return null;
		}

		$uri = clone Uri::getInstance();  // URL of current page
		$uri->setVar('sigplus', (string) $image_id);  // add query parameter "sigplus"
		return $uri->toString();
	}

	private static function getApplicationInput(): object {
		$app = Factory::getApplication();
		if (defined('JVERSION')) {
			if (version_compare(JVERSION, '5.0', '<')) {
				return $app->input;  // @phpstan-ignore property.notFound, return.type
			}
		}
		return $app->getInput();
	}

	/**
	* Full source specification (folder path or URL) of a gallery, for a download request.
	* A source with a wildcard stands for the folder that holds the matching files.
	*/
	private function getDownloadSource(string $image_source): string {
		// translate image source into full source specification
		if (is_url_http($image_source) || is_absolute_path($image_source)) {
			$source = $image_source;
		} else {
			$source = $this->getImageGalleryPath(trim($image_source, '/\\'));  // remove leading and trailing slash and backslash
		}

		if (!is_url_http($source)) {
			$this->requireSourceInsideSite($source, $image_source);
		}

		// test if source contains wildcard character
		if (strpos($source, '*') !== false) {  // contains wildcard character
			// remove file name component of path
			$source = dirname($source);
		}
		return $source;
	}

	/**
	* Identifies the gallery whose ZIP archive is requested: several galleries may share a page.
	*/
	private static function getZipToken(string $image_source): string {
		return substr(md5($image_source), 0, 16);
	}

	/**
	* Whether a gallery source can be offered as a ZIP archive: a folder of the site, without wildcard or placeholder.
	*/
	private static function isZipSource(string $image_source): bool {
		return $image_source !== '' && !is_url_http($image_source) && !is_absolute_path($image_source)
			&& strpbrk($image_source, '*?') === false && strpos($image_source, '{$') === false;
	}

	/** @var string Why the ZIP links of the last gallery are not (all) offered (shown to administrators only). */
	private $zip_diagnostic = '';

	/**
	* Addresses of the ZIP archives of the gallery that the current visitor may download.
	* @param array<PerlimpinpinGalleryGalleryImage> $images Images of the gallery.
	* @return array<string,string> Address of each archive kind (`original`, `web`, `avif`), empty if none is offered.
	*/
	private static function getZipOptions(PerlimpinpinGalleryGalleryParameters $params): array {
		if (empty($params->download_zip)) {
			return array();
		}
		return !empty($params->zip_images) ? $params->zip_images : $params->download_zip;
	}

	private function getZipDownloadUrls(string $image_source, array $images): array {
		$this->zip_diagnostic = '';
		$params = $this->param_stack->top();
		$zip_options = self::getZipOptions($params);
		if (empty($zip_options)) {
			return array();
		}
		if (!PerlimpinpinGalleryZip::isAvailable()) {
			$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_EXTENSION');
			return array();
		}
		if (!self::isZipSource($image_source)) {
			$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_SOURCE');
			return array();
		}
		if (!$this->getDownloadAuthorization()) {
			$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_ACCESS');
			return array();
		}
		if (count($images) === 0) {
			$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_EMPTY');
			return array();
		}
		if (count($images) > PERLIMPINPINGALLERY_ZIP_MAX_FILES) {
			$this->zip_diagnostic = sprintf(Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_COUNT'), count($images), PERLIMPINPINGALLERY_ZIP_MAX_FILES);
			return array();
		}
		$bytes = 0;
		foreach ($images as $image) {
			$bytes += (int) $image->file_size;
		}

		$links = array();
		foreach ($zip_options as $option) {
			if (in_array($option, array('original', 'original-wm', 'popup'), true)) {  // full-size images
				if ($option === 'original-wm' && !isset($params->watermark_position)) {
					$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_WATERMARK');
					continue;
				}
				if ($bytes > PERLIMPINPINGALLERY_ZIP_MAX_BYTES) {
					$this->zip_diagnostic = sprintf(Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_SIZE'), (int) round($bytes / 1048576), (int) round(PERLIMPINPINGALLERY_ZIP_MAX_BYTES / 1048576));
					continue;
				}
			} elseif ($option === 'preview') {
				// previews without watermark: nothing to check
			} else {  // reduced images with watermark
				if (!isset($params->watermark_position)) {
					$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_WATERMARK');
					continue;
				}
				if ($option === 'avif' && !is_image_format_supported('avif', (string) ($this->config->library_image ?? 'default'))) {
					$this->zip_diagnostic = Text::_('PERLIMPINPINGALLERY_DIAG_ZIP_AVIF');
					continue;
				}
			}
			$uri = clone Uri::getInstance();  // URL of current page
			$uri->setVar('sigplus_zip', self::getZipToken($image_source));
			if ($option === 'original') {
				$uri->delVar('sigplus_zipo');
			} else {
				$uri->setVar('sigplus_zipo', $option);
			}
			$links[$option] = $uri->toString();
		}
		return $links;
	}

	/**
	* Sends the ZIP archive with the given files, then removes it.
	* @param array<string,string> $entries Path of each file, name in the archive.
	*/
	private function sendZip(array $entries, string $source, string $option = 'original'): bool {
		/** @var string */
		$go = self::getApplicationInput()->getCmd('sigplus_zipgo', '');  // @phpstan-ignore method.notFound
		if ($go === '') {
			return $this->sendZipStarter();  // the archive is downloaded in a hidden frame, and the visitor goes back to the page of the site
		}
		$temp = PerlimpinpinGalleryZip::create($entries);  // throws if too many or too large

		if (headers_sent($header_file, $header_line)) {
			@unlink($temp);
			PerlimpinpinGalleryLogging::appendStatus('Unable to make browser download the ZIP archive, HTTP headers have already been sent in file "'.$header_file.'" line '.$header_line.'.');
			throw new PerlimpinpinGalleryImageDownloadHeadersSentException($source);
		}

		// discard internal buffer content used for output buffering
		while (ob_get_level() !== 0) {
			ob_end_clean();
		}
		ignore_user_abort(true);  // delete the temporary file even if the visitor stops the download

		$name = PerlimpinpinGalleryZip::downloadName($source, $option);
		setcookie('sigplus_zip_started', $go, array('expires' => time() + 300, 'path' => '/', 'samesite' => 'Lax'));  // tells the page that the download has started
		header('Content-Description: File Transfer');
		header('Content-Type: application/zip');
		header('Content-Transfer-Encoding: binary');
		header('Expires: 0');
		header('Cache-Control: must-revalidate');
		header('Pragma: public');
		header('Content-Length: '.filesize($temp));
		header('Content-Disposition: attachment; filename="'.preg_replace('/[^A-Za-z0-9._ ()+,@-]/', '_', $name).'"; filename*=UTF-8\'\''.rawurlencode($name));
		flush();
		readfile($temp);
		@unlink($temp);
		return true;
	}

	/**
	* Shows a small page that reloads itself while the images of a ZIP archive are being prepared.
	*/
	private function sendZipProgress(int $ready, int $total): bool {
		while (ob_get_level() !== 0) {
			ob_end_clean();
		}
		$url = htmlspecialchars((string) Uri::getInstance()->toString(), ENT_QUOTES, 'UTF-8');
		$message = htmlspecialchars(sprintf(Text::_('PERLIMPINPINGALLERY_ZIP_PREPARING'), $ready, $total), ENT_QUOTES, 'UTF-8');
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
		$js_url = json_encode((string) Uri::getInstance()->toString(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		print '<!DOCTYPE html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="1;url='.$url.'"><title>Perlimpinpin Gallery</title></head>'
			.'<body style="font-family:sans-serif;margin:2em"><p>'.$message.'</p><p><progress max="'.max(1, $total).'" value="'.$ready.'" style="width:20em"></progress></p>'
			.'<p><a href="'.$url.'">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_ZIP_PREPARING_LINK'), ENT_QUOTES, 'UTF-8').'</a></p>'
			.'<script>setTimeout(function(){location.replace('.$js_url.');},700);</script></body></html>';
		return true;
	}

	/**
	* Page shown when the archive is ready: the download starts in a hidden frame, then the visitor is taken back to the page of the gallery.
	*/
	private function sendZipStarter(): bool {
		while (ob_get_level() !== 0) {
			ob_end_clean();
		}
		$go = bin2hex(random_bytes(6));
		$download = clone Uri::getInstance();
		$download->setVar('sigplus_zipgo', $go);
		$back = clone Uri::getInstance();
		foreach (array('sigplus_zip', 'sigplus_zipo', 'sigplus_zipgo') as $name) {
			$back->delVar($name);
		}
		$download_url = htmlspecialchars((string) $download->toString(), ENT_QUOTES, 'UTF-8');
		$back_url = htmlspecialchars((string) $back->toString(), ENT_QUOTES, 'UTF-8');
		$js_back = json_encode((string) $back->toString(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$js_go = json_encode($go, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$js_dl = json_encode((string) $download->toString(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		header('Content-Type: text/html; charset=utf-8');
		header('Cache-Control: no-store');
		print '<!DOCTYPE html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="180;url='.$back_url.'"><title>Perlimpinpin Gallery</title></head>'
			.'<body style="font-family:sans-serif;margin:2em"><p>'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_ZIP_STARTING'), ENT_QUOTES, 'UTF-8').'</p>'
			.'<p><a href="'.$download_url.'">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_ZIP_STARTING_LINK'), ENT_QUOTES, 'UTF-8').'</a> &middot; <a href="'.$back_url.'">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_ZIP_STARTING_BACK'), ENT_QUOTES, 'UTF-8').'</a></p>'
			.'<script>(function(){var go='.$js_go.',back='.$js_back.',n=0;var f=document.createElement("iframe");f.style.display="none";f.title="ZIP";f.src='.$js_dl.';document.body.appendChild(f);var t=setInterval(function(){n++;if(document.cookie.indexOf("sigplus_zip_started="+go)!==-1||n>80){clearInterval(t);document.cookie="sigplus_zip_started=;path=/;max-age=0";setTimeout(function(){location.replace(back);},800);}},300);})();</script></body></html>';
		return true;
	}

	/**
	* Sends all the images of a gallery as one ZIP archive, when the request asks for it.
	* The visitor needs the access level set with the variable download, as for a single image.
	* @return bool True if an archive (or a progress page) has been sent (the page must not be produced).
	*/
	public function downloadZip(string $image_source): bool {
		$app_input = self::getApplicationInput();
		/** @var string */
		$token = $app_input->getCmd('sigplus_zip', '');  // @phpstan-ignore method.notFound
		if ($token === '') {
			return false;
		}
		/** @var string */
		$option = strtolower($app_input->getCmd('sigplus_zipo', 'original'));  // @phpstan-ignore method.notFound
		if ($option === '') {
			$option = 'original';
		}
		$requested = $option;  // the name of the downloaded file follows the link that was clicked, even when the files are the originals

		// get active set of parameters from the top of the stack
		$params = $this->param_stack->top();
		if (!in_array($option, self::getZipOptions($params), true) || $token !== self::getZipToken($image_source) || !self::isZipSource($image_source)) {
			return false;  // not this gallery
		}

		if (!$this->getDownloadAuthorization()) {  // authorization is required
			PerlimpinpinGalleryLogging::appendStatus('User is not authorized to download the gallery.');
			throw new PerlimpinpinGalleryImageDownloadAccessException();
		}

		$source = $this->getDownloadSource($image_source);
		$folder = realpath($source);
		if ($folder === false || !is_dir($folder)) {
			return false;
		}

		// add depth condition
		if ($params->depth >= 0) {
			$depth_condition = ' AND depthnum <= '.((int) $params->depth);  // spellchecker:disable-line
		} else {
			$depth_condition = '';
		}
		// build SQL condition for file match pattern, as for the gallery itself
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$pattern_cond = '';
		if (isset($params->filter_include) && !$params->filter_include->is_empty()) {
			$pattern_cond .= ' AND '.self::getFilterExpression($params->filter_include);
		}
		if (isset($params->filter_exclude) && !$params->filter_exclude->is_empty()) {
			$pattern_cond .= ' AND NOT '.self::getFilterExpression($params->filter_exclude);
		}

		if ($option === 'popup' && isset($params->watermark_position)) {
			$option = 'original';  // the pop-up window shows the watermarked image: the image without watermark is the original
		}
		$view_join = '';
		$view_column = '';
		$view_id = null;
		if ($option !== 'original') {
			if (!isset($params->watermark_position) && in_array($option, array('original-wm', 'preview-wm', 'web', 'avif'), true)) {
				return false;
			}
			$view_id = $this->getZipViewId($source, $params);
			if ($view_id === null) {  // the gallery has never been shown with these settings
				if ($option !== 'popup') {
					throw new PerlimpinpinGalleryZipDownloadException();
				}
				$option = 'original';  // no converted copy yet: the originals
			}
		}
		if ($option !== 'original') {
			$view_join = 'LEFT JOIN '.$db->quoteName('#__perlimpinpingallery_imageview').' AS v'.PHP_EOL
				.'ON v.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').' AND v.'.$db->quoteName('viewid').' = '.((int) $view_id).PHP_EOL;  // spellchecker:disable-line
			$view_column = ', v.'.$db->quoteName('watermark_fileurl').', v.'.$db->quoteName('preview_width').', v.'.$db->quoteName('preview_height');
		}

		$db->setQuery(
			'SELECT DISTINCT'.PHP_EOL.
				'i.'.$db->quoteName('fileurl').$view_column.PHP_EOL.  // spellchecker:disable-line
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
				'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.  // spellchecker:disable-line
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
				'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.  // spellchecker:disable-line
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS a'.PHP_EOL.
				'ON a.'.$db->quoteName('folderid').' = h.'.$db->quoteName('ancestorid').PHP_EOL.  // spellchecker:disable-line
				$view_join.
			'WHERE'.PHP_EOL.
				'a.'.$db->quoteName('folderurl').' = '.$db->quote($source).  // spellchecker:disable-line
				$pattern_cond.$depth_condition.PHP_EOL.
			'ORDER BY i.'.$db->quoteName('fileurl')  // spellchecker:disable-line
		);
		/** @var array<array<int,?string>> $rows */
		$rows = $option === 'original' ? array_map(function ($url) { return array($url, null); }, (array) $db->loadColumn()) : (array) $db->loadRowList();
		if (empty($rows)) {
			PerlimpinpinGalleryLogging::appendStatus('No image found in the gallery database for the ZIP archive.');
			return false;
		}

		// original images only, inside the gallery folder
		$entries = array();
		$derived = array();  // reduced images to be created: original path => [file url, watermarked image]
		foreach ($rows as $row) {
			$file_url = (string) $row[0];
			if (!is_absolute_path($file_url)) {
				continue;
			}
			$file = realpath($this->getFullsizeImagePath($file_url));
			if ($file === false || !is_file($file) || !is_inside_folder($file, $folder)) {
				continue;
			}
			$view_copy = isset($row[1]) ? (string) $row[1] : '';
			if ($option === 'original' || ($option === 'original-wm' && $params->isWatermarkExcluded($file))) {  // an excluded image has no watermarked copy: the original
				$entries[$file] = PerlimpinpinGalleryZip::entryName($file_url, $source);
			} elseif ($option === 'original-wm' || $option === 'popup') {  // full-size copy made for the pop-up window: watermarked, or converted to WebP/AVIF
				$copy = $view_copy !== '' ? realpath($view_copy) : false;
				if ($copy !== false && is_file($copy) && filesize($copy) > 0 && $this->isInWatermarkedCache($copy)) {
					$entries[$copy] = (string) preg_replace('/\.[^.\/\\\\]+$/', '', PerlimpinpinGalleryZip::entryName($file_url, $source)).'.'.strtolower(pathinfo($copy, PATHINFO_EXTENSION));
				} elseif ($option === 'popup') {
					$entries[$file] = PerlimpinpinGalleryZip::entryName($file_url, $source);  // no copy: the original is what the pop-up window shows
				} else {
					throw new PerlimpinpinGalleryZipDownloadException();  // the gallery has not yet been fully prepared with its watermark
				}
			} else {
				$derived[] = array($file_url, $view_copy, $file, isset($row[2]) ? (int) $row[2] : 0, isset($row[3]) ? (int) $row[3] : 0);
			}
		}
		if (!empty($entries) || empty($derived)) {
			return $this->sendZip($entries, $source, $requested);
		}

		// reduced images with watermark: made from the watermarked image of the gallery, kept in the cache for the next downloads
		$cache_path = Factory::getApplication()->get('cache_path', JPATH_CACHE);
		$directory = $cache_path.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $this->config->folder_watermarked).DIRECTORY_SEPARATOR.'zip';
		if (!is_dir($directory)) {
			@mkdir($directory, 0755, true);
			@file_put_contents($directory.DIRECTORY_SEPARATOR.'index.html', '<html><body></body></html>');
		}
		if (!is_dir($directory)) {
			throw new PerlimpinpinGalleryZipDownloadException();
		}
		$library = PerlimpinpinGalleryImageLibrary::instantiate((string) $this->config->library_image);
		$width = (int) $params->zip_width;
		$quality = (int) $params->quality;

		$ready = array();
		$pending = array();
		foreach ($derived as list($file_url, $watermarked, $original_file, $preview_width, $preview_height)) {
			if ($option === 'preview' || $params->isWatermarkExcluded($original_file)) {  // previews without watermark (and excluded images) are made from the original
				$watermarked_file = $original_file;
			} else {
				$watermarked_file = $watermarked !== '' ? realpath($watermarked) : false;
				if ($watermarked_file === false || !is_file($watermarked_file) || !$this->isInWatermarkedCache($watermarked_file)) {
					throw new PerlimpinpinGalleryZipDownloadException();  // the gallery has not yet been fully prepared with its watermark
				}
			}
			$size = @getimagesize($watermarked_file);
			if ($size === false) {
				throw new PerlimpinpinGalleryZipDownloadException();
			}
			$ext = $option === 'avif' ? 'avif' : strtolower(pathinfo($watermarked_file, PATHINFO_EXTENSION));
			if ($option === 'preview' || $option === 'preview-wm') {  // size of the previews of the gallery
				$limit_width = $preview_width > 0 ? $preview_width : $width;
				$limit_height = $preview_height > 0 ? $preview_height : $width;
				$scale = min(1.0, $limit_width / max(1, $size[0]), $limit_height / max(1, $size[1]));
				$key = $limit_width.'x'.$limit_height;
			} else {
				$scale = min(1.0, $width / max(1, max($size[0], $size[1])));
				$key = (string) $width;
			}
			$target = $directory.DIRECTORY_SEPARATOR.md5($watermarked_file.'|'.filemtime($watermarked_file).'|'.$key.'|'.$quality.'|'.$option).'.'.$ext;
			$name = (string) preg_replace('/\.[^.\/\\\\]+$/', '', PerlimpinpinGalleryZip::entryName($file_url, $source)).'.'.$ext;
			if ($option !== 'avif' && $scale >= 1.0) {  // already small enough: the image itself
				$ready[$watermarked_file] = $name;
			} elseif (is_file($target) && filesize($target) > 0 && filemtime($target) >= filemtime($watermarked_file)) {
				$ready[$target] = $name;
			} elseif (is_file($target.'.fail') && filemtime($target.'.fail') >= filemtime($watermarked_file)) {  // could not be reduced: the image itself is used
				$ready[$watermarked_file] = (string) preg_replace('/\.[^.\/\\\\]+$/', '', $name).'.'.strtolower(pathinfo($watermarked_file, PATHINFO_EXTENSION));
			} else {
				$pending[] = array($watermarked_file, $target, $name, max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale)));
			}
		}

		$created = 0;
		$failed = 0;
		$remaining = array();
		foreach ($pending as $index => list($watermarked_file, $target, $name, $new_width, $new_height)) {
			if ($created + $failed >= PERLIMPINPINGALLERY_ZIP_BATCH) {  // a few images per request: the progress page reloads and continues
				$remaining = array_slice($pending, $index);
				break;
			}
			try {
				PerlimpinpinGalleryTimer::spendEncoding($option === 'avif' ? 'avif' : 'webp');  // limit the work done by one request
				PerlimpinpinGalleryTimer::checkpoint(6);
			} catch (\PerlimpinpinGalleryTimeoutException $e) {
				$remaining = array_slice($pending, $index);
				break;
			}
			$done = false;
			unset($exception);
			try {
				$done = $library->createThumbnail($watermarked_file, array(new PerlimpinpinGalleryThumbnailProperties($target, $new_width, $new_height, false, $quality)));
			} catch (\Throwable $exception) {
				PerlimpinpinGalleryLogging::appendError('Unable to create the ZIP image <code>'.htmlspecialchars($target).'</code>. '.htmlspecialchars($exception->getMessage()));
			}
			if ($done && is_file($target) && filesize($target) > 0) {
				$ready[$target] = $name;
				$created++;
			} else {
				@unlink($target);
				PerlimpinpinGalleryWatermarkStamp::logError('ZIP '.$option.' - '.basename($watermarked_file).' could not be reduced ('.$new_width.'x'.$new_height.'), the original size is used.'.(isset($exception) ? ' '.$exception->getMessage() : ''));
				@file_put_contents($target.'.fail', '');  // remember it, so that the next request does not try again and the archive can be completed
				$ready[$watermarked_file] = (string) preg_replace('/\.[^.\/\\\\]+$/', '', $name).'.'.strtolower(pathinfo($watermarked_file, PATHINFO_EXTENSION));
				$failed++;
			}
		}
		if (!empty($remaining)) {
			if ($created === 0 && $failed === 0) {
				throw new PerlimpinpinGalleryZipDownloadException();  // no progress
			}
			return $this->sendZipProgress(count($ready), count($derived));
		}
		return $this->sendZip($ready, $source, $requested);
	}

	/**
	* Whether a file is inside the folder where the watermarked and converted copies of the images are kept.
	*/
	private function isInWatermarkedCache(string $file): bool {
		$cache_path = Factory::getApplication()->get('cache_path', JPATH_CACHE);
		$root = realpath($cache_path.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $this->config->folder_watermarked));
		return $root !== false && is_inside_folder($file, $root);
	}

	/**
	* Finds the view of the gallery (images prepared with the settings of the tag), or `null` if the gallery was never shown with them.
	*/
	protected function getZipViewId(string $source, PerlimpinpinGalleryGalleryParameters $params): ?int {
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$db->setQuery('SELECT '.$db->quoteName('folderid').' FROM '.$db->quoteName('#__perlimpinpingallery_folder').' WHERE '.$db->quoteName('folderurl').' = '.$db->quote($source));  // spellchecker:disable-line
		$folder_id = (int) $db->loadResult();
		if ($folder_id <= 0) {
			return null;
		}
		$generator = new PerlimpinpinGalleryLocalGallery(new PerlimpinpinGalleryConfigurationParameters($this->config, $params));
		return $generator->findViewId($folder_id);
	}

	public function downloadImage(string $image_source): bool {
		$app_input = self::getApplicationInput();
		/** @var int */
		$image_id = $app_input->getInt('sigplus', 0);  // @phpstan-ignore method.notFound
		if ($image_id <= 0) {
			return false;
		}

		// get active set of parameters from the top of the stack
		$params = $this->param_stack->top();

		// test user access level
		if (!$this->getDownloadAuthorization()) {  // authorization is required
			PerlimpinpinGalleryLogging::appendStatus('User is not authorized to download image.');
			throw new PerlimpinpinGalleryImageDownloadAccessException();
		}

		$source = $this->getDownloadSource($image_source);

		// add depth condition
		if ($params->depth >= 0) {
			$depth_condition = ' AND depthnum <= '.((int) $params->depth);  // spellchecker:disable-line
		} else {
			$depth_condition = '';
		}

		// test whether image is part of the gallery
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$image_id = (int) $image_id;
		$db->setQuery(
			'SELECT'.PHP_EOL.
				$db->quoteName('fileurl').','.PHP_EOL.  // spellchecker:disable-line
				$db->quoteName('filename').PHP_EOL.
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				// folder "f" in which image is to be found
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
				'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.  // spellchecker:disable-line
				// couple folders related to folder "f" in the folder hierarchy
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
				'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.  // spellchecker:disable-line
				// topmost folder "a" in the folder hierarchy, which the user selects
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS a'.PHP_EOL.
				// the image must be in the selected folder or one of its subfolders (a missing condition here let any image be requested)
				'ON a.'.$db->quoteName('folderid').' = h.'.$db->quoteName('ancestorid').PHP_EOL.  // spellchecker:disable-line
			'WHERE'.PHP_EOL.
				// condition to match folder URL with (activation tag or module) source folder
				'a.'.$db->quoteName('folderurl').' = '.$db->quote($source).' AND '.PHP_EOL.  // spellchecker:disable-line
				'i.'.$db->quoteName('imageid').' = '.$image_id.$depth_condition  // spellchecker:disable-line
		);
		/** @var array{string,string}|null */
		$row = $db->loadRow();
		if (empty($row)) {
			PerlimpinpinGalleryLogging::appendStatus('Image to download is not found in gallery database.');
			return false;
		}

		list($file_url, $file_name) = $row;
		if (headers_sent($file, $line)) {
			PerlimpinpinGalleryLogging::appendStatus('Unable to make browser download image, HTTP headers have already been sent in file "'.$file.'" line '.$line.'.');
			throw new PerlimpinpinGalleryImageDownloadHeadersSentException($file_url);
		}

		// discard internal buffer content used for output buffering
		while (ob_get_level() !== 0) {
			ob_end_clean();
		}

		// produce HTTP response
		header('Content-Description: File Transfer');
		header('Content-Transfer-Encoding: binary');
		header('Expires: 0');
		header('Cache-Control: must-revalidate');
		header('Pragma: public');
		if (is_absolute_path($file_url)) {
			$file_path = $this->getFullsizeImagePath($file_url);

			// return image as HTTP payload
			$size = fsx::getimagesize($file_path);
			if ($size !== false && isset($size['mime'])) {
				header('Content-Type: '.$size['mime']);
			}
			$file_size = fsx::filesize($file_path);
			if ($file_size !== false) {
				header('Content-Length: '.$file_size);
			}
			header('Content-Disposition: attachment; filename="'.(preg_replace('/[^\p{L}\p{N}._ ()+,@-]/u', '_', $file_name) ?? 'image').'"');
			flush();

			@fsx::readfile($file_path);
		} else {
			// redirect to image URL
			header('Location: '.$file_url);
			flush();
		}
		return true;
	}

	/**
	* Generates image thumbnails with alternate text, title and lightbox pop-up activation on mouse click.
	* This method is typically called by the class plgContentPerlimpinpinGallery, which represents the sigplus Joomla plug-in.
	* The method may modify the top of the parameter stack; the caller must provide a discardable copy.
	* @param string|false $image_source A string that defines the gallery source. Relative paths are interpreted
	* w.r.t. the image base folder, which is passed in a configuration object to the class constructor.
	* @return string HTML content of the generated gallery.
	*/
	public function getGalleryHTML($image_source, ?string &$gallery_id) {
		PerlimpinpinGalleryTimer::checkpoint();
		PerlimpinpinGalleryTimer::takeIncomplete();  // reset the flag of an earlier gallery

		// get active set of parameters from the top of the stack
		$params = $this->param_stack->top();  // current gallery parameters

		$config = new PerlimpinpinGalleryConfigurationParameters($this->config, $params);

		$zip_source = $image_source === false ? '' : (string) $image_source;  // as written in the tag: identifies the gallery for the ZIP download

		if ($image_source === false) {  // use base folder as source if not set
			$image_source = $this->config->base_folder;
		}

		// make placeholder replacement for {$username}
		if (strpos($image_source, '{$username}') !== false) {
			$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
			if ($user->guest) {
				throw new PerlimpinpinGalleryLoginRequiredException();
			} else {
				$image_source = str_replace('{$username}', $user->username, $image_source);
			}
		}

		// make placeholder replacement for {$group}
		if (strpos($image_source, '{$group}') !== false) {
			$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
			if ($user->guest) {
				throw new PerlimpinpinGalleryLoginRequiredException();
			} else {
				$group_name = PerlimpinpinGalleryUser::getCurrentUserGroup();
				if ($group_name) {
					$group_name = str_replace(' ', '', $group_name);  // normalize whitespace
				} else {
					$group_name = '.';  // no group, use current directory
				}
				$image_source = str_replace('{$group}', $group_name, $image_source);
			}
		}

		// set gallery identifier
		$gallery_id = $params->id = $this->getUniqueGalleryId($params->id);

		// show current set of parameters for image galleries
		PerlimpinpinGalleryLogging::appendCodeBlock('Local gallery parameters for "'.$gallery_id.'" are:', (string) json_encode($params, JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR));

		// instantiate image generator
		$generator = null;
		if (strip_tags($image_source) != $image_source) {
			throw new PerlimpinpinGalleryHTMLCodeException($image_source);
		} elseif (is_url_http($image_source)) {  // test for Picasa galleries
			$source = $image_source;
			PerlimpinpinGalleryLogging::appendStatus('Generating gallery "'.$gallery_id.'" from URL: <code>'.$source.'</code>');
			if (preg_match('"^https?://picasaweb.google.com/"', $source)) {
				$generator = new PerlimpinpinGalleryPicasaGallery($config);
			} elseif (preg_match('"^https?://api.flickr.com/services/"', $source)) {
				$generator = new PerlimpinpinGalleryFlickrGallery($config);
			} else {
				$generator = new PerlimpinpinGalleryRemoteImage($config);
				$params->maxcount = 1;  // spellchecker: disable-line
			}
		} else {
			if (is_absolute_path($image_source)) {
				$source = $image_source;
			} else {
				$source = $this->getImageGalleryPath(trim($image_source, '/\\'));  // remove leading and trailing slash and backslash
			}

			$this->requireSourceInsideSite($source, $image_source);

			// parse wildcard patterns in file name component
			if (strpos($source, '*') !== false || strpos($source, '?') !== false) {  // contains wildcard character
				// add implicit include filter on file name component of path
				$filter = $params->filter_include;  // save current filter
				$params->filter_include = new PerlimpinpinGalleryFilter('and');
				$params->filter_include->items[] = basename($source);  // add wildcard name to include filter
				if (isset($filter)) {
					$params->filter_include->items[] = $filter;  // add current filter as sub-filter
				}

				// remove file name component of path
				$source = dirname($source);

				if (is_dir($source)) {
					// set up generator to populate gallery
					PerlimpinpinGalleryLogging::appendStatus('Generating gallery "'.$gallery_id.'" from filtered folder: <code>'.$source.'</code>');
					$generator = new PerlimpinpinGalleryLocalGallery($config);
				}
			} elseif (is_dir($source)) {
				PerlimpinpinGalleryLogging::appendStatus('Generating gallery "'.$gallery_id.'" from folder: <code>'.$source.'</code>');
				$generator = new PerlimpinpinGalleryLocalGallery($config);
			} elseif (is_file($source)) {
				// set implicit filter to filter exact file name
				$filter = $params->filter_include;  // save current filter
				$params->filter_include = new PerlimpinpinGalleryFilter('and');
				$params->filter_include->items[] = basename($source);
				if (isset($filter)) {
					$params->filter_include->items[] = $filter;  // add current filter as sub-filter
				}

				// activate single image mode
				$params->maxcount = 1;  // spellchecker: disable-line

				// remove file name component of path
				$source = dirname($source);

				PerlimpinpinGalleryLogging::appendStatus('Generating gallery "'.$gallery_id.'" from file: <code>'.$source.'</code>');
				$generator = new PerlimpinpinGalleryLocalGallery($config);
			} else {
				$path_case_sensitive = realpath($source);
				$path_case_insensitive = realpath_ci($source);
				if ($path_case_sensitive === false && $path_case_insensitive !== false) {
					throw new PerlimpinpinGalleryImageSourceCaseMismatchException($source, $path_case_insensitive);
				}
			}
		}
		if (!isset($generator)) {
			throw new PerlimpinpinGalleryImageSourceException($image_source);
		}
		$params->validate();  // re-validate parameters to resolve inconsistencies (e.g. rotator with a single image)

		// set image gallery alignment (left, center or right) and text wrap (float or clear)
		$gallery_style = $this->getGalleryStyle();

		// get properties of folder stored in the database
		$db = PerlimpinpinGalleryDatabase::getDriver();
		// spellchecker:disable-next-line
		$db->setQuery('SELECT '.$db->quoteName('folderid').', '.$db->quoteName('foldertime').', '.$db->quoteName('entitytag').' FROM '.$db->quoteName('#__perlimpinpingallery_folder').' WHERE '.$db->quoteName('folderurl').' = '.$db->quote($source));
		/** @var array{int,?string,?string}|null */
		$result = $db->loadRow();

		$folder_params = new PerlimpinpinGalleryFolderParameters();
		if (!empty($result)) {
			if (PerlimpinpinGalleryDatabaseTypes::check()) {
				$result = PerlimpinpinGalleryDatabaseTypes::row($result, array(0));
			}
			list($folder_params->id, $folder_params->time, $folder_params->entity_tag) = $result;
		}

		// only the ZIP download links are wanted: index the images, make no preview
		$zip_only = $params->zip_only && $params->target_media == 'display' && $generator instanceof PerlimpinpinGalleryLocalGallery;
		if ($zip_only) {
			$generator->index_only = true;
		}

		// populate image database
		$view_id = $generator->update($source, $folder_params);
		if ($zip_only) {
			$gallery_id = null;  // no gallery, so no style or script for it
			return $this->getZipOnlyHTML($zip_source, $source);
		}

		// apply sort criterion and sort order
		$sort_order = null;
		switch ($params->sort_criterion) {
			case PERLIMPINPINGALLERY_SORT_LABELS:  // sort exclusively by caption source order
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = $db->quoteName('ordnum').' ASC'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('ordnum').' DESC'; break;  // spellchecker:disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME:  // sort by caption source order (primary), then by file name (secondary)
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						// entries with smallest order number are shown first, entries without order number shown last
						// unary minus inverts sort order, NULL values presented last when doing ORDER BY ... DESC
						$sort_order = '-'.$db->quoteName('ordnum').' DESC, '.$db->quoteName('filename').' ASC'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						// entries with largest order number are shown first, entries without order number shown last
						$sort_order = $db->quoteName('ordnum').' DESC, '.$db->quoteName('filename').' DESC'; break;  // spellchecker: disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_LABELS_OR_MTIME:  // sort by caption source order (primary), then by last modified timestamp (secondary)
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = '-'.$db->quoteName('ordnum').' DESC, '.$db->quoteName('filetime').' ASC'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('ordnum').' DESC, '.$db->quoteName('filetime').' DESC'; break;  // spellchecker:disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_LABELS_OR_FILESIZE:  // sort by caption source order (primary), then by file size (secondary)
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = '-'.$db->quoteName('ordnum').' DESC, '.$db->quoteName('filesize').' ASC'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('ordnum').' DESC, '.$db->quoteName('filesize').' DESC'; break;  // spellchecker:disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_LABELS_OR_RANDOM:
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = '-'.$db->quoteName('ordnum').' DESC, RAND()'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('ordnum').' DESC, RAND()'; break;  // spellchecker:disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_MTIME:
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = $db->quoteName('filetime').' ASC'; break;  // spellchecker:disable-line
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('filetime').' DESC'; break;  // spellchecker:disable-line
				}
				break;
			case PERLIMPINPINGALLERY_SORT_TAKEN:  // the final order by date taken is applied after the query; file name keeps ties stable
				$sort_order = $params->sort_order == PERLIMPINPINGALLERY_SORT_DESCENDING ? $db->quoteName('filename').' DESC' : $db->quoteName('filename').' ASC';
				break;
			case PERLIMPINPINGALLERY_SORT_FILESIZE:
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = $db->quoteName('filesize').' ASC'; break;
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('filesize').' DESC'; break;
				}
				break;
			case PERLIMPINPINGALLERY_SORT_RANDOM:
				$sort_order = 'RAND()';
				break;
			default:  // case PERLIMPINPINGALLERY_SORT_FILENAME:
				switch ($params->sort_order) {
					case PERLIMPINPINGALLERY_SORT_ASCENDING:
						$sort_order = $db->quoteName('filename').' ASC'; break;
					case PERLIMPINPINGALLERY_SORT_DESCENDING:
						$sort_order = $db->quoteName('filename').' DESC'; break;
				}
		}
		// keep descending from topmost to bottommost in hierarchy, do not mix entries from different levels
		$global_sort_order = $db->quoteName('depthnum').' ASC';  // spellchecker:disable-line
		if (isset($sort_order)) {
			$global_sort_order .= ', '.$sort_order;
		}

		// determine current site language
		$lang = Factory::getApplication()->getLanguage();
		list($language, $country) = explode('-', $lang->getTag());  // site current language
		$lang_id = (int) PerlimpinpinGalleryDatabase::getLanguageId($language);
		$country_id = (int) PerlimpinpinGalleryDatabase::getCountryId($country);

		// build SQL condition for depth
		if ($params->depth >= 0) {
			// spellchecker:disable-next-line
			$depth_condition = ' AND '.$db->quoteName('depthnum').' <= '.$params->depth;
		} else {
			$depth_condition = '';
		}

		// build SQL condition for file match pattern
		$pattern_cond = '';
		if (isset($params->filter_include) &&!$params->filter_include->is_empty()) {
			$pattern_cond .= ' AND '.self::getFilterExpression($params->filter_include);
		}
		if (isset($params->filter_exclude) && !$params->filter_exclude->is_empty()) {
			$pattern_cond .= ' AND NOT '.self::getFilterExpression($params->filter_exclude);
		}

		// use appropriate SQL syntax depending on SQL server type
		switch ($server_type = $db->getServerType()) {
			case 'mysql':
				$top1 = '';
				$limit1 = 'LIMIT 1';
				break;
			case 'mssql':
				$top1 = 'TOP 1';
				$limit1 = '';
				break;
			default:
				throw new RuntimeException('Unsupported database server type: '.$server_type);
		}

		switch ($params->sort_criterion) {
			case PERLIMPINPINGALLERY_SORT_LABELS:
				$title_query = 'c.'.$db->quoteName('title');
				$summary_query = 'c.'.$db->quoteName('summary');
				$caption_cond = ' AND (NOT ISNULL('.$db->quoteName('title').') OR NOT ISNULL('.$db->quoteName('summary').'))';

				if (is_absolute_path($source)) {
					$labels = new PerlimpinpinGalleryLabels($config);
					if (!$labels->isLabelsFileAvailable($source)) {
						// configuration says to show only images with matching entries in labels file but labels file does not exist
						$caption_cond = '';  // show all images instead of uninformative "no images in gallery" message
					}
				}

				break;
			default:
				$title_query =
					'COALESCE('.PHP_EOL.
						// use image title if set
						'c.'.$db->quoteName('title').','.PHP_EOL.
						// or use meta-data field "Headline" if no image title has been set explicitly
						'('.PHP_EOL.
							// spellchecker:disable
							'SELECT '.$top1.' md.'.$db->quoteName('textvalue').''.PHP_EOL.
							'FROM '.$db->quoteName('#__perlimpinpingallery_property').' AS mp'.PHP_EOL.
							'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_data').' AS md'.PHP_EOL.
							'ON mp.'.$db->quoteName('propertyid').' = md.'.$db->quoteName('propertyid').PHP_EOL.
							'WHERE mp.'.$db->quoteName('propertyname').' = '.$db->quote('Headline').' AND md.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').''.PHP_EOL.
							// spellchecker:enable
							$limit1.PHP_EOL.
						'),'.PHP_EOL.
						// or use meta-data field "Object Name" (a.k.a. document title)
						'('.PHP_EOL.
							// spellchecker:disable
							'SELECT '.$top1.' md.'.$db->quoteName('textvalue').''.PHP_EOL.
							'FROM '.$db->quoteName('#__perlimpinpingallery_property').' AS mp'.PHP_EOL.
							'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_data').' AS md'.PHP_EOL.
							'ON mp.'.$db->quoteName('propertyid').' = md.'.$db->quoteName('propertyid').PHP_EOL.
							'WHERE mp.'.$db->quoteName('propertyname').' = '.$db->quote('Object Name').' AND md.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').''.PHP_EOL.
							// spellchecker:enable
							$limit1.PHP_EOL.
						'),'.PHP_EOL.
						// or use the best wild-card match for the image
						'('.PHP_EOL.
							// spellchecker:disable
							'SELECT '.$top1.' p.'.$db->quoteName('title').PHP_EOL.
							'FROM '.$db->quoteName('#__perlimpinpingallery_foldercaption').' AS p'.PHP_EOL.
							'WHERE'.PHP_EOL.
								'p.'.$db->quoteName('langid').' = '.$lang_id.' AND '.PHP_EOL.
								'p.'.$db->quoteName('countryid').' = '.$country_id.' AND '.PHP_EOL.
								'i.'.$db->quoteName('filename').' LIKE p.'.$db->quoteName('pattern').' AND '.PHP_EOL.
								'i.'.$db->quoteName('folderid').' = p.'.$db->quoteName('folderid').PHP_EOL.
							'ORDER BY p.'.$db->quoteName('priority').' '.$limit1.PHP_EOL.
							// spellchecker:enable
						')'.PHP_EOL.
					')';
				$summary_query =
					'COALESCE('.PHP_EOL.
						// use image summary if set
						'c.'.$db->quoteName('summary').','.PHP_EOL.
						// or use meta-data field "Caption-Abstract" if no image summary has been set explicitly
						'('.PHP_EOL.
							// spellchecker:disable
							'SELECT '.$top1.' md.'.$db->quoteName('textvalue').''.PHP_EOL.
							'FROM '.$db->quoteName('#__perlimpinpingallery_property').' AS mp'.PHP_EOL.
							'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_data').' AS md'.PHP_EOL.
							'ON mp.'.$db->quoteName('propertyid').' = md.'.$db->quoteName('propertyid').PHP_EOL.
							'WHERE mp.'.$db->quoteName('propertyname').' = '.$db->quote('Caption-Abstract').' AND md.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').''.PHP_EOL.
							// spellchecker:enable
							$limit1.PHP_EOL.
						'),'.PHP_EOL.
						// or use the best wild-card match for the image
						'('.PHP_EOL.
							// spellchecker:disable
							'SELECT '.$top1.' p.'.$db->quoteName('summary').PHP_EOL.
							'FROM '.$db->quoteName('#__perlimpinpingallery_foldercaption').' AS p'.PHP_EOL.
							'WHERE'.PHP_EOL.
								'p.'.$db->quoteName('langid').' = '.$lang_id.' AND '.PHP_EOL.
								'p.'.$db->quoteName('countryid').' = '.$country_id.' AND '.PHP_EOL.
								'i.'.$db->quoteName('filename').' LIKE p.'.$db->quoteName('pattern').' AND '.PHP_EOL.
								'i.'.$db->quoteName('folderid').' = p.'.$db->quoteName('folderid').PHP_EOL.
							'ORDER BY p.'.$db->quoteName('priority').' '.$limit1.PHP_EOL.
							// spellchecker:enable
						')'.PHP_EOL.
					')';
				$caption_cond = '';
				break;
		}

		// build and execute SQL query
		$view_id = (int) $view_id;
		$needs_taken = $params->sort_criterion === PERLIMPINPINGALLERY_SORT_TAKEN || $params->group_by !== 'none';  // the date the photo was taken is read from the stored EXIF data
		$query =
			'SELECT'.PHP_EOL.
				// spellchecker:disable
				'i.'.$db->quoteName('imageid').','.PHP_EOL.
				'i.'.$db->quoteName('fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('width').','.PHP_EOL.
				'i.'.$db->quoteName('height').','.PHP_EOL.
				'i.'.$db->quoteName('filesize').','.PHP_EOL.
				$title_query.' AS '.$db->quoteName('title').','.PHP_EOL.
				$summary_query.' AS '.$db->quoteName('summary').','.PHP_EOL.
				$db->quoteName('thumb_fileurl').','.PHP_EOL.
				$db->quoteName('thumb_width').','.PHP_EOL.
				$db->quoteName('thumb_height').','.PHP_EOL.
				$db->quoteName('preview_fileurl').','.PHP_EOL.
				$db->quoteName('preview_width').','.PHP_EOL.
				$db->quoteName('preview_height').','.PHP_EOL.
				$db->quoteName('retina_fileurl').','.PHP_EOL.
				$db->quoteName('retina_width').','.PHP_EOL.
				$db->quoteName('retina_height').','.PHP_EOL.
				$db->quoteName('watermark_fileurl').','.PHP_EOL.
				'i.'.$db->quoteName('filetime').' AS '.$db->quoteName('file_time').','.PHP_EOL.
				($needs_taken ? 'dt.'.$db->quoteName('textvalue') : 'NULL').' AS '.$db->quoteName('taken_raw').PHP_EOL.
				// spellchecker:enable
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				// folder "f" in which image is to be found
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
					// spellchecker:disable-next-line
				'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.
				// couple folders related to folder "f" in the folder hierarchy
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
					// spellchecker:disable-next-line
				'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.
				// topmost folder "a" in the folder hierarchy, which the user selects
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS a'.PHP_EOL.
					// spellchecker:disable-next-line
				'ON a.'.$db->quoteName('folderid').' = h.'.$db->quoteName('ancestorid').PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_imageview').' AS v'.PHP_EOL.  // spellchecker:disable-line
					// spellchecker:disable-next-line
				'ON i.'.$db->quoteName('imageid').' = v.'.$db->quoteName('imageid').PHP_EOL.
				($needs_taken ?
					'LEFT JOIN '.$db->quoteName('#__perlimpinpingallery_property').' AS pt'.PHP_EOL.
					'ON pt.'.$db->quoteName('propertyname').' = '.$db->quote('DateTimeOriginal').PHP_EOL.
					'LEFT JOIN '.$db->quoteName('#__perlimpinpingallery_data').' AS dt'.PHP_EOL.
					'ON dt.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').' AND dt.'.$db->quoteName('propertyid').' = pt.'.$db->quoteName('propertyid').PHP_EOL
				: '').
				'LEFT JOIN '.$db->quoteName('#__perlimpinpingallery_caption').' AS c'.PHP_EOL.
				'ON'.PHP_EOL.
					// no caption belongs to image or caption language matches site language
					// spellchecker:disable
					'c.'.$db->quoteName('imageid').' = i.'.$db->quoteName('imageid').' AND '.PHP_EOL.
					'c.'.$db->quoteName('langid').' = '.$lang_id.' AND '.PHP_EOL.
					'c.'.$db->quoteName('countryid').' = '.$country_id.PHP_EOL.
					// spellchecker:enable
			'WHERE'.PHP_EOL.
				// condition to match folder URL with (activation tag or module) source folder
				'a.'.$db->quoteName('folderurl').' = '.$db->quote($source).' AND '.PHP_EOL.  // spellchecker:disable-line
				// condition to match folder view with activation tag or module instance
				$db->quoteName('viewid').' = '.$view_id.PHP_EOL.  // spellchecker:disable-line
				// include and exclude filters or single image selection
				$pattern_cond.PHP_EOL.
				// limit on hierarchical listing
				$depth_condition.PHP_EOL.
				// limit display to entries explicitly listed in a "labels.txt" file (if applicable)
				$caption_cond.PHP_EOL.
			'ORDER BY '.$global_sort_order
		;
		$db->setQuery($query);
		$cursor = $db->execute();
		if ($cursor) {
			$total = $db->getNumRows();  // get number of images in gallery
		} else {
			$total = 0;
		}
		if ($total === 0 && PerlimpinpinGalleryTimer::takeIncomplete()) {
			throw new PerlimpinpinGalleryTimeoutException();  // nothing prepared yet: ask the visitor to reload the page
		}
		if ($total > 0) {
			/** @var array{array{int,string,int<1,max>,int<1,max>,int,?string,?string,string,int<1,max>,int<1,max>,string,int<1,max>,int<1,max>,string,int<1,max>,int<1,max>,?string}} */
			$rows = $db->loadRowList();
			if (PerlimpinpinGalleryDatabaseTypes::check()) {
				$rows = PerlimpinpinGalleryDatabaseTypes::rows($rows, array(0, 2, 3, 4, 8, 9, 11, 12, 14, 15));
			}
			$images = array();
			foreach ($rows as $row) {
				list(
					$image_id, $file_url, $width, $height, $file_size,
					$title, $summary,
					$thumb_url, $thumb_width, $thumb_height,
					$preview_url, $preview_width, $preview_height,
					$retina_url, $retina_width, $retina_height,
					$watermark_url, $file_time, $taken_raw
				) = $row;

				// translate paths into URLs
				$file_url = $this->makeURL($file_url);
				$thumb_url = $this->makeURL($thumb_url);
				$preview_url = $this->makeURL($preview_url);
				$retina_url = $this->makeURL($retina_url);
				$watermark_url = isset($watermark_url) ? $this->makeURL($watermark_url) : null;
				$download_url = $this->getImageDownloadUrl($image_id);

				// scale preview image sizes when database-stored image does not match desired dimensions
				list($preview_width, $preview_height) = image_scale_dimensions($preview_width, $preview_height, $params->preview_width, $params->preview_height);

				$images[] = new PerlimpinpinGalleryGalleryImage(
					$file_url ? $file_url : '#', $width, $height, $file_size,
					$title, $summary,
					$thumb_url ? $thumb_url : '#', $thumb_width, $thumb_height,
					$preview_url ? $preview_url : '#', $preview_width, $preview_height,
					$retina_url ? $retina_url : '#', $retina_width, $retina_height,
					$watermark_url ? $watermark_url : null,
					$download_url
				);
				if ($needs_taken) {
					$images[count($images) - 1]->taken = self::getTakenDate($taken_raw, $file_time);
				}
			}
			if ($needs_taken) {
				$images = $this->arrangeByDate($images, $params);
			}
		} else {
			$images = array();
			$gallery_id = null;
		}
		$limit = $params->maxcount > 0 ? min($params->maxcount, $total) : $total;  // spellchecker: disable-line

		// videos played directly on the page (video_inline) leave the gallery and get a player of their own
		/** @var array<PerlimpinpinGalleryGalleryImage> $inline_videos */
		$inline_videos = array();
		if ($params->video_inline && $params->target_media == 'display' && !empty($images)) {
			$other_images = array();
			foreach ($images as $candidate) {
				if (PerlimpinpinGalleryMediaTypes::isVideoFile($candidate->file_url)) {
					$inline_videos[] = $candidate;
				} else {
					$other_images[] = $candidate;
				}
			}
			if (!empty($inline_videos)) {
				$images = $other_images;
				$total = count($images);
				$limit = $params->maxcount > 0 ? min($params->maxcount, $total) : $total;  // spellchecker: disable-line
				if (empty($images)) {  // only videos: no gallery, so no gallery script either
					$gallery_id = null;
				}
			}
		}

		// check if any of the generated image sizes has to be determined automatically
		if ($params->preview_width == 0 || $params->preview_height == 0 || $params->thumb_width == 0 || $params->thumb_height == 0) {
			$sizes_query =
				'SELECT'.PHP_EOL.
					'MAX(i.'.$db->quoteName('width').'),'.PHP_EOL.
					'MAX(i.'.$db->quoteName('height').'),'.PHP_EOL.
					'MAX('.$db->quoteName('thumb_width').'),'.PHP_EOL.
					'MAX('.$db->quoteName('thumb_height').'),'.PHP_EOL.
					'MAX('.$db->quoteName('preview_width').'),'.PHP_EOL.
					'MAX('.$db->quoteName('preview_height').'),'.PHP_EOL.
					'MAX('.$db->quoteName('retina_width').'),'.PHP_EOL.
					'MAX('.$db->quoteName('retina_height').')'.PHP_EOL.
				'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
					// folder "f" in which image is to be found
					'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
					// spellchecker:disable-next-line
					'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.
					// couple folders related to folder "f" in the folder hierarchy
					'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
					// spellchecker:disable-next-line
					'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.
					// topmost folder "a" in the folder hierarchy, which the user selects
					'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS a'.PHP_EOL.
					// spellchecker:disable-next-line
					'ON a.'.$db->quoteName('folderid').' = h.'.$db->quoteName('ancestorid').PHP_EOL.
					'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_imageview').' AS v'.PHP_EOL.  // spellchecker:disable-line
					// spellchecker:disable-next-line
					'ON i.'.$db->quoteName('imageid').' = v.'.$db->quoteName('imageid').PHP_EOL.
				'WHERE'.PHP_EOL.
					// condition to match folder URL with (activation tag or module) source folder
					'a.'.$db->quoteName('folderurl').' = '.$db->quote($source).' AND '.PHP_EOL.  // spellchecker: disable-line
					// condition to match folder view with activation tag or module instance
					$db->quoteName('viewid').' = '.$view_id.PHP_EOL.  // spellchecker:disable-line
					// include and exclude filters or single image selection
					$pattern_cond.PHP_EOL.
					// limit on hierarchical listing
					$depth_condition.PHP_EOL.
				''
			;
			$db->setQuery($sizes_query);
			/** @var array{int<1,max>,int<1,max>,int<1,max>,int<1,max>,int<1,max>,int<1,max>,int<1,max>,int<1,max>} */
			$sizes = $db->loadRow();
			if (PerlimpinpinGalleryDatabaseTypes::check()) {
				$sizes = PerlimpinpinGalleryDatabaseTypes::row($sizes, array(0, 1, 2, 3, 4, 5, 6, 7));
			}
			list(
				$max_width, $max_height,
				$max_thumb_width, $max_thumb_height,
				$max_preview_width, $max_preview_height,
				$max_retina_width, $max_retina_height
			) = $sizes;

			list($params->preview_width, $params->preview_height) = image_fit_dimensions(
				$max_preview_width, $max_preview_height,
				$params->preview_width, $params->preview_height
			);

			list($params->thumb_width, $params->thumb_height) = image_fit_dimensions(
				$max_thumb_width, $max_thumb_height,
				$params->thumb_width, $params->thumb_height
			);
		}

		// add images to be used on social network sites
		$this->addOpenGraphProperties($images);

		// generate HTML code for each image
		ob_start();  // start output buffering
		$zip_links = $this->getZipDownloadUrls($zip_source, $images);
		$this->printGallery($gallery_id, $gallery_style, $images, $limit, $total, $inline_videos, $zip_links);
		$body = ob_get_clean();  // fetch output buffer
		if (PerlimpinpinGalleryTimer::takeIncomplete() && $body !== false) {  // the images prepared so far are shown, the page reloads itself for the rest
			$body .= PerlimpinpinGalleryWaiting::html(true);
		}
		if ($this->zip_diagnostic !== '' && $this->diagnosticVisible()) {  // yellow banner, administrators only
			$body = ($body !== false ? $body : '').'<div class="alert alert-warning">'.Text::sprintf('PERLIMPINPINGALLERY_DIAG_ZIP', $this->zip_diagnostic).'</div>';
		}

		return $body !== false ? $body : '';
	}

	/**
	* @param int|false $limit
	* @param array<PerlimpinpinGalleryGalleryImage> $images
	* @param array<PerlimpinpinGalleryGalleryImage> $inline_videos
	* @param array<string,string> $zip_links Address of each ZIP archive kind of the gallery that is offered.
	*/

	/**
	* Date and time a photo was taken as "Y-m-d H:i:s": the EXIF date when it has one, otherwise the last modified time.
	* @param mixed $exif_date EXIF value such as "2026:08:26 09:41:07".
	* @param mixed $file_time Last modified time of the file.
	*/
	private static function getTakenDate($exif_date, $file_time): ?string {
		if (is_string($exif_date) && preg_match('/^(\d{4})[:-](\d{2})[:-](\d{2})[ T](\d{2}):(\d{2}):(\d{2})/', trim($exif_date), $m) && (int) $m[1] > 1900 && (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[3] >= 1 && (int) $m[3] <= 31) {
			return $m[1].'-'.$m[2].'-'.$m[3].' '.$m[4].':'.$m[5].':'.$m[6];
		}
		if (is_string($file_time) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $file_time)) {
			return substr($file_time, 0, 19);
		}
		return null;
	}

	/**
	* Orders the images by the date they were taken (sort_criterion=taken) and gives each image the heading of its day, month or year (group_by).
	* @param array<PerlimpinpinGalleryGalleryImage> $images
	* @return array<PerlimpinpinGalleryGalleryImage>
	*/
	private function arrangeByDate(array $images, PerlimpinpinGalleryGalleryParameters $params): array {
		if ($params->sort_criterion === PERLIMPINPINGALLERY_SORT_TAKEN) {
			$descending = $params->sort_order == PERLIMPINPINGALLERY_SORT_DESCENDING;
			$position = array();
			foreach ($images as $k => $image) {
				$position[spl_object_id($image)] = $k;
			}
			usort($images, function (PerlimpinpinGalleryGalleryImage $a, PerlimpinpinGalleryGalleryImage $b) use ($descending, $position): int {
				$ta = $a->taken === null ? '' : $a->taken;
				$tb = $b->taken === null ? '' : $b->taken;
				$c = $descending ? strcmp($tb, $ta) : strcmp($ta, $tb);
				return $c !== 0 ? $c : $position[spl_object_id($a)] <=> $position[spl_object_id($b)];  // stable
			});
		}
		if ($params->group_by !== 'none') {
			foreach ($images as $image) {
				$image->group_label = $this->getGroupLabel($image->taken, $params->group_by);
			}
		}
		return $images;
	}

	/**
	* Heading for a group of photos taken on the same day, month or year, written in the language of the site.
	*/
	private function getGroupLabel(?string $taken, string $group_by): string {
		if ($taken === null) {
			return Text::_('PERLIMPINPINGALLERY_GROUP_UNKNOWN_DATE');
		}
		if ($group_by === 'year') {
			return substr($taken, 0, 4);
		}
		$format = $group_by === 'month' ? 'F Y' : Text::_('DATE_FORMAT_LC1');
		return (string) HTMLHelper::_('date', $taken, $format, false);  // no time zone shift: the EXIF time is the time on the camera
	}

	/**
	* HTML of an activation tag that shows only the ZIP download links of a gallery folder (variable zip_only).
	*/
	private function getZipOnlyHTML(string $zip_source, string $source): string {
		$params = $this->param_stack->top();
		$db = PerlimpinpinGalleryDatabase::getDriver();
		$depth_condition = $params->depth >= 0 ? ' AND depthnum <= '.((int) $params->depth) : '';  // spellchecker:disable-line
		$pattern_cond = '';
		if (isset($params->filter_include) && !$params->filter_include->is_empty()) {
			$pattern_cond .= ' AND '.self::getFilterExpression($params->filter_include);
		}
		if (isset($params->filter_exclude) && !$params->filter_exclude->is_empty()) {
			$pattern_cond .= ' AND NOT '.self::getFilterExpression($params->filter_exclude);
		}
		$db->setQuery(
			'SELECT DISTINCT i.'.$db->quoteName('imageid').', i.'.$db->quoteName('filesize').PHP_EOL.  // spellchecker:disable-line
			'FROM '.$db->quoteName('#__perlimpinpingallery_image').' AS i'.PHP_EOL.
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS f'.PHP_EOL.
				'ON i.'.$db->quoteName('folderid').' = f.'.$db->quoteName('folderid').PHP_EOL.  // spellchecker:disable-line
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_hierarchy').' AS h'.PHP_EOL.
				'ON f.'.$db->quoteName('folderid').' = h.'.$db->quoteName('descendantid').PHP_EOL.  // spellchecker:disable-line
				'INNER JOIN '.$db->quoteName('#__perlimpinpingallery_folder').' AS a'.PHP_EOL.
				'ON a.'.$db->quoteName('folderid').' = h.'.$db->quoteName('ancestorid').PHP_EOL.  // spellchecker:disable-line
			'WHERE a.'.$db->quoteName('folderurl').' = '.$db->quote($source).  // spellchecker:disable-line
			$pattern_cond.$depth_condition
		);
		$images = array();
		foreach ((array) $db->loadRowList() as $row) {
			$images[] = new PerlimpinpinGalleryGalleryImage('#', 1, 1, (int) $row[1], null, null, '#', 1, 1, '#', 1, 1, '#', 1, 1, null, null);
		}

		$zip_links = $this->getZipDownloadUrls($zip_source, $images);
		$body = '';
		if (!empty($zip_links)) {
			ob_start();
			$this->printZipLinks($zip_links);
			$body = (string) ob_get_clean();
		}
		if ($this->zip_diagnostic !== '' && $this->diagnosticVisible()) {  // yellow banner, administrators only
			$body .= '<div class="alert alert-warning">'.Text::sprintf('PERLIMPINPINGALLERY_DIAG_ZIP', $this->zip_diagnostic).'</div>';
		}
		return $body;
	}

	/**
	* Prints the ZIP download links of a gallery, separated by a dot.
	* @param array<string,string> $zip_links
	*/
	private function printZipLinks(array $zip_links): void {
		$params = $this->param_stack->top();
		$zip_labels = array(
			'original' => count($zip_links) === 1 ? Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_LINK') : Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_ORIGINAL'),
			'original-wm' => Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_ORIGINAL_WM'),
			'popup' => Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_POPUP'),
			'preview' => Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_PREVIEW'),
			'preview-wm' => Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_PREVIEW_WM'),
			'web' => sprintf(Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_WEB'), (int) $params->zip_width),
			'avif' => sprintf(Text::_('PERLIMPINPINGALLERY_DOWNLOAD_ZIP_AVIF'), (int) $params->zip_width)
		);
		print '<p class="sigplus-zip">';
		$first = true;
		foreach ($zip_links as $option => $link) {
			print ($first ? '' : ' <span aria-hidden="true">&middot;</span> ').'<a href="'.htmlspecialchars($link, ENT_QUOTES, 'UTF-8').'" rel="nofollow">'.htmlspecialchars($zip_labels[$option] ?? $option, ENT_QUOTES, 'UTF-8').'</a>';
			$first = false;
		}
		print '</p>';
		/** @var bool */
		static $script_printed = false;
		if (!$script_printed) {  // the archive is prepared and downloaded in a hidden frame: the visitor stays on the page of the gallery
			$script_printed = true;
			$working = json_encode(Text::_('PERLIMPINPINGALLERY_ZIP_WORKING'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
			$done = json_encode(Text::_('PERLIMPINPINGALLERY_ZIP_DONE'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
			print '<script>(function(){var W='.$working.',D='.$done.',box=null,spin=null,msg=null,frame=null,timer=null;'
				.'function say(t,busy){if(!box){var st=document.createElement("style");st.textContent="@keyframes sigplus-spin{to{transform:rotate(360deg)}}";document.head.appendChild(st);box=document.createElement("div");box.setAttribute("role","status");box.style.cssText="position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);width:max-content;max-width:min(26em,90vw);box-sizing:border-box;padding:1.2em 1.6em;background:#fff;color:#222;border:1px solid #888;border-radius:10px;box-shadow:0 4px 20px rgba(0,0,0,.4);z-index:99999;font:16px sans-serif;text-align:center";spin=document.createElement("div");spin.style.cssText="width:2.4em;height:2.4em;margin:0 auto .7em;border:.28em solid #ddd;border-top-color:#2a7ae2;border-radius:50%;animation:sigplus-spin .9s linear infinite";msg=document.createElement("div");box.appendChild(spin);box.appendChild(msg);document.body.appendChild(box);}msg.textContent=t;spin.style.display=busy===false?"none":"block";}'
				.'function stop(m){clearInterval(timer);if(frame){frame.remove();frame=null;}say(m,false);setTimeout(function(){if(box){box.remove();box=null;}},4000);}'
				.'document.addEventListener("click",function(e){var a=e.target.closest?e.target.closest("p.sigplus-zip a"):null;if(!a||e.button!==0||e.ctrlKey||e.metaKey||e.shiftKey){return;}'
				.'e.preventDefault();if(frame){return;}var id=String(Date.now())+Math.floor(Math.random()*1000),n=0;'
				.'var u=a.href+(a.href.indexOf("?")<0?"?":"&")+"sigplus_zipgo="+id;say(W);'
				.'frame=document.createElement("iframe");frame.style.display="none";frame.title="ZIP";frame.src=u;document.body.appendChild(frame);'
				.'timer=setInterval(function(){n++;if(document.cookie.indexOf("sigplus_zip_started="+id)!==-1){document.cookie="sigplus_zip_started=;path=/;max-age=0";stop(D);return;}'
				.'if(n>1800){stop("");return;}try{var t=frame.contentDocument.body.innerText.trim();if(t&&t.length<300){say(t);}}catch(x){}},500);});})();</script>';
		}
	}

	/**
	* Prints the map of the gallery photos that have GPS coordinates, and remembers them for the script that draws it.
	* @param array<PerlimpinpinGalleryGalleryImage> $images
	*/
	private function printMap(?string $gallery_id, array $images): void {
		$params = $this->param_stack->top();
		if ($params->map === 'none' || !isset($gallery_id)) {
			return;
		}
		$photos = PerlimpinpinGalleryPhotoMap::collect($images, JPATH_ROOT, rtrim(\Joomla\CMS\Uri\Uri::root(true), '/'));
		if ($photos === []) {
			return;
		}
		$this->map_photos[$gallery_id] = $photos;
		print '<div id="'.$gallery_id.'_map" class="sigplus-map" style="height:'.htmlspecialchars($params->map_height, ENT_QUOTES, 'UTF-8').'"></div>';
	}

	private function printGallery(?string $gallery_id, string $gallery_style, array $images, $limit, int $total, array $inline_videos = array(), array $zip_links = array()): void {
		$params = $this->param_stack->top();  // current gallery parameters
		$layout_path = PluginHelper::getLayoutPath('content', PERLIMPINPINGALLERY_PLUGIN_FOLDER, 'default');
		require($layout_path);
	}

	/**
	* Replaces Joomla article ID references in a "labels.txt" entry.
	*
	* Looks for occurrences of <a data-article-id="...">...</a> and adds a "href" attribute to these anchors.
	* The URL is generated by Joomla's URL router, given the article ID; adding item ID and menu ID as necessary.
	* @return string|false|null
	*/
	private static function replaceRoutedURLs(?string $html) {
		if (empty($html) || strpos($html, 'data-article-id=') === false) {
			return $html;
		}

		$use_errors = libxml_use_internal_errors(true);
		try {
			$changed = false;
			$dom = new DomDocument();
			// document root must be a single element
			// spellchecker:disable-next-line
			$dom->loadHTML("<div>{$html}</div>", LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
			$html_errors = libxml_get_errors();
			if (!empty($html_errors)) {  // ignore ill-formed HTML
				return $html;
			}

			$links = $dom->getElementsByTagName('a');
			foreach ($links as $link) {
				$article_id = $link->getAttribute('data-article-id');
				if (empty($article_id)) {
					continue;
				}
				$link->removeAttribute('data-article-id');

				$href = $link->getAttribute('href');
				if (empty($href)) {  // do not overwrite existing "href" attribute value
					$article_url = Route::_("index.php?option=com_content&view=article&id={$article_id}");

					$article_anchor = $link->getAttribute('data-article-anchor');
					if (!empty($article_anchor)) {
						$link->removeAttribute('data-article-anchor');
						$article_url .= "#{$article_anchor}";
					}

					$link->setAttribute('href', $article_url);
					$changed = true;
				}
			}
			if ($changed) {
				return $dom->saveHTML();
			} else {
				return $html;
			}
		} finally {
			libxml_use_internal_errors($use_errors);
		}
	}

	/**
	* @param PerlimpinpinGalleryGalleryImage $image Image metadata object.
	* @phpstan-ignore method.unused
	*/
	/**
	* Adds the script and the style sheet that play YouTube and Vimeo videos on request (once per page).
	*/
	private static function addExternalVideoAssets(): void {
		static $added = false;
		if ($added) {
			return;
		}
		$added = true;
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addStylesheet('/media/perlimpinpingallery/css/extvideo.css');
		$instance->addScript('/media/perlimpinpingallery/js/extvideo.js');
		$js_labels = json_encode(array(
			'play' => Text::_('PERLIMPINPINGALLERY_EXTVIDEO_PLAY'),
			'youtube' => Text::_('PERLIMPINPINGALLERY_EXTVIDEO_NOTICE_YOUTUBE'),
			'vimeo' => Text::_('PERLIMPINPINGALLERY_EXTVIDEO_NOTICE_VIMEO')
		), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
		$instance->addOnReadyScript("__sigplusExtVideo({$js_labels});");
	}

	private function printImage(PerlimpinpinGalleryGalleryImage $image, int $index, int $total, ?string $style = null): void {
		$params = $this->param_stack->top();  // current gallery parameters

		$is_transformed_image = isset($image->watermark_url);
		$file_name = basename($image->file_url);

		/** @var array<object{key:string,value:string}> */
		$properties = array();

		// a YouTube or Vimeo video: the line of "labels.txt" is "poster.jpg|Title|Text|https://youtu.be/..." where the image is the poster shown before the video is played
		$video_link = null;
		if (is_string($image->summary) && strpos($image->summary, '|') !== false && strpos($image->summary, 'http') !== false
			&& preg_match('~^(.*?)\s*\|\s*(https?://[^\s|]+)\s*$~su', $image->summary, $video_match)
		) {
			$video_link = PerlimpinpinGalleryVideoLink::parse($video_match[2]);
			if ($video_link !== null) {
				$image->summary = $video_match[1];
				foreach (array('video' => $video_link['embed'], 'video-service' => $video_link['service']) as $video_key => $video_value) {
					/** @var stdClass&object{key:string,value:string} */
					$property = new stdClass;
					$property->key = $video_key;
					$property->value = $video_value;
					$properties[] = $property;
				}
				self::addExternalVideoAssets();
			}
		}

		// alternative text of the preview image: the line of "labels.txt" is "photo.jpg|Title|Text|alt=Description of the photo" (before the video link, if any)
		// tags of the photo, used by the filter bar above the gallery: "photo.jpg|Title|Text|tags=Landscapes, Hikes" ("alt=" and "tags=" come before the video link, in any order)
		$alt_text = null;
		$tag_list = array();
		$seen_suffix = array();
		for ($suffix_index = 0; $suffix_index < 2; $suffix_index++) {
			if (!is_string($image->summary) || (strpos($image->summary, 'alt=') === false && strpos($image->summary, 'tags=') === false)
				|| !preg_match('~(?:^|\s*\|)\s*(alt|tags)=([^|]*)$~su', $image->summary, $suffix_match)
				|| isset($seen_suffix[strtolower($suffix_match[1])])
			) {
				break;
			}
			$seen_suffix[strtolower($suffix_match[1])] = true;
			$image->summary = (string) preg_replace('~(?:^|\s*\|)\s*(?:alt|tags)=[^|]*$~su', '', $image->summary);
			if (strtolower($suffix_match[1]) === 'alt') {
				$alt_clean = trim(strip_tags($suffix_match[2]));
				if ($alt_clean !== '') {
					$alt_text = $alt_clean;
				}
			} else {
				foreach ((array) preg_split('~[,;]+~u', strip_tags($suffix_match[2])) as $tag_item) {
					$tag_item = trim((string) preg_replace('~\s+~u', ' ', (string) $tag_item));
					if ($tag_item !== '' && !isset($tag_list[mb_strtolower($tag_item)])) {
						$tag_list[mb_strtolower($tag_item)] = $tag_item;
					}
				}
			}
		}
		if (!empty($tag_list)) {
			/** @var stdClass&object{key:string,value:string} */
			$property = new stdClass;
			$property->key = 'tags';
			$property->value = implode('|', $tag_list);
			$properties[] = $property;
		}

		if (PERLIMPINPINGALLERY_CAPTION_CLIENT) {  // client-side template replacement
			// default caption text (caption_title, caption_summary) when the image has no title or summary of its own
			$image->title = $image->title ? $image->title : $params->caption_title;
			$image->summary = $image->summary ? $image->summary : $params->caption_summary;
			if (self::isFileNameRequired($is_transformed_image, $params->caption_title_template) || self::isFileNameRequired($is_transformed_image, $params->caption_summary_template)) {
				/** @var stdClass&object{key:string,value:string} */
				$property = new stdClass;
				$property->key = 'image-file-name';
				$property->value = $file_name;
				$properties[] = $property;
			}
			if (self::isFileSizeRequired($params->caption_title_template) || self::isFileSizeRequired($params->caption_summary_template)) {
				/** @var stdClass&object{key:string,value:string} */
				$property = new stdClass;
				$property->key = 'image-file-size';
				$property->value = (string) $image->file_size;
				$properties[] = $property;
			}
		} else {  // server-side template replacement
			$image->title = self::getSubstitutedLabel($image->title, $params->caption_title, $params->caption_title_template, $file_name, $index, $total, $image->file_size);
			$image->summary = self::getSubstitutedLabel($image->summary, $params->caption_summary, $params->caption_summary_template, $file_name, $index, $total, $image->file_size);
		}

		/** @var string */
		$image_title = PerlimpinpinGalleryCaptionSanitizer::sanitize($this->caption_filter->clean(self::replaceRoutedURLs($image->title), 'html'));
		$image->title = $image_title;
		/** @var string */
		$image_summary = PerlimpinpinGalleryCaptionSanitizer::sanitize($this->caption_filter->clean(self::replaceRoutedURLs($image->summary), 'html'));
		$image->summary = $image_summary;

		$layout_path = PluginHelper::getLayoutPath('content', PERLIMPINPINGALLERY_PLUGIN_FOLDER, 'item');
		require($layout_path);
	}

	/**
	* Checks if the document already has Open Graph meta tags.
	* This helps avoid many unnecessary `og:image` meta tags when the page has multiple galleries.
	*/
	private function hasOpenGraphProperties(): bool {
		$document = Factory::getApplication()->getDocument();
		if ($document->getType() != 'html') {  // custom tags are supported by HTML document type only
			return false;
		}

		/** @var HtmlDocument $html_document */
		$html_document = $document;

		// check for existing Open Graph og:image tags
		$headData = $html_document->getHeadData();
		if (isset($headData['custom'])) {
			foreach ($headData['custom'] as $tag) {  // @phpstan-ignore foreach.nonIterable
				/** @var string $tag */
				if (preg_match('/^<meta\b.*\bproperty="og:image".*>$/', $tag)) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	* Add Open Graph meta tags to tell social network sites (e.g. Facebook) which images to use as representative images for the page when the page is shared.
	* @param array<PerlimpinpinGalleryGalleryImage> $images A list of image metadata.
	*/
	private function addOpenGraphProperties(array $images): void {
		if (empty($images)) {
			return;
		}

		$params = $this->param_stack->top();  // current gallery parameters
		if (!$params->open_graph) {
			return;
		}

		$document = Factory::getApplication()->getDocument();
		if ($document->getType() != 'html') {  // custom tags are supported by HTML document type only
			return;
		}

		if ($this->hasOpenGraphProperties()) {
			return;
		}

		if ($params->index <= count($images)) {
			$image = $images[$params->index - 1];
		} else {
			$image = $images[0];
		}

		// convert to absolute URL for Open Graph meta tag
		$url = $image->url();
		if (strpos($url, Uri::base(true).'/') === 0) {
			$url = Uri::base(false).substr($url, strlen(Uri::base(true)) + 1);
		} elseif (strpos($url, '/') === 0) {
			$url = Uri::base(false).substr($url, 1);
		}

		// add Open Graph meta tag
		/** @var HtmlDocument $html_document */
		$html_document = $document;
		$html_document->addCustomTag('<meta property="og:image" content="'.$url.'" />');
		$html_document->addCustomTag('<meta property="og:image:width" content="'.$image->width.'" />');
		$html_document->addCustomTag('<meta property="og:image:height" content="'.$image->height.'" />');
		if ($image->title) {
			$html_document->addCustomTag('<meta property="og:image:alt" content="'.htmlspecialchars(strip_tags($image->title)).'" />');
		}
	}

	public function addStyles(?string $id = null): void {
		$params = $this->param_stack->top();  // current gallery parameters

		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addStandardStyles();
		if (isset($id)) {
			// add custom style declaration based on back-end and inline settings
			$slot_rules = array();
			$image_rules = array();
			$item_rules = array();
			if (isset($params->preview_margin)) {
				if ($params->rotator === 'slideplus') {
					$slot_rules['margin'] = $params->preview_margin.' !important';
				} else {
					// margin on the list item: it always exists, with or without a caption wrapper (.captionplus is only
					// created for images that have a caption, so a margin set on it was lost for the other images)
					$item_rules['margin'] = $params->preview_margin.' !important';
				}
				$image_rules['margin'] = '0 !important';
			}
			if (isset($params->preview_border_width) && isset($params->preview_border_style) && isset($params->preview_border_color)) {
				$image_rules['border'] = $params->preview_border_width.' '.$params->preview_border_style.' '.$params->preview_border_color.' !important';
			} else {
				if (isset($params->preview_border_width)) {
					$image_rules['border-width'] = $params->preview_border_width.' !important';
				}
				if (isset($params->preview_border_style)) {
					$image_rules['border-style'] = $params->preview_border_style.' !important';
				}
				if (isset($params->preview_border_color)) {
					$image_rules['border-color'] = $params->preview_border_color.' !important';
				}
			}
			if (isset($params->preview_padding)) {
				$image_rules['padding'] = $params->preview_padding.' !important';
			}
			$overlay_rules = array();
			if (isset($params->preview_border_radius)) {  // rounded corners
				$image_rules['border-radius'] = $params->preview_border_radius.' !important';
				// clip a caption shown over the image to the same rounded corners
				$overlay_rules['border-radius'] = $params->preview_border_radius;
				$overlay_rules['overflow'] = 'hidden';
			}
			$selectors = array(
				'#'.$id.' a.sigplus-image > img' => $image_rules
			);
			if (!empty($overlay_rules) && strpos((string) $params->caption_position, 'overlay') === 0) {
				$selectors['#'.$id.' .captionplus'] = $overlay_rules;
			}
			if ($params->rotator === 'slideplus') {
				$selectors['#'.$id.' .slideplus-slot'] = $slot_rules;
			}
			if (!empty($item_rules)) {
				$selectors['#'.$id.' ul > li'] = $item_rules;
			}
			$instance->addStyles($selectors);

			// fluid grid: columns by screen size (media queries cannot be written as simple selector rules)
			$columns_css = $params->getColumnsCss($id);
			if ($columns_css !== '') {
				Factory::getApplication()->getDocument()->addStyleDeclaration($columns_css);
			}
		}
	}

	public function addScripts(?string $id = null): void {
		if (isset($id)) {
			$params = $this->param_stack->top();  // current gallery parameters

			$instance = PerlimpinpinGalleryEngineServices::instance();
			$instance->addScript('/media/perlimpinpingallery/js/initialization.js');  // unwrap all galleries from protective <noscript> container

			$js_id = json_encode($id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
			$instance->addOnReadyScript("__sigplusInitialize({$js_id});");
			if (!empty($params->trigger_text)) {  // text link opens the first image of the (hidden) gallery, the pop-up window then shows the whole gallery
				$instance->addOnReadyScript("(function(id){var l=document.getElementById(id+'_trigger');if(l){l.addEventListener('click',function(e){e.preventDefault();var g=document.getElementById(id);var a=g?g.querySelector('a.sigplus-image'):null;if(a){a.click();}});}})({$js_id});");
			}
			if (isset($this->map_photos[$id])) {  // map of the photos that have GPS coordinates
				$instance->addStylesheet('/media/perlimpinpingallery/js/leaflet/leaflet.css');
				$instance->addStylesheet('/media/perlimpinpingallery/css/sigplusmap.css');
				$instance->addScript('/media/perlimpinpingallery/js/leaflet/leaflet.js');
				$instance->addScript('/media/perlimpinpingallery/js/sigplusmap.js');
				$js_photos = json_encode($this->map_photos[$id], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
				$instance->addOnReadyScript("__sigplusMap({$js_id}, {$js_photos});");
			}
			if (PERLIMPINPINGALLERY_CAPTION_CLIENT) {  // client-side template replacement
				$js_title_template = json_encode($params->caption_title_template, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
				$js_summary_template = json_encode($params->caption_summary_template, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
				$instance->addOnReadyScript("__sigplusCaption({$js_id}, {$js_title_template}, {$js_summary_template});");
			}

			if ($params->protection) {  // block right click, long press and drag-and-drop on the images, in the page and in the pop-up window
				$instance->addScript('/media/perlimpinpingallery/js/protection.js');
				$instance->addOnReadyScript("__sigplusProtect({$js_id});");
			}

			$boxplus_popup = isset($params->lightbox) && $instance->getLightboxEngine($params->lightbox)->getIdentifier() === 'boxplusx';  // BoxPlus pop-up window, whatever the setting is called ('boxplus/light', 'boxplus/dark', 'boxplusx'...)
			if ($boxplus_popup && $params->target_media == 'display') {  // an address ending with #photo-N opens the pop-up window on that photo
				$instance->addScript('/media/perlimpinpingallery/js/photolink.js');
			}
			if ($params->load_more_active) {  // "show more" button or endless scrolling under a long gallery
				$js_more = json_encode(array(
					'mode' => $params->load_more,
					'count' => $params->load_more_count > 0 ? $params->load_more_count : (int) $params->maxcount,
					'label' => Text::_('PERLIMPINPINGALLERY_LOADMORE_BUTTON')
				), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
				$instance->addStylesheet('/media/perlimpinpingallery/css/loadmore.css');
				$instance->addScript('/media/perlimpinpingallery/js/loadmore.js');
				$instance->addOnReadyScript("__sigplusLoadMore({$js_id}, {$js_more});");
			}
			if ($params->tag_filter && $params->layout === 'flow' && $params->target_media == 'display') {  // bar of buttons above the gallery: the visitor shows the photos that have one tag
				$js_tags = json_encode(array(
					'all' => $params->tag_filter_all !== '' ? $params->tag_filter_all : Text::_('PERLIMPINPINGALLERY_TAGS_ALL'),
					'label' => Text::_('PERLIMPINPINGALLERY_TAGS_BAR_LABEL')
				), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
				$instance->addStylesheet('/media/perlimpinpingallery/css/tagfilter.css');
				$instance->addScript('/media/perlimpinpingallery/js/tagfilter.js');
				$instance->addOnReadyScript("__sigplusTagFilter({$js_id}, {$js_tags});");
			}
			if ($params->grid_style_active === 'justified') {  // rows of the same height: the share of the row taken by a preview is set from its size
				$instance->addScript('/media/perlimpinpingallery/js/justified.js');
				$instance->addOnReadyScript("__sigplusJustified({$js_id});");
			}
			if ($params->share && $boxplus_popup) {  // share button in the BoxPlus pop-up window
				$instance->addStylesheet('/media/perlimpinpingallery/css/share.css');
				$instance->addScript('/media/perlimpinpingallery/js/share.js');
			}

			if ($params->layout == 'flow' && $params->limit > 0) {
				$js_params['limit'] = $params->limit;
				$js_params['show_more'] = Text::_('PERLIMPINPINGALLERY_SHOW_MORE');
				$js_params['no_more'] = Text::_('PERLIMPINPINGALLERY_NO_MORE');
				$js_params = json_encode($js_params, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
				$instance->addScript('/media/perlimpinpingallery/js/progressive.js');
				$instance->addOnReadyScript("new ProgressiveGallery(document.getElementById({$js_id}),{$js_params});");
			}

			$lightbox = isset($params->lightbox) ? $instance->getLightboxEngine($params->lightbox) : null;
			$caption = isset($params->caption) ? $instance->getCaptionEngine($params->caption) : null;
			$rotator = isset($params->rotator) ? $instance->getRotatorEngine($params->rotator) : null;
			$selector_id = self::css_escape_special_chars($id);
			if ($lightbox) {
				$selector = '#'.$selector_id.' a.sigplus-image';
				$lightbox->addStyles($selector, $params);
				$lightbox->addScripts($selector, $params);
			}
			if ($params->caption_visibility != 'none' && $caption && (!$rotator || !$rotator->isCaptionSupported())) {
				$selector = '#'.$selector_id.' ul';
				$caption->addStyles($selector, $params);
				$caption->addScripts($selector, $params);
			}
			if ($rotator) {
				$selector = '#'.$selector_id;
				$rotator->addStyles($selector, $params);
				$rotator->addScripts($selector, $params);
			}
			$instance->addOnReadyEvent();
		}
	}

	/**
	* Subscribes to the "click" event of an anchor to pop up the associated lightbox window.
	* @param string $link_id The HTML identifier of the anchor whose "click" event to subscribe to.
	* @param string $gallery_id The identifier of the gallery to open in the lightbox window.
	*/
	public function addLightboxLinkScript(string $link_id, string $gallery_id): void {
		$params = $this->param_stack->top();  // current gallery parameters
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->activateLightbox($link_id, '#'.$gallery_id.' a.sigplus-image', $params->index);  // selector should be same as above
		$instance->addOnReadyEvent();
	}

	/**
	* Adds lightbox stylesheet and script references to the page header.
	* This method is typically invoked to bind a lightbox to an external URL not part of a gallery.
	*/
	public function addLightboxScripts(string $selector): void {
		$params = $this->param_stack->top();  // current gallery parameters

		if (isset($params->lightbox)) {
			$instance = PerlimpinpinGalleryEngineServices::instance();

			$lightbox = $instance->getLightboxEngine($params->lightbox);
			$lightbox->addStyles($selector, $params);
			$lightbox->addScripts($selector, $params);

			$instance->addOnReadyEvent();
		}
	}

	public function getParameters(): PerlimpinpinGalleryGalleryParameters {
		return $this->param_stack->top();
	}

	/** @param stdClass|Joomla\Registry\Registry|null $object */
	public function setParameterObject($object): void {
		$this->param_stack->setObject($object);
	}

	/**
	* Pushes a new set of gallery parameters on the parameter stack.
	* If used as a plug-in, these would normally appear as the attribute list of the activation start tag.
	*/
	public function setParameterString(string $string): void {
		$this->param_stack->setString($string);
	}

	/**
	* Pushes an array of gallery parameter key-value pairs on the parameter stack.
	* @param array<string,mixed> $array
	*/
	public function setParameterArray(array $array): void {
		$this->param_stack->setArray($array);
	}

	/**
	* Pops a set of gallery parameters from the parameter stack.
	*/
	public function resetParameters(): void {
		$this->param_stack->pop();
	}
}
