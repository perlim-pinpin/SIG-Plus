<?php
/**
* @file
* @brief     sigplus Image Gallery Plus Fancybox 3 local copy installer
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
defined('_JEXEC') or die('Restricted access');

/**
* Downloads Fancybox 3 from cdnjs into media/perlimpinpingallery-fancybox3 on the site.
*
* Fancybox 3 is not part of the Perlimpinpin Gallery package: its licence (GPLv3 for open source use, commercial licence for
* commercial use) is the responsibility of the site owner, and the files are fetched only at installation time or
* when the administrator asks for it.
*/
final class PerlimpinpinGalleryFancyboxInstaller {
	public const VERSION = '3.5.7';
	public const FOLDER = 'media/perlimpinpingallery-fancybox3';
	public const SOURCE = 'https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7/';

	/** Expected files with a text that must appear in them and a minimum size, to reject error pages. */
	private const FILES = [
		'jquery.fancybox.min.js' => ['marker' => 'fancyBox v3', 'min' => 20000],
		'jquery.fancybox.min.css' => ['marker' => '.fancybox-container', 'min' => 3000],
	];

	/**
	* SHA-384 digests (base64, for the integrity attribute of the page) of the official Fancybox 3.5.7 files, as published in the fancyapps/fancybox
	* release and served unchanged by cdnjs. A downloaded file with another digest is refused.
	*/
	public const INTEGRITY = [
		'jquery.fancybox.min.js' => 'Zm+UU4tdcfAm29vg+MTbfu//q5B/lInMbMCr4T8c9rQFyOv6PlfQYpB5wItcXWe7',
		'jquery.fancybox.min.css' => 'Q8BgkilbsFGYNNiDqJm69hvDS7NCJWOodvfK/cwTyQD4VQA0qKzuPpvqNER1UC0F',
	];

	/**
	* The same SHA-384 digests written in hexadecimal, used to check a downloaded file (hash() returns hexadecimal
	* by default, so no encoding function is needed). Both lists describe the same two files.
	*/
	public const SHA384_HEX = [
		'jquery.fancybox.min.js' => '666f94538b5d71f026dbdbe0f8c4db7eefffab907f9489cc6cc0abe13f1cf6b405c8ebfa3e57d0629079c08b5c5d67bb',
		'jquery.fancybox.min.css' => '43c06092295bb0519834d883a899baf61bc34bb3422563a876f7cafdcc13c900f8550034a8acee3e9bea344475502d05',
	];

	/**
	* Absolute path of the local folder, with a trailing separator.
	*/
	public static function folder(?string $root = null): string {
		$root = $root ?? (defined('JPATH_ROOT') ? JPATH_ROOT : '');
		return rtrim($root, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, self::FOLDER).DIRECTORY_SEPARATOR;
	}

	/**
	* Whether both Fancybox 3 files are present on the site.
	*/
	public static function isInstalled(?string $root = null): bool {
		$folder = self::folder($root);
		foreach (array_keys(self::FILES) as $name) {
			if (!is_file($folder.$name)) {
				return false;
			}
		}
		return true;
	}

	/**
	* Downloads the two files and writes them only when both are valid.
	*
	* @param string|null $source Folder URL to download from (cdnjs by default; a file:// URL is accepted for tests).
	* @return array{ok: bool, code: string} code is one of: ok, download, invalid, write.
	*/
	public static function install(?string $source = null, ?string $root = null): array {
		$source = rtrim($source ?? self::SOURCE, '/').'/';

		$contents = [];
		foreach (self::FILES as $name => $check) {
			$data = self::fetch($source.$name);
			if ($data === null || $data === '') {
				return ['ok' => false, 'code' => 'download'];
			}
			if (strlen($data) < $check['min'] || strpos($data, $check['marker']) === false) {
				return ['ok' => false, 'code' => 'invalid'];
			}
			if (!hash_equals(self::SHA384_HEX[$name], hash('sha384', $data))) {
				return ['ok' => false, 'code' => 'invalid'];
			}
			$contents[$name] = $data;
		}

		$folder = self::folder($root);
		if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
			return ['ok' => false, 'code' => 'write'];
		}
		foreach ($contents as $name => $data) {
			$tmp = $folder.$name.'.tmp';
			if (@file_put_contents($tmp, $data) === false || !@rename($tmp, $folder.$name)) {
				@unlink($tmp);
				return ['ok' => false, 'code' => 'write'];
			}
		}
		@file_put_contents($folder.'index.html', "<!DOCTYPE html><title></title>\n");
		@file_put_contents(
			$folder.'LICENSE-fancybox.txt',
			"fancyBox v".self::VERSION." (c) fancyApps, https://fancyapps.com/fancybox/\n"
			."Licensed GPLv3 for open source use or fancyBox Commercial License for commercial use.\n"
			."Downloaded from ".self::SOURCE." by Perlimpinpin Gallery. The site owner is responsible for holding the licence that fits the site.\n"
		);
		return ['ok' => true, 'code' => 'ok'];
	}

	/**
	* Reads a URL; returns null on any failure.
	*/
	private static function fetch(string $url): ?string {
		if (stripos($url, 'https://') === 0 && function_exists('curl_init')) {
			$curl = curl_init($url);
			if ($curl !== false) {
				curl_setopt_array($curl, [
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_MAXREDIRS => 3,
					CURLOPT_CONNECTTIMEOUT => 10,
					CURLOPT_TIMEOUT => 25,
					CURLOPT_USERAGENT => 'Perlimpinpin Gallery',
				]);
				$data = curl_exec($curl);
				$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
				curl_close($curl);
				if (is_string($data) && $status === 200) {
					return $data;
				}
			}
		}
		if (stripos($url, 'https://') === 0 && !in_array('https', stream_get_wrappers(), true)) {
			return null;
		}
		$context = stream_context_create(['http' => ['timeout' => 25, 'user_agent' => 'Perlimpinpin Gallery', 'follow_location' => 1]]);
		$data = @file_get_contents($url, false, $context);
		return is_string($data) ? $data : null;
	}
}
