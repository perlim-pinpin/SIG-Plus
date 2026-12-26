<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla: photo map (GPS coordinates read from the EXIF data of the gallery images)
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

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/**
* Finds the images of a gallery that carry GPS coordinates. Original images are only read, never modified.
*/
final class PerlimpinpinGalleryPhotoMap
{
	/** Maximum number of images examined and shown on the map. */
	public const MAX_PHOTOS = 300;

	/**
	* Converts one EXIF rational such as "46/1" or "3017/100" into a number.
	* @param mixed $value
	*/
	private static function fraction($value): float {
		$parts = explode('/', (string) $value);
		if (count($parts) === 2 && (float) $parts[1] != 0.0) {
			return (float) $parts[0] / (float) $parts[1];
		}
		return (float) $parts[0];
	}

	/**
	* Latitude and longitude [degrees] stored in an image file, or null if it has none.
	* @return ?array{float,float}
	*/
	public static function coordinates(string $file): ?array {
		if (!function_exists('exif_read_data')) {
			return null;
		}
		$exif = @exif_read_data($file, null, true);
		if (!is_array($exif) || empty($exif['GPS']['GPSLatitude']) || empty($exif['GPS']['GPSLongitude'])) {
			return null;
		}
		$lat = $exif['GPS']['GPSLatitude'];
		$lon = $exif['GPS']['GPSLongitude'];
		if (!is_array($lat) || !is_array($lon) || count($lat) < 3 || count($lon) < 3) {
			return null;
		}
		$lati = self::fraction($lat[0]) + self::fraction($lat[1]) / 60.0 + self::fraction($lat[2]) / 3600.0;
		$loni = self::fraction($lon[0]) + self::fraction($lon[1]) / 60.0 + self::fraction($lon[2]) / 3600.0;
		if (($exif['GPS']['GPSLatitudeRef'] ?? 'N') === 'S') {
			$lati = -$lati;
		}
		if (($exif['GPS']['GPSLongitudeRef'] ?? 'E') === 'W') {
			$loni = -$loni;
		}
		if (abs($lati) > 90.0 || abs($loni) > 180.0 || ($lati == 0.0 && $loni == 0.0)) {
			return null;  // not a usable position
		}
		return [round($lati, 6), round($loni, 6)];
	}

	/**
	* Photos of a gallery that have coordinates.
	* @param array<PerlimpinpinGalleryGalleryImage> $images Gallery images.
	* @param string $root File system path of the Joomla root folder.
	* @param string $base_path URL path of the Joomla root (empty on a site at the domain root).
	* @return array<int,array{lat:float,lon:float,thumb:string,full:string,title:string}>
	*/
	public static function collect(array $images, string $root, string $base_path = ''): array {
		$real_root = realpath($root);
		$photos = [];
		if ($real_root === false) {
			return $photos;
		}
		foreach (array_slice($images, 0, self::MAX_PHOTOS) as $image) {
			$url_path = rawurldecode((string) parse_url((string) $image->file_url, PHP_URL_PATH));
			if ($base_path !== '' && strpos($url_path, $base_path.'/') === 0) {
				$url_path = substr($url_path, strlen($base_path));
			}
			if (!preg_match('#\.jpe?g$#i', $url_path) || strpos($url_path, '..') !== false) {
				continue;  // EXIF positions exist in JPEG files only
			}
			$file = realpath($real_root.$url_path);
			if ($file === false || strpos($file, $real_root.DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
				continue;
			}
			$position = self::coordinates($file);
			if ($position === null) {
				continue;
			}
			$photos[] = [
				'lat' => $position[0],
				'lon' => $position[1],
				'thumb' => (string) $image->thumb_url,
				'full' => (string) $image->file_url,
				'title' => trim(strip_tags((string) ($image->title ?? ''))),
			];
		}
		return $photos;
	}
}
