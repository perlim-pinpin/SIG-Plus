<?php
/**
* @file
* @brief     sigplus Image Gallery Plus cache tools: empties the generated previews and thumbnails, then rebuilds them folder by folder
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

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

require_once __DIR__.'/imagereport.php';

/**
* Administrator tools for the generated images (previews, thumbnails, watermarked copies).
* Only image files found inside the generated-image folders are ever deleted; the original images and the
* "fullsize" folder are never touched, and symbolic links are never followed.
*/
class PerlimpinpinGalleryCacheTools {
	private const EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
	/** Extensions of the files found in the generated-image folders (copies can also be AVIF). */
	private const GENERATED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];
	private const MAX_DIRS = 20000;
	private const MAX_SECONDS = 20;

	/**
	* @param \Joomla\Registry\Registry $params Plug-in parameters.
	* @param \Joomla\Input\Input $get Request data.
	* @return array<string,mixed>
	*/
	public static function request($params, $get): array {
		$mode = $get->getString('mode', '');
		try {
			switch ($mode) {
				case 'clear':
					return ['ok' => true] + self::clear($params, $get->getString('folder', ''));
				case 'dirs':
					$r = self::resolve($params, '');
					if ($r === null) {
						return self::fail('PERLIMPINPINGALLERY_CACHE_ERR_FOLDER');
					}
					$list = PerlimpinpinGalleryImageReport::listDirs($r[2], $r[1], self::skipNames($params));
					// only the folders that directly hold images are worth a request; count their images
					$dirs = [];
					$total = 0;
					foreach ($list['dirs'] as $rel) {
						$n = self::countImages($r[1].($rel !== '' ? DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel) : ''));
						if ($n > 0) {
							$dirs[] = $rel;
							$total += $n;
						}
					}
					return ['ok' => true, 'dirs' => $dirs, 'truncated' => $list['truncated'], 'images' => $total];
				case 'regen':
					return ['ok' => true] + self::regenerate($params, $get->getString('folder', ''));
			}
		} catch (\Throwable $e) {
			return self::fail('PERLIMPINPINGALLERY_CACHE_ERR_FAILED');
		}
		return self::fail('PERLIMPINPINGALLERY_CACHE_ERR_FAILED');
	}

	/** Number of image files directly inside a folder. */
	public static function countImages(string $dir): int {
		$n = 0;
		foreach ((array) @scandir($dir) as $entry) {
			if (is_string($entry) && $entry !== '.' && $entry !== '..' && in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), self::EXT, true) && is_file($dir.DIRECTORY_SEPARATOR.$entry)) {
				$n++;
			}
		}
		return $n;
	}

	/** @return array{ok:bool,message:string} */
	private static function fail(string $key): array {
		return ['ok' => false, 'message' => Text::_($key)];
	}

	/** Names of the generated-image folders (thumbnails, previews, watermarked copies). @return array<int,string> */
	private static function generatedNames($params): array {
		$names = [];
		foreach (['folder_thumb' => 'thumb', 'folder_preview' => 'preview', 'folder_watermarked' => 'watermarked'] as $key => $default) {
			$name = trim((string) $params->get($key, $default));
			if ($name === '' || $name === '.' || $name === '..' || !preg_match('#^[A-Za-z0-9._ -]+$#', $name)) {
				$name = $default;
			}
			$names[] = $name;
		}
		return array_values(array_unique($names));
	}

	/** Folders that are not galleries (generated images and full-size copies), in lowercase. @return array<int,string> */
	public static function skipNames($params): array {
		$names = self::generatedNames($params);
		$full = trim((string) $params->get('folder_fullsize', 'fullsize'));
		if ($full !== '') {
			$names[] = $full;
		}
		return array_values(array_unique(array_map('strtolower', $names)));
	}

	/**
	* Image base folder and a sub-folder of it.
	* @return array{0:string,1:string,2:string}|null Relative base, absolute base, absolute folder; null if invalid.
	*/
	public static function resolve($params, string $sub): ?array {
		$base_rel = trim(str_replace('\\', '/', (string) $params->get('base_folder', 'images')), '/');
		if ($base_rel === '' || preg_match('#(^|/)\.\.(/|$)|^[a-zA-Z]:|[^\p{L}\p{N}._\-+ /]#u', $base_rel)) {
			$base_rel = 'images';
		}
		$base = realpath(JPATH_ROOT.'/'.$base_rel);
		if ($base === false || !is_dir($base)) {
			return null;
		}
		$sub = trim(str_replace('\\', '/', $sub), '/');
		if ($sub !== '' && preg_match('#(^|/)\.\.?(/|$)|[^\p{L}\p{N}._\-+ /]#u', $sub)) {
			return null;
		}
		$root = realpath($base.($sub !== '' ? '/'.$sub : ''));
		if ($root === false || !is_dir($root) || ($root !== $base && strpos($root, $base.DIRECTORY_SEPARATOR) !== 0)) {
			return null;
		}
		return [$base_rel, $base, $root];
	}

	/** Folders in which generated images are stored. @return array<int,string> */
	private static function targets($params, int $deadline): array {
		$names = self::generatedNames($params);
		$mode = (string) $params->get('cache_image', 'media');
		$found = [];
		if ($mode === 'source' || $mode === '0') {
			$r = self::resolve($params, '');
			if ($r === null) {
				return [];
			}
			$count = 0;
			$stack = [$r[2]];
			while ($stack !== [] && $count < self::MAX_DIRS && time() < $deadline) {
				$dir = array_pop($stack);
				$list = @scandir($dir);
				if ($list === false) {
					continue;
				}
				foreach ($list as $entry) {
					if ($entry === '.' || $entry === '..') {
						continue;
					}
					$path = $dir.DIRECTORY_SEPARATOR.$entry;
					if (is_link($path) || !is_dir($path)) {
						continue;
					}
					$count++;
					if (in_array($entry, $names, true)) {
						$found[] = $path;  // generated-image folder: emptied, not searched further
					} else {
						$stack[] = $path;
					}
				}
			}
			return $found;
		}
		if ($mode === 'media') {
			$storage = JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.(defined('PERLIMPINPINGALLERY_MEDIA_FOLDER') ? PERLIMPINPINGALLERY_MEDIA_FOLDER : 'perlimpinpingallery');
		} else {
			$storage = (string) Factory::getApplication()->get('cache_path', JPATH_CACHE);
		}
		$real = realpath($storage);
		if ($real === false) {
			return [];
		}
		foreach ($names as $name) {
			$dir = realpath($real.DIRECTORY_SEPARATOR.$name);
			if ($dir !== false && is_dir($dir) && !is_link($real.DIRECTORY_SEPARATOR.$name) && strpos($dir, $real.DIRECTORY_SEPARATOR) === 0) {
				$found[] = $dir;
			}
		}
		return $found;
	}

	/**
	* Deletes the image files of a generated-image folder, then the folders left empty.
	* @param array{files:int,bytes:int} $stat
	*/
	private static function emptyDir(string $dir, array &$stat): void {
		if (is_link($dir)) {
			return;
		}
		$list = @scandir($dir);
		if ($list === false) {
			return;
		}
		foreach ($list as $entry) {
			if ($entry === '.' || $entry === '..') {
				continue;
			}
			$path = $dir.DIRECTORY_SEPARATOR.$entry;
			if (is_link($path)) {
				continue;
			}
			if (is_dir($path)) {
				self::emptyDir($path, $stat);
			} elseif (is_file($path) && in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), self::GENERATED_EXT, true)) {
				$bytes = (int) @filesize($path);
				if (@unlink($path)) {
					$stat['files']++;
					$stat['bytes'] += $bytes;
				}
			}
		}
		@rmdir($dir);  // succeeds only if the folder is now empty
	}

	/** @return array{files:int,bytes:int,folders:int} */
	private static function clear($params, string $sub = ''): array {
		@set_time_limit(120);
		$stat = ['files' => 0, 'bytes' => 0];
		$targets = self::targets($params, time() + 60);
		$sub = trim(str_replace('\\', '/', $sub), '/');
		if ($sub !== '') {
			return self::clearFolder($params, $sub, $targets, $stat);
		}
		foreach ($targets as $dir) {
			self::emptyDir($dir, $stat);
		}
		// the database remembers which previews exist: forget them so that they are rebuilt
		try {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$db->setQuery('DELETE FROM '.$db->quoteName('#__perlimpinpingallery_imageview'))->execute();
		} catch (\Throwable $e) {
			// table missing or not accessible: the files are gone anyway, Perlimpinpin Gallery checks them on the next visit
		}
		return $stat + ['folders' => count($targets)];
	}

	/**
	* Deletes only the generated images that belong to the originals of one folder (and its sub-folders), found through the database.
	* @param array<int,string> $targets Generated-image folders: nothing outside them is ever deleted.
	* @param array{files:int,bytes:int} $stat
	* @return array{files:int,bytes:int,folders:int}
	*/
	private static function clearFolder($params, string $sub, array $targets, array $stat): array {
		$r = self::resolve($params, $sub);
		if ($r === null) {
			throw new \RuntimeException('folder');
		}
		$roots = [];
		foreach ($targets as $dir) {
			$real = realpath($dir);
			if ($real !== false) {
				$roots[] = $real.DIRECTORY_SEPARATOR;
			}
		}
		$db = Factory::getContainer()->get('DatabaseDriver');
		$prefix = $r[2].DIRECTORY_SEPARATOR;
		$like = $db->quote(addcslashes($prefix, '%_\\').'%');
		$cols = ['thumb_fileurl', 'preview_fileurl', 'retina_fileurl', 'watermark_fileurl'];
		$select = 'v.'.$db->quoteName('imageid');
		foreach ($cols as $c) {
			$select .= ', v.'.$db->quoteName($c);
		}
		$db->setQuery(
			'SELECT '.$select.' FROM '.$db->quoteName('#__perlimpinpingallery_imageview').' AS v INNER JOIN '.$db->quoteName('#__perlimpinpingallery_image').' AS i ON i.'.$db->quoteName('imageid').' = v.'.$db->quoteName('imageid')
			.' WHERE i.'.$db->quoteName('fileurl').' LIKE '.$like
		);
		$rows = $db->loadRowList();
		$ids = [];
		foreach ((array) $rows as $row) {
			$ids[(int) $row[0]] = true;
			for ($k = 1; $k <= 4; $k++) {
				$path = $row[$k] ?? null;
				if (!is_string($path) || $path === '' || is_link($path) || !is_file($path)) {
					continue;
				}
				$real = realpath($path);
				if ($real === false || !in_array(strtolower(pathinfo($real, PATHINFO_EXTENSION)), self::GENERATED_EXT, true)) {
					continue;
				}
				foreach ($roots as $root) {
					if (strpos($real, $root) === 0) {
						$bytes = (int) @filesize($real);
						if (@unlink($real)) {
							$stat['files']++;
							$stat['bytes'] += $bytes;
						}
						break;
					}
				}
			}
		}
		foreach (array_chunk(array_keys($ids), 500) as $chunk) {
			$db->setQuery('DELETE FROM '.$db->quoteName('#__perlimpinpingallery_imageview').' WHERE '.$db->quoteName('imageid').' IN ('.implode(',', array_map('intval', $chunk)).')')->execute();
		}
		return $stat + ['folders' => 1];
	}

	/** @return array{images:int,seconds:float} */
	private static function regenerate($params, string $sub): array {
		@set_time_limit(120);
		$r = self::resolve($params, $sub);
		if ($r === null) {
			throw new \RuntimeException('folder');
		}
		require_once dirname(__DIR__).'/fields/constants.php';
		require_once __DIR__.'/core.php';

		$t0 = microtime(true);
		$service = new \PerlimpinpinGalleryServiceParameters();
		$service->setParameters($params);
		$gallery = new \PerlimpinpinGalleryGalleryParameters();
		if ((int) $params->get('use_defaults', 1) !== 0) {
			$gallery->setParameters($params);
		}
		$gallery->depth = 0;  // one request = one folder; sub-folders have their own request
		$config = new \PerlimpinpinGalleryConfigurationParameters($service, $gallery);
		\PerlimpinpinGalleryLogging::setService(new \PerlimpinpinGalleryNoLogging());

		$source = $service->base_folder;
		$sub = trim(str_replace('\\', '/', $sub), '/');
		if ($sub !== '') {
			$source .= DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $sub);
		}

		$db = \PerlimpinpinGalleryDatabase::getDriver();
		$db->setQuery('SELECT '.$db->quoteName('folderid').', '.$db->quoteName('foldertime').', '.$db->quoteName('entitytag').' FROM '.$db->quoteName('#__perlimpinpingallery_folder').' WHERE '.$db->quoteName('folderurl').' = '.$db->quote($source));
		$row = $db->loadRow();
		$folder_params = new \PerlimpinpinGalleryFolderParameters();
		if (!empty($row)) {
			if (\PerlimpinpinGalleryDatabaseTypes::check()) {
				$row = \PerlimpinpinGalleryDatabaseTypes::row($row, array(0));
			}
			list($folder_params->id, $folder_params->time, $folder_params->entity_tag) = $row;
		}

		$generator = new \PerlimpinpinGalleryLocalGallery($config);
		$generator->update($source, $folder_params);

		$images = 0;
		foreach ((array) @scandir($r[2]) as $entry) {
			if (is_string($entry) && is_file($r[2].DIRECTORY_SEPARATOR.$entry) && in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), self::EXT, true)) {
				$images++;
			}
		}
		return ['images' => $images, 'seconds' => round(microtime(true) - $t0, 1)];
	}
}
