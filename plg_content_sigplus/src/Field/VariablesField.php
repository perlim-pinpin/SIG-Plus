<?php
/**
* @file
* @brief    SIG-Plus: table of all variables usable in the activation tag
* @author   Levente Hunyadi (original), modernised for Joomla 5/6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

namespace Hunyadi\Plugin\Content\Sigplus\Field;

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
		$file = dirname(__DIR__, 2).'/sigplus.xml';
		$xml = is_file($file) ? simplexml_load_file($file) : false;
		if ($xml === false || !isset($xml->config->fields->fieldset)) {
			return '';
		}

		$part = (string) ($this->element['part'] ?? '');
		$tag = trim((string) $this->form->getValue('tag_gallery', 'params', 'gallery'));
		$tag = preg_match('/^[A-Za-z]+$/', $tag) === 1 ? $tag : 'gallery';
		$skip = ['varhints', 'variables', 'status', 'spacer'];

		$html = '';
		if ($part === '') {
			$html .= '<div class="alert alert-info">'.Text::_('SIGPLUS_VARIABLES_INTRO')
				.'<br /><code>{'.$tag.' rows=2 cols=4 lightbox=slimbox2}'.Text::_('SIGPLUS_VARIABLES_EXAMPLE_FOLDER').'{/'.$tag.'}</code>'
				.'<br /><br />'.Text::_('SIGPLUS_VARIABLES_RULE')
				.'<br /><code>{'.$tag.' caption_title=\'Vacances 2026\' preview_border_color=\'#ff0000\'}'.Text::_('SIGPLUS_VARIABLES_EXAMPLE_FOLDER').'{/'.$tag.'}</code></div>';
		} else {
			$html .= '<p>'.Text::_('SIGPLUS_VARIABLES_PART_INTRO').'</p>';
		}

		$seen = [];
		foreach ($xml->config->fields->fieldset as $fieldset) {
			if ($part !== '' && (string) $fieldset['name'] !== $part) {
				continue;
			}
			$rows = '';
			foreach ($fieldset->field as $field) {
				$name = (string) $field['name'];
				$type = strtolower((string) $field['type']);
				$in_tag = in_array($name, VarhintsField::TAG_VARIABLES, true);
				if ($name === '' || in_array($type, $skip, true) || isset($seen[$name]) || ($part === '' && !$in_tag)) {
					continue;
				}
				$seen[$name] = true;
				$desc = (string) $field['description'];
				$label = '<strong>'.htmlspecialchars(Text::_((string) $field['label'])).'</strong>';
				$explanation = $desc !== '' ? '<div class="small">'.Text::_($desc).'</div>' : '';
				$rows .= '<tr><td><code style="color:'.($in_tag ? '#c00' : '#666').'">'.htmlspecialchars($name).'</code></td>'
					.'<td>'.$label.$explanation.'</td>'
					.'<td>'.$this->values($field, $name).'</td>'
					.'<td>'.(isset($field['default']) && (string) $field['default'] !== '' ? '<code>'.htmlspecialchars((string) $field['default']).'</code>' : '').'</td>'
					.($part !== '' ? '<td>'.Text::_($in_tag ? 'JYES' : 'JNO').'</td>' : '').'</tr>';
			}
			if ($rows !== '') {
				$html .= ($part === '' ? '<h4 class="mt-4">'.Text::_((string) $fieldset['label']).'</h4>' : '')
					.'<table class="table table-striped table-sm"><thead><tr><th>'.Text::_('SIGPLUS_VARIABLES_NAME').'</th><th>'.Text::_('SIGPLUS_VARIABLES_SETTING').'</th><th>'.Text::_('SIGPLUS_VARIABLES_VALUES').'</th><th>'.Text::_('SIGPLUS_VARIABLES_DEFAULT').'</th>'
					.($part !== '' ? '<th>'.Text::_('SIGPLUS_VARIABLES_IN_TAG').'</th>' : '').'</tr></thead><tbody>'.$rows.'</tbody></table>';
			}
		}
		return $html;
	}

	private function values(\SimpleXMLElement $field, string $name): string {
		$lines = [];
		foreach ($field->xpath('.//option') ?: [] as $option) {
			$value = (string) $option['value'];
			$label = trim(strip_tags(Text::_(trim((string) $option))));
			$lines[$value] = '<div><code>'.htmlspecialchars($value === '' ? '""' : $value).'</code>'.($label !== '' ? ' &ndash; '.htmlspecialchars($label) : '').'</div>';
		}
		if ($lines !== []) {
			return implode('', $lines);
		}
		$key = 'SIGPLUS_VALUES_'.strtoupper($name);
		$text = Text::_($key);
		if ($text !== $key) {
			return $text;
		}
		switch ((string) $field['type']) {
			case 'accesslevel': return Text::_('SIGPLUS_VARIABLES_ACCESS');
			case 'color': return Text::_('SIGPLUS_VARIABLES_COLOR');
			case 'number': case 'text': case 'dimension': return Text::_('SIGPLUS_VARIABLES_FREE');
			default: return Text::_('SIGPLUS_VARIABLES_TEXT');
		}
	}
}
