<?php
/**
* @file
* @brief     sigplus Image Gallery Plus database resultset type conversion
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

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;

/**
* Converts database resultset values to the appropriate PHP types.
*
* The PDO MySQL driver (refer to `dbtype` in `configuration.php`) returns integers represented as strings of integer
* digits, which conflicts with typing declarations enforced by `declare(strict_types=1)`. These utility functions
* ensure that resultset values are aligned with their declared PHP types.
*
* Joomla 3 doesn't support the modern MySQLi driver, the legacy MySQL driver is used.
*
* Call conversion functions only when check() returns true.
*/
class PerlimpinpinGalleryDatabaseTypes {
	public static function check(): bool {
		return (defined('JVERSION') && version_compare(JVERSION, '4.0', '<'))
			|| Factory::getApplication()->get('dbtype') === 'mysql';  // spellchecker: disable-line
	}

	/**
	* Casts the value to an integer.
	*
	* Call only when `check()` returns true.
	*
	* @template T of int|null
	* @param T $value The value to cast to an integer.
	* @return T
	*/
	public static function integer($value) {
		if ($value !== null) {
			return (int) $value;
		}
		return $value;
	}

	/**
	* Casts the specified columns of a row to integers.
	*
	* Call only when `check()` returns true.
	* Selected non-null values must be integers or integer strings.
	*
	* @template T of array<array-key,mixed>
	* @param T $row The row whose columns are to be cast to integers.
	* @param array<int>|array<string> $columns Zero-based column indices or column names.
	* @return T
	*/
	public static function row(array $row, array $columns): array {
		foreach ($columns as $column) {
			if (isset($row[$column])) {
				/** @var int|string $value */
				$value = $row[$column];
				$row[$column] = (int) $value;
			}
		}
		/** @var T $row */
		return $row;
	}

	/**
	* Casts the specified columns of each row to integers.
	*
	* Call only when `check()` returns true.
	* Selected non-null values must be integers or integer strings.
	*
	* @template T of array<array-key,array<array-key,mixed>>
	* @param T $rows The rows whose columns are to be cast to integers.
	* @param array<int>|array<string> $columns Zero-based column indices or column names.
	* @return T
	*/
	public static function rows(array $rows, array $columns): array {
		array_walk(
			$rows,
			/** @param array<array-key,mixed> $row */
			function(array &$row) use ($columns): void {
				foreach ($columns as $column) {
					if (isset($row[$column])) {
						/** @var int|string $value */
						$value = $row[$column];
						$row[$column] = (int) $value;
					}
				}
			}
		);
		return $rows;
	}

	/**
	* Casts the values of a column to integers.
	*
	* Call only when `check()` returns true.
	*
	* @template T of array<array-key,int>
	* @param T $values The values of the column to cast to integers.
	* @return T
	*/
	public static function column(array $values): array {
		array_walk(
			$values,
			function(int &$value): void {
				$value = (int) $value;
			}
		);
		return $values;
	}
}
