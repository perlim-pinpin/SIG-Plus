<?php
/**
* @file
* @brief     sigplus Image Gallery Plus hoverplus lightweight pop-up window engine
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
* Support class for MooTools-based hoverplus lightweight pop-up window on mouse-over engine.
* @see https://hunyadi.info.hu/projects/hoverplus/
*/
class PerlimpinpinGalleryHoverPlusLightboxEngine extends PerlimpinpinGalleryLightboxEngine {
	/** @var string The theme for the hoverplus lightbox engine. */
	private $theme = 'light';

	public function getIdentifier(): string {
		return 'hoverplus';
	}

	public function getLibrary(): string {
		return 'mootools';
	}

	/** @param array<string,mixed>|false $params */
	public function __construct($params = false) {
		parent::__construct($params);
		if (isset($params['theme'])) {
			$this->theme = $params['theme'];  // @phpstan-ignore assign.propertyType
		}
	}

	/**
	* Adds style sheet references to the HTML head element.
	*/
	public function addStyles(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		// add main stylesheet
		parent::addStyles($selector, $params);

		// add theme stylesheet
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addStylesheet('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/css/'.$this->getIdentifier().'.'.$this->theme.'.css', array('title'=>$this->getIdentifier().'-'.$this->theme));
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
		$js_params['autocenter'] = $params->lightbox_autocenter;
		$js_params = array_merge($js_params, $params->lightbox_params);

		// add document loaded event script with parameters
		$script = 'hoverplus.bind(document.getElements('.json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).'), '.json_encode($js_params, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).');';
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
