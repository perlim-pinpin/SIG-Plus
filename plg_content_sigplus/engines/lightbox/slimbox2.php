<?php
/**
* @file
* @brief    sigplus Image Gallery Plus Slimbox2 lightweight pop-up window engine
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
* Support class for jQuery-based Slimbox2 pop-up window engine.
* @see https://fancybox.net
*/
class SigPlusNovoSlimbox2LightboxEngine extends SigPlusNovoLightboxEngine {
	public function getIdentifier(): string {
		return 'slimbox2';
	}

	public function getLibrary(): string {
		return 'jquery';
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, SigPlusNovoGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// build lightbox engine options
		$js_params = array();
		$js_params['loop'] = $params->loop;
		$js_params = array_merge($js_params, $params->lightbox_params);

		// add document loaded event script with parameters
		$script =
			'(function ($) {'.PHP_EOL.
			'    if (!/android|iphone|ipod|series60|symbian|windows ce|blackberry/i.test(navigator.userAgent)) {'.PHP_EOL.  // spellchecker: disable-line
			'        var items = $('.json_encode($selector).');'.PHP_EOL.
			'        items.slimbox('.json_encode($js_params, JSON_FORCE_OBJECT).');'.PHP_EOL.
			'    }'.PHP_EOL.
			'})(jQuery);';
		$instance = SigPlusNovoEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
