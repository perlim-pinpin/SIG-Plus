<?php
/**
* @file
* @brief     Perlimpinpin Gallery: table of all variables usable in the activation tag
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

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

/**
* Lists every variable that can be given in the activation tag, with its setting, accepted values and default.
* The list is built from the plug-in manifest so it always matches the configuration screens.
*/
class VariablesField extends FormField {
	protected $type = 'Variables';

	protected function getLabel(): string {
		return '';
	}

	protected function getInput(): string {
		$file = dirname(__DIR__, 2).'/perlimpinpingallery.xml';
		$xml = is_file($file) ? simplexml_load_file($file) : false;
		if ($xml === false || !isset($xml->config->fields->fieldset)) {
			return '';
		}

		$part = (string) ($this->element['part'] ?? '');
		$tag = trim((string) $this->form->getValue('tag_gallery', 'params', 'gallery'));
		$tag = preg_match('/^[A-Za-z]+$/', $tag) === 1 ? $tag : 'gallery';
		$skip = ['varhints', 'variables', 'gpxtm', 'status', 'spacer', 'note', 'cachetools', 'imagereport', 'captionseditor'];

		$html = '';
		$cats = [];
		if ($part === '') {
			$html .= '<p>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_INTRO')
				.'<br /><code>{'.$tag.' rows=2 cols=4 lightbox=slimbox2}'.Text::_('PERLIMPINPINGALLERY_VARIABLES_EXAMPLE_FOLDER').'{/'.$tag.'}</code></p>'
				.'<ul><li>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_RULE')
				.'<br /><code>{'.$tag.' caption_title=\''.Text::_('PERLIMPINPINGALLERY_VARIABLES_EXAMPLE_TITLE').'\' preview_border_color=\'#ff0000\'}'.Text::_('PERLIMPINPINGALLERY_VARIABLES_EXAMPLE_FOLDER').'{/'.$tag.'}</code></li>'
				.'<li>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_P_DEFAULT').'</li>'
				.'<li>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_P_PRIORITY').'</li>'
				.'<li>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_P_CATS').'</li></ul>';
		} else {
			$html .= '<p>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_PART_INTRO').'</p>';
		}

		$seen = [];
		$sections = [];
		foreach ($xml->config->fields->fieldset as $fieldset) {
			if ($part !== '' && (string) $fieldset['name'] !== $part) {
				continue;
			}
			$rows = '';
			$count = 0;
			foreach ($fieldset->field as $field) {
				$name = (string) $field['name'];
				$type = strtolower((string) $field['type']);
				$in_tag = in_array($name, VarhintsField::TAG_VARIABLES, true);
				if ($name === '' || in_array($type, $skip, true) || isset($seen[$name]) || ($part === '' && !$in_tag)) {
					continue;
				}
				$seen[$name] = true;
				$count++;
				$desc = (string) $field['description'];
				$label = '<strong>'.htmlspecialchars(Text::_((string) $field['label'])).'</strong>';
				$explanation = $desc !== '' ? '<div class="small">'.Text::_($desc).'</div>' : '';
				$default = isset($field['default']) ? (string) $field['default'] : '';
				$rows .= '<tr><td><code style="color:'.($in_tag ? '#c00' : '#666').'">'.htmlspecialchars($name).'</code></td>'
					.'<td>'.$label.$explanation.'</td>'
					.'<td>'.$this->values($field, $name, $part === '' ? $default : null).'</td>'
					.($part !== '' ? '<td>'.(isset($field['default']) && $default !== '' ? '<code>'.htmlspecialchars($default).'</code>' : '').'</td><td>'.Text::_($in_tag ? 'JYES' : 'JNO').'</td>' : '').'</tr>';
			}
			if ($rows !== '') {
				$head = '<th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_NAME').'</th><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_SETTING').'</th><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_VALUES').'</th>'
					.($part !== '' ? '<th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_DEFAULT').'</th><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_IN_TAG').'</th>' : '');
				$sections[(string) $fieldset['name']] = [
					'label' => Text::_((string) $fieldset['label']),
					'count' => $count,
					'table' => '<table class="table table-striped table-sm"><thead><tr>'.$head.'</tr></thead><tbody>'.$rows.'</tbody></table>',
				];
			}
		}

		if ($part !== '') {
			foreach ($sections as $section) {
				$html .= $section['table'];
			}
			return $html;
		}

		// variables that exist only in the activation tag (no setting on the configuration screens)
		$extra = '';
		foreach (['classname', 'caption_height', 'preview_retina_scale', 'thumb_retina_scale', 'open_graph', 'filter_include', 'filter_exclude', 'zip_width', 'zip_only', 'id', 'load_more', 'load_more_count', 'columns', 'columns_tablet', 'columns_mobile', 'columns_gap', 'grid_style'] as $name) {
			$extra .= '<tr><td><code style="color:#c00">'.$name.'</code></td><td>'.Text::_('PERLIMPINPINGALLERY_VARTAG_'.strtoupper($name)).'</td><td>'.Text::_('PERLIMPINPINGALLERY_VARTAG_VALUES_'.strtoupper($name)).'</td></tr>';
		}
		$sections['tagonly'] = [
			'label' => Text::_('PERLIMPINPINGALLERY_VARIABLES_TAGONLY'),
			'count' => 17,
			'table' => '<table class="table table-striped table-sm"><thead><tr><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_NAME').'</th><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_SETTING').'</th><th scope="col">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_VALUES').'</th></tr></thead><tbody>'.$extra.'</tbody></table>',
			'note' => Text::_('PERLIMPINPINGALLERY_VARIABLES_TAGONLY_NOTE'),
		];

		// Index des catégories (une catégorie par onglet), puis un titre et un tableau par catégorie
		$links = [];
		foreach ($sections as $id => $section) {
			$links[] = '<a href="#sigplus-cat-'.htmlspecialchars($id).'">'.htmlspecialchars($section['label']).'</a> ('.$section['count'].')';
		}
		$html .= '<p class="mt-3"><strong>'.Text::_('PERLIMPINPINGALLERY_VARIABLES_CATS').'</strong> '.implode(' · ', $links).'</p>';
		foreach ($sections as $id => $section) {
			$html .= '<h2 id="sigplus-cat-'.htmlspecialchars($id).'" class="mt-5 mb-1 pb-2" style="border-bottom:2px solid #0594d0;line-height:1.3;height:auto;overflow:visible;position:static">'
				.htmlspecialchars($section['label']).' <small class="text-muted fs-6">'.htmlspecialchars(sprintf(Text::_('PERLIMPINPINGALLERY_VARIABLES_COUNT'), $section['count'])).'</small></h2>'
				.'<p class="text-muted small mb-2">'.(isset($section['note']) ? $section['note'] : sprintf(Text::_('PERLIMPINPINGALLERY_VARIABLES_CAT_TAB'), htmlspecialchars($section['label']))).'</p>'
				.$section['table'];
		}
		return $html;
	}

	private function values(\SimpleXMLElement $field, string $name, ?string $default = null): string {
		$lines = [];
		foreach ($field->xpath('.//option') ?: [] as $option) {
			$value = (string) $option['value'];
			$label = trim(strip_tags(Text::_(trim((string) $option))));
			$code = htmlspecialchars($value === '' ? '""' : $value);
			$lines[$value] = '<div><code>'.($default !== null && $value === $default ? '<u>'.$code.'</u>' : $code).'</code>'.($label !== '' ? ' &ndash; '.htmlspecialchars($label) : '').'</div>';
		}
		if ($lines !== []) {
			$note_key = 'PERLIMPINPINGALLERY_VALUESNOTE_'.strtoupper($name);
			$note = Text::_($note_key);
			return implode('', $lines).($note !== $note_key ? '<div class="small mt-1">'.$note.'</div>' : '');
		}
		$key = 'PERLIMPINPINGALLERY_VALUES_'.strtoupper($name);
		$text = Text::_($key);
		if ($text === $key) {
			switch ((string) $field['type']) {
				case 'accesslevel': $text = Text::_('PERLIMPINPINGALLERY_VARIABLES_ACCESS'); break;
				case 'color': $text = Text::_('PERLIMPINPINGALLERY_VARIABLES_COLOR'); break;
				case 'number': case 'text': case 'dimension': $text = Text::_('PERLIMPINPINGALLERY_VARIABLES_FREE'); break;
				default: $text = Text::_('PERLIMPINPINGALLERY_VARIABLES_TEXT');
			}
		}
		if ($default !== null && $default !== '') {
			$text .= '<div class="small">'.Text::_('PERLIMPINPINGALLERY_VARIABLES_DEFAULT').' : <u>'.htmlspecialchars($default).'</u></div>';
		}
		return $text;
	}
}
