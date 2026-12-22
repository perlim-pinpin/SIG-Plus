<?php
/**
* @file
* @brief    sigplus Image Gallery Plus captionplus image caption engine
* @author   Levente Hunyadi
* @version  1.41.6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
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
		$js_params = json_encode($js_params);
		$selector = json_encode($selector);

		// add document loaded event script with parameters
		$script = "CaptionPlus.bind(document.querySelector({$selector}), {$js_params});";
		$instance = SigPlusNovoEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
