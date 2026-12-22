<?php
/**
* @file
* @brief    sigplus Image Gallery Plus settings export/import control
* @author   Levente Hunyadi
* @version  1.41.6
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


use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/**
* Renders a control for exporting and importing configuration settings.
* This class implements a user-defined control in the administration backend.
*/
class ExporterField extends FormField {
	protected $type = 'Exporter';

	public function getInput(): string {
		$html = '';

		$script_path = JPATH_ROOT.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'content'.DIRECTORY_SEPARATOR.'sigplus'.DIRECTORY_SEPARATOR.'fields';
		if (file_exists($script_path.DIRECTORY_SEPARATOR.'js'.DIRECTORY_SEPARATOR.'exporter.js')) {
			// get identifiers
			$class = ( isset($this->element['class']) ? (string)$this->element['class'] : 'form-control' );
			$ctrl_id = str_replace(array('][','[',']'), array('_','_',''), $this->name);
			$export_ctrl_id = $ctrl_id.'-export';
			$import_ctrl_id = $ctrl_id.'-import';

			// generate HTML output
			$html .=
				'<button type="button" id="'.$export_ctrl_id.'">'.Text::_('SIGPLUS_SETTINGS_EXPORT').'</button>'.
				'<button type="button" id="'.$import_ctrl_id.'">'.Text::_('SIGPLUS_SETTINGS_IMPORT').'</button>'.
				'<br /><textarea class="'.$class.'" id="'.$ctrl_id.'" rows="1" cols="40" spellcheck="false" style="resize:none;overflow:hidden;max-height:25rem"'.
					' data-msg-exported="'.htmlspecialchars(Text::_('SIGPLUS_SETTINGS_EXPORTED'), ENT_QUOTES).'"'.
					' data-msg-imported="'.htmlspecialchars(Text::_('SIGPLUS_SETTINGS_IMPORTED'), ENT_QUOTES).'"'.
					' data-msg-invalid="'.htmlspecialchars(Text::_('SIGPLUS_SETTINGS_INVALID'), ENT_QUOTES).'"'.
					' data-msg-empty="'.htmlspecialchars(Text::_('SIGPLUS_SETTINGS_EMPTY'), ENT_QUOTES).'"></textarea>'.
				'<div id="'.$ctrl_id.'-status" class="mt-2" style="display:none" role="status"></div>';

			// add script declaration to header
			$document = Factory::getApplication()->getDocument();
			$document->addScript(Uri::root(true).'/plugins/content/'.'sigplus'.'/fields/js/exporter.js', ['version' => 'auto']);
			$document->addScriptDeclaration('document.addEventListener("DOMContentLoaded", function () { new SettingsExporter(document.getElementById("'.$ctrl_id.'"), document.getElementById("'.$export_ctrl_id.'"), document.getElementById("'.$import_ctrl_id.'")); });');
		}

		// add control to page
		return $html;
	}
}
