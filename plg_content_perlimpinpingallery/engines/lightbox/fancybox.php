<?php
/**
* @file
* @brief     sigplus Image Gallery Plus Fancybox lightweight pop-up window engine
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
* Support class for jQuery-based Fancybox pop-up window engine.
* @see https://fancybox.net
*/
class PerlimpinpinGalleryFancyboxLightboxEngine extends PerlimpinpinGalleryLightboxEngine {
	public function getIdentifier(): string {
		return 'fancybox';
	}

	public function getLibrary(): string {
		return 'jquery';
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// build lightbox engine options
		$js_params = array();
		$js_params['cyclic'] = $params->loop;
		$js_params['autoScale'] = $params->lightbox_autofit;
		$js_params['centerOnScroll'] = $params->lightbox_autocenter;
		$js_params = array_merge($js_params, $params->lightbox_params);

		// add document loaded event script with parameters
		$selector = json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$js_params = json_encode($js_params, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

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

		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
