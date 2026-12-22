<?php
/**
* @file
* @brief    sigplus Image Gallery Plus CSS dimension value control
* @author   Levente Hunyadi
* @version  1.41.5
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
*/

/*
* sigplus Image Gallery Plus plug-in for Joomla
* Copyright 2009-2026 Levente Hunyadi
*
* sigplus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* sigplus is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/


// Check to ensure this file is within the rest of the framework

namespace Hunyadi\Plugin\Content\Sigplus\Field;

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
