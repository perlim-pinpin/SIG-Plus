<?php
/**
* @file
* @brief     sigplus Image Gallery Plus captionplus image caption engine
* @package   SIG-Plus (plg_content_sigplus)
* @version   1.62.3
* @author    Levente Hunyadi (original work)
* @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @copyright (C) 2009-2026 Levente Hunyadi (original work)
* @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see       https://hunyadi.info.hu/projects/sigplus (original project)
* @link      https://github.com/perlim-pinpin/SIG-Plus
* @link      https://www.perlimpinpin.fr/software/sig-plus
*/

/*
* SIG-Plus (sigplus Image Gallery Plus) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* SIG-Plus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* SIG-Plus is distributed in the hope that it will be useful,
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
* Support class for the engine captionplus.
* @see https://hunyadi.info.hu/projects/
*/
class SigPlusNovoCaptionPlusCaptionEngine extends SigPlusNovoCaptionEngine {
	public function getIdentifier(): string {
		return 'captionplus';
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, SigPlusNovoGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// build rotator engine options
		$js_params = array();
		$js_params['download'] = $params->lightbox === null;  // show icon to download full-size image when there is no lightbox engine
		switch ($params->caption_position) {
			case 'below': case 'above':
				$js_params['overlay'] = false;
				break;
			default:
				$js_params['overlay'] = true;
				break;
		}
		switch ($params->caption_position) {
			case 'overlay-top': case 'above':
				$js_params['position'] = 'top';
				break;
			default:
				$js_params['position'] = 'bottom';
				break;
		}
		$js_params['visibility'] = $params->caption_visibility;
		$js_params = array_merge($js_params, $params->caption_params);
		$js_params = json_encode($js_params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$selector = json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		// add document loaded event script with parameters
		$script = "CaptionPlus.bind(document.querySelector({$selector}), {$js_params});";
		$instance = SigPlusNovoEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
