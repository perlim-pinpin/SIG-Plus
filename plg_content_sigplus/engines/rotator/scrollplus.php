<?php
/**
* @file
* @brief    sigplus Image Gallery Plus scrollplus manual slider engine
* @author   Levente Hunyadi
* @version  1.20.5
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
*/

declare(strict_types=1);

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/**
* Support class for the scrollplus manual slider engine, written in plain JavaScript.
* @see https://hunyadi.info.hu/projects/scrollplus/
*/
class SigPlusNovoScrollPlusRotatorEngine extends SigPlusNovoRotatorEngine {
	public function getIdentifier(): string {
		return 'scrollplus';
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, SigPlusNovoGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// get engine helper
		$instance = SigPlusNovoEngineServices::instance();

		// set rotator engine options
		$js_params = array();
		$js_params['orientation'] = $params->rotator_orientation;
		$js_params = array_merge($js_params, $params->rotator_params);
		$js_params = json_encode($js_params);
		$selector = json_encode("{$selector}");

		// add document loaded event script
		$script = "new ScrollPlus(document.querySelector({$selector}), {$js_params});";
		$instance->addOnReadyScript($script);
	}
}
