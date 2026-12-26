<?php
/**
* @file
* @brief     sigplus Image Gallery Plus CSS dimension value control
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


use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;

/**
* Renders a control for specifying a CSS dimension value.
* This class implements a user-defined control in the administration backend.
*/
class DimensionField extends TextField {
	protected $type = 'Dimension';

	protected function getInput(): string {
		// initialize some field attributes
		$value = !empty($this->value) ? ' value="'.htmlspecialchars((string) $this->value, ENT_COMPAT, 'UTF-8').'"' : '';  // @phpstan-ignore argument.type
		$size = $this->element['size'] ? ' size="'.(int)$this->element['size'].'"' : '';
		$maxLength = $this->element['maxlength'] ? ' maxlength="'.(int) $this->element['maxlength'].'"' : '';
		$readonly = ((string) $this->element['readonly'] == 'true') ? ' readonly="readonly"' : '';
		$disabled = ((string) $this->element['disabled'] == 'true') ? ' disabled="disabled"' : '';
		$placeholder = (string) $this->element['placeholder'];
		$placeholder = ' placeholder="'.Text::_($placeholder ? $placeholder : 'JDEFAULT').'"';  // spellchecker: disable-line

		// initialize JavaScript field attributes
		$onchange = $this->element['onchange'] ? ' onchange="'.(string) $this->element['onchange'].'"' : '';

		return '<input'.
			' type="text"'.
			' name="'.$this->name.'"'.
			' id="'.$this->id.'"'.
			' class="'.($this->element['class'] ? (string)$this->element['class'] : 'form-control').'"'.
			$value.$size.$placeholder.$disabled.$readonly.$onchange.$maxLength.
		'/>';
	}
}
