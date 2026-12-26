<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla: download of a whole gallery as one ZIP archive
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
*/

/*
* Perlimpinpin Gallery (derived from sigplus Image Gallery Plus by Levente Hunyadi) for Joomla 5/6
* Copyright (C) 2026 perlimpinpin.fr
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

/** Largest number of images in a ZIP archive of a gallery. */
define('PERLIMPINPINGALLERY_ZIP_MAX_FILES', 500);
/** Largest total size [bytes] of the images in a ZIP archive of a gallery (500 MiB). */
define('PERLIMPINPINGALLERY_ZIP_MAX_BYTES', 524288000);
/** Number of reduced images made by one request when a ZIP archive is prepared (the progress page then reloads). */
define('PERLIMPINPINGALLERY_ZIP_BATCH', 12);

/**
* Triggered when the ZIP archive of a gallery cannot be created or is too large.
*/
class PerlimpinpinGalleryZipDownloadException extends PerlimpinpinGalleryException {
	public function __construct() {
		parent::__construct('PERLIMPINPINGALLERY_EXCEPTION_DOWNLOAD_ZIP');
	}
}

/**
* Builds the ZIP archive that holds the original images of a gallery.
*/
class PerlimpinpinGalleryZip {
	/**
	* Whether the PHP extension that writes ZIP archives is available.
	*/
	public static function isAvailable(): bool {
		return class_exists('ZipArchive');
	}

	/**
	* Name of an image inside the archive: its path relative to the gallery folder, with forward slashes.
	* An image outside the folder, or a path with parent-folder components, is stored under its file name only.
	*/
	public static function entryName(string $file, string $folder): string {
		$file = str_replace('\\', '/', $file);
		$folder = rtrim(str_replace('\\', '/', $folder), '/');
		$name = basename($file);
		if ($folder !== '' && strncmp($file, $folder.'/', strlen($folder) + 1) === 0) {
			$relative = substr($file, strlen($folder) + 1);
			if ($relative !== '' && preg_match('#(^|/)\.\.?(/|$)#', $relative) !== 1) {
				$name = $relative;
			}
		}
		$name = preg_replace('/[[:cntrl:]]/', '', $name) ?? $name;
		return ltrim($name, '/');
	}

	/**
	* File name suggested to the browser for the archive, based on the name of the gallery folder and on the version of the images (original, web, avif...).
	*/
	public static function downloadName(string $folder, string $option = 'original'): string {
		$base = basename(rtrim(str_replace('\\', '/', $folder), '/'));
		$base = preg_replace('/[^\p{L}\p{N}._ ()+,@-]/u', '_', $base) ?? '';
		$base = trim($base, ' ._');
		// the archives of the same gallery do not share a name: the original images keep the plain name, the other versions add theirs
		$suffix = $option !== 'original' ? '-'.preg_replace('/[^a-z0-9-]/', '', strtolower($option)) : '';
		$base = $suffix !== '' ? rtrim($base, '-') : $base;  // no double dash before the version
		return ($base !== '' ? $base : 'gallery').$suffix.'.zip';
	}

	/**
	* Writes a ZIP archive to a temporary file.
	* Images are stored without compression, as JPEG, PNG and WebP files do not shrink any further.
	* @param array<string,string> $entries Archive entry name (value) for each existing file path (key).
	* @return string Path of the temporary file, which the caller must delete.
	* @throws PerlimpinpinGalleryZipDownloadException when there are too many images, they are too large, or the archive cannot be written.
	*/
	public static function create(array $entries, int $max_files = PERLIMPINPINGALLERY_ZIP_MAX_FILES, int $max_bytes = PERLIMPINPINGALLERY_ZIP_MAX_BYTES): string {
		if (!self::isAvailable() || count($entries) === 0 || count($entries) > $max_files) {
			throw new PerlimpinpinGalleryZipDownloadException();
		}
		$total = 0;
		foreach (array_keys($entries) as $path) {
			$size = @filesize((string) $path);
			if ($size === false) {
				throw new PerlimpinpinGalleryZipDownloadException();
			}
			$total += $size;
			if ($total > $max_bytes) {
				throw new PerlimpinpinGalleryZipDownloadException();
			}
		}

		$temp = tempnam(sys_get_temp_dir(), 'perlimpinpingallery');
		if ($temp === false) {
			throw new PerlimpinpinGalleryZipDownloadException();
		}
		$zip = new ZipArchive();
		if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
			@unlink($temp);
			throw new PerlimpinpinGalleryZipDownloadException();
		}
		$used = array();
		foreach ($entries as $path => $name) {
			$unique = $name;
			for ($n = 2; isset($used[strtolower($unique)]); $n++) {  // two images must not share a name
				$dot = strrpos($name, '.');
				$unique = $dot !== false && $dot > 0 ? substr($name, 0, $dot).'-'.$n.substr($name, $dot) : $name.'-'.$n;
			}
			$used[strtolower($unique)] = true;
			if (!$zip->addFile((string) $path, $unique)) {
				$zip->close();
				@unlink($temp);
				throw new PerlimpinpinGalleryZipDownloadException();
			}
			$zip->setCompressionName($unique, ZipArchive::CM_STORE);
		}
		if (!$zip->close() || !is_file($temp)) {
			@unlink($temp);
			throw new PerlimpinpinGalleryZipDownloadException();
		}
		return $temp;
	}
}
