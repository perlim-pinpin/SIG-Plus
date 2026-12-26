<?php
/**
* @file
* @brief     sigplus Image Gallery Plus scrollplus manual slider engine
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
* Support class for the scrollplus manual slider engine, written in plain JavaScript.
* @see https://hunyadi.info.hu/projects/scrollplus/
*/
class PerlimpinpinGalleryScrollPlusRotatorEngine extends PerlimpinpinGalleryRotatorEngine {
	public function getIdentifier(): string {
		return 'scrollplus';
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// get engine helper
		$instance = PerlimpinpinGalleryEngineServices::instance();

		// set rotator engine options
		$js_params = array();
		$js_params['orientation'] = $params->rotator_orientation;
		$js_params = array_merge($js_params, $params->rotator_params);
		$js_params = json_encode($js_params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$selector = json_encode("{$selector}", JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		// add document loaded event script
		$script = "new ScrollPlus(document.querySelector({$selector}), {$js_params});";
		$instance->addOnReadyScript($script);
	}
}
