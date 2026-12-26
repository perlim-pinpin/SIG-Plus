<?php
/**
* @file
* @brief     sigplus Image Gallery Plus user agent detection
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

/**
* User agent detection and support.
*/
class PerlimpinpinGalleryUserAgent {
	/**
	* True if the user agent is a mobile device.
	*/
	public static function handheld(): bool {
		$params = self::getParameters();
		return (bool) $params->handheld;
	}

	/**
	* Returns the parameters of the user agent.
	*/
	public static function getParameters(): stdClass {
		/** @var ?stdClass */
		static $params = null;
		if (isset($params)) {
			return $params;
		}
		// Client web de l'application Joomla (remplace la classe Browser abandonnée)
		$client = \Joomla\CMS\Factory::getApplication()->client;
		$agent = (string) ($client->userAgent ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));

		$params = new stdClass;
		if (!empty($client->mobile) || stripos($agent, 'mobile') !== false || stripos($agent, 'android') !== false || stripos($agent, 'lumia') !== false) {  // spellchecker: disable-line
			$params->handheld = true;
			$params->browser = (string) ($client->browser ?? '');

			if (stripos($agent, 'ipad') !== false) {
				// iPad
				$params->name = 'ipad';
			} elseif (stripos($agent, 'iphone') !== false) {
				// iPhone
				$params->name = 'iphone';
			} elseif (stripos($agent, 'ipod') !== false) {
				// iPod
				$params->name = 'ipod';
			} elseif (stripos($agent, 'iemobile') !== false) {  // spellchecker: disable-line
				// Modern mobile Internet Explorer
				$params->name = 'iemobile';  // spellchecker: disable-line
			} elseif (stripos($agent, 'WPDesktop') !== false) {
				// Modern mobile Internet Explorer on Lumia Windows Phone  // spellchecker: disable-line
				$params->name = 'ie';
			} elseif (stripos($agent, 'android') !== false) {
				// Android device
				$params->name = 'android';

				// find model and build, parse e.g. "Android 2.1-update1; en-us; Nexus One Build/FRF91"
				$regex = '#android\s+(\d+\.\d+(?:-update\d+)?)(?:;\s+([a-z]{2}-[a-z]{2}))?(?:;\s+(.*?)\s+build/(\w+))?#i';
				$matches = array();

				if (preg_match($regex, $agent, $matches)) {
					$params->version = $matches[1];  // e.g. "2.1-update1"
					if (!empty($matches[2])) {
						$params->language = $matches[2];  // e.g. "en-us"
					}
					if (!empty($matches[3])) {
						$params->model = $matches[3];  // e.g. "Nexus One"
					}
					if (!empty($matches[4])) {
						$params->build = $matches[4];  // e.g. "FRF91"
					}
				}
			}
		} else {
			$params->handheld = false;
		}

		return $params;
	}
}
