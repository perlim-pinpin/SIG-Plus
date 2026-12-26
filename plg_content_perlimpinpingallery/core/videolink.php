<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla: links to YouTube and Vimeo videos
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

/**
* Recognizes the address of a YouTube or Vimeo video and gives the address of its embedded player.
*
* Only the addresses that this class builds are ever put in a page: the player of YouTube is the "no cookie" one
* (youtube-nocookie.com) and the one of Vimeo asks not to track the visitor (dnt=1). Nothing is loaded from these sites
* before the visitor asks for the video (see media/js/extvideo.js).
*/
class PerlimpinpinGalleryVideoLink {
	/**
	* @param string $url An address that a user wrote, e.g. https://youtu.be/dQw4w9WgXcQ or https://vimeo.com/76979871.
	* @return ?array{service:string,embed:string} The service ("youtube" or "vimeo") and the address of the player, or null if the address is not one of a video.
	*/
	public static function parse(string $url): ?array {
		$url = trim($url);
		if (!preg_match('~^https?://([^/?#]+)(/[^?#]*)?(?:\?([^#]*))?~i', $url, $match)) {
			return null;
		}
		$host = strtolower($match[1]);
		if (strpos($host, '@') !== false || strpos($host, ':') !== false) {  // no user name, no port
			return null;
		}
		$host = preg_replace('/^(?:www|m|music)\./', '', $host);
		$path = isset($match[2]) ? $match[2] : '';
		$query = array();
		if (isset($match[3])) {
			parse_str($match[3], $query);
		}

		if ($host === 'youtu.be') {
			$id = ltrim($path, '/');
		} elseif ($host === 'youtube.com' || $host === 'youtube-nocookie.com') {
			$id = null;
			if ($path === '/watch') {
				$id = isset($query['v']) && is_string($query['v']) ? $query['v'] : null;
			} elseif (preg_match('~^/(?:embed|shorts|live|v)/([^/?#]+)~', $path, $part)) {
				$id = $part[1];
			}
		} elseif ($host === 'vimeo.com' || $host === 'player.vimeo.com') {
			$video = null;
			$hash = isset($query['h']) && is_string($query['h']) ? $query['h'] : null;
			if (preg_match('~^/(?:video/)?(\d{1,12})(?:/([0-9a-f]{6,20}))?/?$~i', $path, $part)) {
				$video = $part[1];
				if (isset($part[2])) {
					$hash = $part[2];
				}
			}
			if ($video === null) {
				return null;
			}
			$embed = 'https://player.vimeo.com/video/'.$video.'?dnt=1&autoplay=1';
			if ($hash !== null && preg_match('/^[0-9a-f]{6,20}$/i', $hash)) {
				$embed .= '&h='.$hash;
			}
			return array('service' => 'vimeo', 'embed' => $embed);
		} else {
			return null;
		}

		if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) {
			return null;
		}
		$embed = 'https://www.youtube-nocookie.com/embed/'.$id.'?rel=0&autoplay=1&playsinline=1';
		$start = self::getStartSeconds($query);
		if ($start > 0) {
			$embed .= '&start='.$start;
		}
		return array('service' => 'youtube', 'embed' => $embed);
	}

	/**
	* Start time in seconds from "t=90", "t=90s", "t=1m30s" or "start=90".
	* @param array<mixed> $query
	*/
	private static function getStartSeconds(array $query): int {
		foreach (array('t', 'start') as $key) {
			if (!isset($query[$key]) || !is_string($query[$key])) {
				continue;
			}
			$value = strtolower($query[$key]);
			if (preg_match('/^\d{1,6}s?$/', $value)) {
				return (int) $value;
			}
			if (preg_match('/^(?:(\d{1,3})h)?(?:(\d{1,3})m)?(?:(\d{1,3})s)?$/', $value, $part) && $value !== '') {
				return ((int) ($part[1] ?? 0)) * 3600 + ((int) ($part[2] ?? 0)) * 60 + ((int) ($part[3] ?? 0));
			}
		}
		return 0;
	}
}
