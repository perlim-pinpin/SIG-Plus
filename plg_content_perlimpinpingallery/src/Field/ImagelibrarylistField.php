<?php
/**
* @file
* @brief     sigplus Image Gallery Plus image processing library list control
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


// Check to ensure this file is within the rest of the framework

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Field;

\defined('_JEXEC') or die;


require_once dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'librarian.php';

use Joomla\CMS\Form\FormField;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Language\Text;

/**
* Renders a control that lists all supported image processing libraries.
* This class represents a user-defined control in the administration backend.
*/
class ImagelibrarylistField extends FormField {
	protected $type = 'Imagelibrarylist';

	/**
	* Generates an HTML @c select list with options.
	* @param array<string,string> $options The options to render.
	* @param string $name The value of the HTML name attribute.
	* @param array<string>|string|null $attribs Additional HTML attributes for the <select> tag.
	* @param ?string $selected The selected key.
	* @param ?string $default_library Text key of the library that the option "default" resolves to.
	* @return string HTML for the select list.
	*/
	private function renderHtmlSelect(array $options, string $name, $attribs = null, ?string $selected = null, ?string $default_library = null): string {
		if (is_array($attribs)) {
			$attribs = ArrayHelper::toString($attribs);
		}

		$html = '<select name="'. $name .'" '. $attribs .'>';
		foreach ($options as $value => $text_key) {
			$text = Text::_($text_key);
			if ($value === 'default' && isset($default_library)) {
				$text .= ' ('.Text::_($default_library).')';  // shows which library "default" really picks
			}
			$html .= '<option '.( $selected == $value ? 'selected="selected" ' : '' ).'value="'.$value.'">'.$text.'</option>';
		}
		$html .= '</select>';
		return $html;
	}

	/** @param array<string>|string|null $attribs */
	private function renderNone(string $text, string $name, $attribs = null): string {
		if (is_array($attribs)) {
			$attribs = ArrayHelper::toString($attribs);
		}

		return '<span style="color:red" '.$attribs.'><input type="hidden" name="'.$name.'" value="none" />'.Text::_($text).'</span>';
	}

	public function getInput(): string {
		$class = ( isset($this->element['class']) ? 'class="'.(string)$this->element['class'].'"' : 'class="form-select"' );

		// user-friendly names for image processing libraries
		$items = array();
		foreach ($this->element->option as $o) {
			$val = (string)$o['value'];  // attribute "value"
			$text_key = (string)$o;  // element text content
			$items[$val] = $text_key;
		}

		// test which image processing libraries are supported
		$supported = array();
		if (is_gd_supported()) {
			$supported['gd'] = 'GD';  // localized when control HTML code is generated
		}
		if (is_gmagick_supported()) {
			$supported['gmagick'] = 'GraphicsMagick';
		}
		if (is_imagick_supported()) {
			$supported['imagick'] = 'ImageMagick';
		}

		if (empty($supported)) {  // no library is supported
			if (isset($items['none'])) {
				$text_key = $items['none'];
			} else {
				$text_key = 'none';
			}
			return $this->renderNone($text_key, $this->name, $class);
		} else {  // at least a single library is supported
			$supported['default'] = 'default';
			foreach ($items as $key => $text_key) {
				if (isset($supported[$key])) {
					$supported[$key] = $text_key;
				}
			}
			$default_library = is_imagick_supported() ? 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_IMAGICK' : (is_gmagick_supported() ? 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_GMAGICK' : 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_GD');
			return $this->renderHtmlSelect($supported, $this->name, $class, $this->value === null ? null : (string) $this->value, $default_library);  // @phpstan-ignore argument.type
		}
	}
}
