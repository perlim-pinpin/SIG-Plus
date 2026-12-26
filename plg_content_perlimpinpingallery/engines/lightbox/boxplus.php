<?php
/**
* @file
* @brief     sigplus Image Gallery Plus boxplusx lightweight pop-up window engine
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

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
* Support class for the boxplusx lightweight pop-up window engine.
* @see https://hunyadi.info.hu/projects/boxplusx/
*/
class PerlimpinpinGalleryBoxPlusLightboxEngine extends PerlimpinpinGalleryLightboxEngine {
	public function getIdentifier(): string {
		return 'boxplusx';
	}

	/**
	* Adds style sheet references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addStyles(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		// add main stylesheet
		parent::addStyles($selector, $params);
		$instance = PerlimpinpinGalleryEngineServices::instance();
		if ($params->id) {
			$prefix = '#boxplusx_'.$params->id.' ';
		} else {
			$prefix = '';
		}
		$css = array();

		// lightbox color theme
		if ($params->lightbox !== null && count($parts = explode('/', $params->lightbox, 2)) > 1) {
			$theme = $parts[1];
			$selectorMain = "{$prefix}.boxplusx-dialog, {$prefix}.boxplusx-detail";
			$selectorData = "{$prefix}.boxplusx-detail td";
			switch ($theme) {
				case 'dark':  // a dark theme for the dialog box
					$css[$selectorMain] = array(
						'background-color' => 'rgba(0,0,0,0.8)',
						'color' => '#fff'
					);
					$css[$selectorData] = array(
						'border-color' => '#fff'
					);
					break;
				case 'light':  // a light theme for the dialog box
					$css[$selectorMain] = array(
						'background-color' => 'rgba(255,255,255,0.8)',
						'color' => '#000'
					);
					$css[$selectorData] = array(
						'border-color' => '#000'
					);
					break;
			}
		}

		// quick-access navigation bar
		$navigation = array();
		switch ($params->lightbox_thumbs) {
			case 'inside':
			case 'outside':
				$navigation['height'] = $params->thumb_height.'px';
				break;
			case 'none':
			default:
				$navigation['display'] = 'none';
				break;
		}
		$css[$prefix.'.boxplusx-navigation'] = $navigation;

		$css[$prefix.'.boxplusx-navitem'] = array('width' => $params->thumb_width.'px');

		// transition animation
		switch ($params->lightbox_transition) {
			case 'linear':
				$easing = 'linear'; break;
			case 'quad':   // http://easings.net/#easeInOutQuad
				$easing = 'cubic-bezier(0.455, 0.03, 0.515, 0.955)'; break;
			case 'cubic':  // http://easings.net/#easeInOutCubic
				$easing = 'cubic-bezier(0.645, 0.045, 0.355, 1)'; break;
			case 'quart':  // http://easings.net/#easeInOutQuart
				$easing = 'cubic-bezier(0.77, 0, 0.175, 1)'; break;
			case 'quint':  // http://easings.net/#easeInOutQuint
				$easing = 'cubic-bezier(0.86, 0, 0.07, 1)'; break;
			case 'expo':   // http://easings.net/#easeInOutExpo
				$easing = 'cubic-bezier(1, 0, 0, 1)'; break;
			case 'circ':   // http://easings.net/#easeInOutCirc
				$easing = 'cubic-bezier(0.785, 0.135, 0.15, 0.86)'; break;
			case 'sine':   // http://easings.net/#easeInOutSine
				$easing = 'cubic-bezier(0.445, 0.05, 0.55, 0.95)'; break;
			case 'back':   // http://easings.net/#easeInOutBack
				$easing = 'cubic-bezier(0.68, -0.55, 0.265, 1.55)'; break;
			case 'bounce':   // not supported in CSS
			case 'elastic':  // not supported in CSS
			default:
				$easing = 'linear'; break;
		}
		$css[$prefix.'.boxplusx-dialog.boxplusx-animation'] = array('transition-timing-function' => $easing);

		$instance->addStyles($css);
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

		// build lightbox engine options
		$js_params = array();
		if ($params->id) {
			$js_params['id'] = 'boxplusx_'.$params->id;
		}
		$js_params['slideshow'] = $params->lightbox_slideshow;
		$js_params['autostart'] = $params->lightbox_autostart;
		$js_params['loop'] = $params->loop;
		switch ($params->lightbox_thumbs) {
			case 'inside':
				$position = 'bottom'; break;
			case 'outside':
				$position = 'below';  break;
			case 'none':
			default:
				$position = 'hidden'; break;
		}
		$js_params['navigation'] = $position;
		$js_params['protection'] = $params->protection;
		$js_params['videoautoplay'] = $params->video_autoplay;
		$js_params['videocontrols'] = $params->video_controls;
		$js_params['videoloop'] = $params->video_loop;
		$js_params['videomuted'] = $params->video_muted;
		$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
		if ($params->metadata !== null && in_array($params->metadata, $user->getAuthorisedViewLevels())) {  // check if user is authorized to view metadata
			// add Exif.js third-party plug-in to parse EXIF and IPTC metadata
			$instance->addScript('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/js/exif.js');

			$js_params['metadata'] = true;
			$js_params['nometadata'] = Text::_('PERLIMPINPINGALLERY_METADATA_NONE');
		}

		$language = Factory::getApplication()->getLanguage();
		$js_params['dir'] = $language->isRtl() ? 'rtl' : 'ltr';
		$js_params = array_merge($js_params, $params->lightbox_params);
		$js_selector = json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$js_params = json_encode($js_params, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		// add document loaded event script with parameters
		$display_func = "(new BoxPlusXDialog({$js_params})).bind(document.querySelectorAll({$js_selector}))";
		$instance->storeLightbox($selector, $display_func);
	}
}
