<?php
/**
* @file
* @brief     sigplus Image Gallery Plus report of problematic images (read-only scan)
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

\defined('_JEXEC') or die;

/**
* Read-only scan of an image folder: lists unreadable or incomplete files, files whose extension does not match their real
* format (e.g. a PNG named *.jpg), originals that are too heavy and originals that are too large. Nothing is modified.
*/
class PerlimpinpinGalleryImageReport {
	/** Extensions looked at (lowercase). */
	private const EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
	private const MAX_FILES = 30000;
	private const MAX_SECONDS = 20;
	private const MAX_ROWS = 300;

	/**
	* @param string $root Absolute path of the folder to scan (must exist).
	* @param string $base Absolute path under which paths are shown.
	* @param array<int,string> $skip Folder names that are not scanned (generated thumbnails, previews...).
	* @param int $max_bytes Heaviest acceptable file, in bytes.
	* @param int $max_side Largest acceptable width or height, in pixels.
	* @param bool $recursive False: only the files directly in $root, starting at image number $offset (the key 'next' then tells where to go on if time ran out).
	* @param int $offset Number of images to skip (non-recursive mode).
	* @return array<string,mixed>
	*/
	public static function scan(string $root, string $base, array $skip, int $max_bytes, int $max_side, bool $recursive = true, int $offset = 0): array {
		$start = microtime(true);
		$mem = self::memoryLimit();
		$out = ['scanned' => 0, 'truncated' => false, 'unreadable' => [], 'misnamed' => [], 'heavy' => [], 'large' => [], 'both' => [], 'count' => ['unreadable' => 0, 'misnamed' => 0, 'heavy' => 0, 'large' => 0, 'both' => 0]];
		$types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

		if ($recursive) {
			$source = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
				new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
				static function (\SplFileInfo $f) use ($skip): bool {
					if ($f->isLink()) {
						return false;
					}
					return !$f->isDir() || !in_array(strtolower($f->getFilename()), $skip, true);
				}
			));
		} else {
			$names = (array) @scandir($root);
			natcasesort($names);
			$list = [];
			foreach ($names as $name) {
				$path = $root.DIRECTORY_SEPARATOR.$name;
				if (in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EXT, true) && is_file($path) && !is_link($path)) {
					$list[] = new \SplFileInfo($path);
				}
			}
			$source = array_slice($list, max(0, $offset));
			$out['next'] = null;
		}
		$position = max(0, $offset);

		foreach ($source as $file) {
			/** @var \SplFileInfo $file */
			if (!$file->isFile()) {
				continue;
			}
			$ext = strtolower($file->getExtension());
			if (!in_array($ext, self::EXT, true)) {
				continue;
			}
			if (++$out['scanned'] > self::MAX_FILES || ($out['scanned'] > 1 && microtime(true) - $start > self::MAX_SECONDS)) {  // at least one image per call, so that a resumed scan always moves forward
				$out['scanned']--;
				if ($recursive) {
					$out['truncated'] = true;
				} else {
					$out['next'] = $position;
				}
				break;
			}
			$position++;

			$path = $file->getPathname();
			$rel = ltrim(str_replace('\\', '/', substr($path, strlen($base))), '/');
			$bytes = (int) $file->getSize();
			$info = @getimagesize($path);

			if ($info === false || !isset($types[$info[2]])) {
				self::add($out, 'unreadable', ['path' => $rel, 'bytes' => $bytes, 'why' => $bytes === 0 ? 'empty' : 'format']);
				continue;
			}
			$real = $types[$info[2]];
			if (self::truncated($path, $real, $bytes)) {
				self::add($out, 'unreadable', ['path' => $rel, 'bytes' => $bytes, 'why' => 'incomplete']);
				continue;
			}
			$norm = $ext === 'jpeg' ? 'jpg' : $ext;
			if ($norm !== $real) {
				self::add($out, 'misnamed', ['path' => $rel, 'bytes' => $bytes, 'ext' => $ext, 'real' => $real]);
			}
			$is_heavy = $bytes > $max_bytes;
			$need = (int) $info[0] * (int) $info[1] * 5;  // approximate memory needed by GD to decode the image
			$why = max((int) $info[0], (int) $info[1]) > $max_side ? 'size' : ($mem > 0 && $need > $mem * 0.7 ? 'memory' : '');
			$row = ['path' => $rel, 'bytes' => $bytes, 'w' => (int) $info[0], 'h' => (int) $info[1], 'why' => $why];
			if ($is_heavy && $why !== '') {  // several problems at once: one card of its own
				self::add($out, 'both', $row);
			} elseif ($is_heavy) {
				self::add($out, 'heavy', $row);
			} elseif ($why !== '') {
				self::add($out, 'large', $row);
			}
		}

		foreach (['unreadable', 'misnamed', 'heavy', 'large', 'both'] as $k) {
			if ($k === 'heavy' || $k === 'both') {
				usort($out[$k], static fn ($a, $b) => $b['bytes'] <=> $a['bytes']);
			} elseif ($k === 'large') {
				usort($out[$k], static fn ($a, $b) => $b['w'] * $b['h'] <=> $a['w'] * $a['h']);
			}
		}
		$out['seconds'] = round(microtime(true) - $start, 1);
		return $out;
	}

	/**
	* All sub-folders of $root (paths relative to $base, $root itself first), without links and without generated image folders.
	* @param array<int,string> $skip
	* @return array{dirs:array<int,string>,truncated:bool}
	*/
	public static function listDirs(string $root, string $base, array $skip): array {
		$rel = static fn (string $path): string => ltrim(str_replace('\\', '/', substr($path, strlen($base))), '/');
		$dirs = [$rel($root)];
		$truncated = false;
		$iterator = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
			new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
			static function (\SplFileInfo $f) use ($skip): bool {
				return $f->isDir() && !$f->isLink() && !in_array(strtolower($f->getFilename()), $skip, true);
			}
		), \RecursiveIteratorIterator::SELF_FIRST);
		foreach ($iterator as $dir) {
			if (count($dirs) >= 20000) {
				$truncated = true;
				break;
			}
			$dirs[] = $rel($dir->getPathname());
		}
		natcasesort($dirs);
		return ['dirs' => array_values($dirs), 'truncated' => $truncated];
	}

	/** @param array<string,mixed> $out */
	private static function add(array &$out, string $kind, array $row): void {
		$out['count'][$kind]++;
		if (count($out[$kind]) < self::MAX_ROWS) {
			$out[$kind][] = $row;
		}
	}

	/** Detects a file whose end is missing (interrupted upload): JPEG without end marker, PNG without IEND chunk. */
	private static function truncated(string $path, string $real, int $bytes): bool {
		if ($real !== 'jpg' && $real !== 'png') {
			return false;
		}
		$h = @fopen($path, 'rb');
		if ($h === false) {
			return false;
		}
		fseek($h, max(0, $bytes - 64));
		$tail = (string) fread($h, 64);
		fclose($h);
		if ($real === 'jpg') {
			return substr(rtrim($tail, chr(0)), -2) !== chr(255).chr(217);  // end-of-image marker (bytes 255, 217)
		}
		return strpos($tail, 'IEND') === false;
	}

	/** PHP memory limit in bytes (0 if unlimited or unknown). */
	private static function memoryLimit(): int {
		$v = trim((string) ini_get('memory_limit'));
		if ($v === '' || $v === '-1') {
			return 0;
		}
		$n = (float) $v;
		switch (strtolower(substr($v, -1))) {
			case 'g': $n *= 1024;  // no break
			case 'm': $n *= 1024;  // no break
			case 'k': $n *= 1024;
		}
		return (int) $n;
	}

	/**
	* Handles a report request (folder, maxmb, maxpx) and returns the data to send back as JSON.
	* @param \Joomla\Registry\Registry $params Plug-in parameters.
	* @param object $post Input object with getString() and getInt().
	* @return array<string,mixed>
	*/
	public static function request($params, $post): array {

		// base folder: the folder set in the plug-in (relative to the site root), otherwise "images"
		$base_rel = trim(str_replace('\\', '/', (string) $params->get('base_folder', 'images')), '/');
		if ($base_rel === '' || preg_match('#(^|/)\.\.(/|$)|^[a-zA-Z]:|[^\p{L}\p{N}._\-+ /]#u', $base_rel)) {
			$base_rel = 'images';
		}
		$base = realpath(JPATH_ROOT.'/'.$base_rel);
		if ($base === false || !is_dir($base)) {
			return ['ok' => false, 'message' => \Joomla\CMS\Language\Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
		}

		// sub-folder typed by the administrator: letters, digits and . _ - + space; no ".."
		$sub = trim(str_replace('\\', '/', $post->getString('folder', '')), '/');
		if ($sub !== '' && preg_match('#(^|/)\.\.?(/|$)|[^\p{L}\p{N}._\-+ /]#u', $sub)) {
			return ['ok' => false, 'message' => \Joomla\CMS\Language\Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
		}
		$root = realpath($base.($sub !== '' ? '/'.$sub : ''));
		if ($root === false || !is_dir($root) || ($root !== $base && strpos($root, $base.DIRECTORY_SEPARATOR) !== 0)) {
			return ['ok' => false, 'message' => \Joomla\CMS\Language\Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
		}

		$mb = max(0.1, min(200.0, (float) str_replace(',', '.', (string) $post->getString('maxmb', '5'))));
		$px = max(100, min(20000, $post->getInt('maxpx', 4000)));
		$skip = array_values(array_unique(array_map('strtolower', array_filter([
			(string) $params->get('folder_thumb', 'thumb'),
			(string) $params->get('folder_preview', 'preview'),
			(string) $params->get('folder_fullsize', 'fullsize'),
			(string) $params->get('folder_watermarked', 'watermarked'),
		]))));

		$mode = $post->getString('mode', '');
		if ($mode === 'dirs') {
			try {
				return ['ok' => true] + self::listDirs($root, $base, $skip);
			} catch (\Throwable $e) {
				return ['ok' => false, 'message' => \Joomla\CMS\Language\Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
			}
		}

		try {
			$r = $mode === 'dir'
				? self::scan($root, $base, $skip, (int) ($mb * 1048576), $px, false, $post->getInt('offset', 0))
				: self::scan($root, $base, $skip, (int) ($mb * 1048576), $px);
		} catch (\Throwable $e) {
			return ['ok' => false, 'message' => \Joomla\CMS\Language\Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
		}

		// paths are relative to $base; links point to the same folder on the site
		$r['ok'] = true;
		$r['url'] = \Joomla\CMS\Uri\Uri::root().$base_rel.'/';
		return $r;
	}

}
