<?php
/**
* @file
* @brief     sigplus Image Gallery Plus slideplus image rotator engine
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

/**
* Support class for the slideplus rotator engine, written in plain JavaScript.
* @see https://hunyadi.info.hu/projects/slideplus/
*/
class PerlimpinpinGallerySlidePlusRotatorEngine extends PerlimpinpinGalleryRotatorEngine {
	public function getIdentifier(): string {
		return 'slideplus';
	}

	public function isCaptionSupported(): bool {
		return true;
	}

	/**
	* Converts padding array to CSS shorthand.
	* @param array{top:?string,bottom:?string,left:?string,right:?string} $padding The padding values.
	* @return array<string,string> The CSS rules.
	*/
	public static function cssPadding(array $padding): array {
		// check if some elements are missing
		if (!isset($padding['top']) || !isset($padding['bottom']) || !isset($padding['left']) || !isset($padding['right'])) {
			$css = array();
			if (isset($padding['top'])) {
				$css['padding-top'] = $padding['top'];
			}
			if (isset($padding['bottom'])) {
				$css['padding-bottom'] = $padding['bottom'];
			}
			if (isset($padding['left'])) {
				$css['padding-left'] = $padding['left'];
			}
			if (isset($padding['right'])) {
				$css['padding-right'] = $padding['right'];
			}
			return $css;
		}

		// all values are set
		if ($padding['left'] == $padding['right']) {
			if ($padding['top'] == $padding['bottom']) {
				if ($padding['top'] == $padding['left']) {
					// all four values are equal
					return array('padding' => $padding['top']);
				} else {
					// top and bottom, and left and right values are pairwise equal
					return array('padding' => "{$padding['top']} {$padding['left']}");
				}
			} else {
				// left and right values are equal
				return array('padding' => "{$padding['top']} {$padding['left']} {$padding['bottom']}");
			}
		} else {
			return array('padding' => "{$padding['top']} {$padding['right']} {$padding['bottom']} {$padding['left']}");
		}
	}

	public function addStyles(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		// add main stylesheet
		parent::addStyles($selector, $params);

		/** @var array<string,array<string,string>> $css */
		$css = array();

		// preferred width for items
		$css["{$selector} .slideplus-slot"] = array(
			'width' => $params->preview_width.'px',
			'aspect-ratio' => "{$params->preview_width} / {$params->preview_height}"
		);

		// navigation buttons
		if (!$params->rotator_buttons) {
			$css["{$selector} .slideplus-viewport .slideplus-previous"] = array('display' => 'none');
			$css["{$selector} .slideplus-viewport .slideplus-next"] = array('display' => 'none');
		}
		switch ($params->rotator_navigation) {
			case 'top':
				$css["{$selector} .slideplus-navigation.slideplus-bottom"] = array('display' => 'none');
				break;
			case 'bottom':
				$css["{$selector} .slideplus-navigation.slideplus-top"] = array('display' => 'none');
				break;
			case 'none':
				$css["{$selector} .slideplus-navigation.slideplus-top, {$selector} .slideplus-navigation.slideplus-bottom"] = array('display' => 'none');
				break;
			case 'both':
				break;
		}

		// navigation paging
		if (!$params->rotator_links) {
			$css["{$selector} .slideplus-pager"] = array('display' => 'none');
		}

		// item alignment
		$alignment = array();
		/** @var 'flex-start'|'center'|'flex-end' */
		$horizontal_align = 'center';
		switch ($params->rotator_alignment) {
			case 'w': case 'c': case 'e': $horizontal_align = 'center'; break;
			case 'nw': case 'w': case 'sw': $horizontal_align = 'flex-start'; break;
			case 'ne': case 'e': case 'se': $horizontal_align = 'flex-end'; break;
		}
		$alignment['justify-content'] = $horizontal_align;
		/** @var 'flex-start'|'center'|'flex-end' */
		$vertical_align = 'center';
		switch ($params->rotator_alignment) {
			case 'w': case 'c': case 'e': $vertical_align = 'center'; break;
			case 'nw': case 'n': case 'ne': $vertical_align = 'flex-start'; break;
			case 'sw': case 's': case 'se': $vertical_align = 'flex-end'; break;
		}
		$alignment['align-items'] = $vertical_align;
		$css["{$selector} .slideplus-content"] = $alignment;

		// caption visibility
		$caption_attributes = array();
		switch ($params->caption_visibility) {
			case 'none':
				$caption_attributes['display'] = 'none';
				break;
			case 'always':
				$caption_attributes['visibility'] = 'visible';
				break;
		}
		if (isset($params->caption_height)) {
			$caption_attributes['height'] = $params->caption_height;
		}
		if (!empty($caption_attributes)) {
			$css["{$selector} .slideplus-caption"] = $caption_attributes;
		}

		// caption spacing
		if (isset($params->caption_height)) {
			$spacing = null;
			switch ($params->caption_position) {
				case 'above':
					$spacing = array(
						'padding-top' => $params->caption_height
					);
					break;
				case 'below':
					$spacing = array(
						'padding-bottom' => $params->caption_height
					);
					break;
			}
			if (isset($spacing)) {
				$css["{$selector} .slideplus-slot.slideplus-{$params->caption_position}"] = $spacing;
				$css["{$selector} .slideplus-slot.slideplus-{$params->caption_position} > .slideplus-content"] = $spacing;
			}
		}

		// transition animation
		$animation = array();
		if ($params->rotator_duration > 0) {
			$animation['animation-duration'] = $params->rotator_duration.'ms';
		}
		$css["{$selector} .slideplus-stripe"] = $animation;

		$instance = PerlimpinpinGalleryEngineServices::instance();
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

		// set rotator engine options
		$js_params = array();
		$js_params['rows'] = $params->rows;
		$js_params['cols'] = $params->cols;
		$js_params['loop'] = $params->loop;
		$js_params['orientation'] = $params->rotator_orientation;
		$js_params['step'] = $params->rotator_step;
		$js_params['links'] = $params->rotator_links;
		$js_params['delay'] = $params->rotator_delay;
		$js_params['timing'] = $params->rotator_transition;
		if ($params->sort_criterion == PERLIMPINPINGALLERY_SORT_RANDOM) {
			$js_params['random'] = true;
		}
		$caption_position = $params->caption_position;
		switch ($caption_position) {  // map some position constants
			case 'overlay-bottom': $caption_position = 'bottom'; break;
			case 'overlay-top': $caption_position = 'top'; break;
		}
		$js_params['captions'] = $caption_position;
		$js_params['protection'] = $params->protection;
		$language = Factory::getApplication()->getLanguage();
		$js_params['dir'] = $language->isRtl() ? 'rtl' : 'ltr';
		$js_params = array_merge($js_params, $params->rotator_params);
		$js_params = json_encode($js_params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
		$selector = json_encode("{$selector} ul", JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

		$script = "new SlidePlusSlider(document.querySelector({$selector}), {$js_params}, function (el) { return el.querySelector('.sigplus-image').getAttribute('data-title') || el.querySelector('.sigplus-image img').alt; });";
		$instance->addOnReadyScript($script);
	}
}
