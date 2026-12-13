<?php
/**
* @file
* @brief    sigplus Image Gallery Plus Fancybox lightweight pop-up window engine
* @author   Levente Hunyadi
* @version  1.14.5
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
*/

declare(strict_types=1);

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/**
* Support class for jQuery-based Fancybox pop-up window engine.
* @see https://fancybox.net
*/
class SigPlusNovoFancyboxLightboxEngine extends SigPlusNovoLightboxEngine {
	public function getIdentifier(): string {
		return 'fancybox';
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
		$js_params['cyclic'] = $params->loop;
		$js_params['autoScale'] = $params->lightbox_autofit;
		$js_params['centerOnScroll'] = $params->lightbox_autocenter;
		$js_params = array_merge($js_params, $params->lightbox_params);

		// add document loaded event script with parameters
		$selector = json_encode($selector);
		$js_params = json_encode($js_params, JSON_FORCE_OBJECT);

		$script = "(function ($) {".
			"var anchors = $({$selector});".
			"var data = $.makeArray(anchors).map(function (anchor) {".
				"return { href: $(anchor).attr('href'), title: $('img', anchor).attr('alt') };".
			"});".
			"anchors.click(function (evt) {".
				"evt.preventDefault();".
				"$.fancybox(".
					"data, $.extend({ index: anchors.index(this) }, {$js_params})".
				");".
			"});".
		"})(jQuery);";

		$instance = SigPlusNovoEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
