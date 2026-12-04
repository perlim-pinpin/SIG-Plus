<?php
/**
* @file
* @brief    SIG-Plus status panel (administration back-end)
* @author   Levente Hunyadi (original), modernised for Joomla 5/6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

namespace Hunyadi\Plugin\Content\Sigplus\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;

/**
* Shows a read-only status table: versions, PHP extensions, database tables and folders.
*/
class StatusField extends FormField {
	protected $type = 'Status';

	protected function getLabel(): string {
		return '';
	}

	protected function getInput(): string {
		$rows = [];

		$rows[] = [Text::_('SIGPLUS_STATUS_VERSION'), $this->pluginVersion(), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_JOOMLA'), htmlspecialchars(JVERSION), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_PHP'), htmlspecialchars(PHP_VERSION), version_compare(PHP_VERSION, '8.1.0', '>=')];

		$rows[] = [Text::_('SIGPLUS_STATUS_LIB_GD'), $this->yesNo(extension_loaded('gd')), extension_loaded('gd')];
		$rows[] = [Text::_('SIGPLUS_STATUS_LIB_IMAGICK'), $this->yesNo(extension_loaded('imagick')), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_LIB_GMAGICK'), $this->yesNo(extension_loaded('gmagick')), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_EXIF'), $this->yesNo(extension_loaded('exif')), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_MBSTRING'), $this->yesNo(extension_loaded('mbstring')), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_OPENSSL'), $this->yesNo(extension_loaded('openssl')), null];
		$rows[] = [Text::_('SIGPLUS_STATUS_URL_FOPEN'), $this->yesNo((bool) ini_get('allow_url_fopen')), null];

		$missing = $this->missingTables();
		$rows[] = [Text::_('SIGPLUS_STATUS_DATABASE'), $missing === [] ? Text::_('SIGPLUS_STATUS_OK') : Text::_('SIGPLUS_STATUS_MISSING').' '.htmlspecialchars(implode(', ', $missing)), $missing === []];

		$rows[] = [Text::_('SIGPLUS_STATUS_BUTTON'), $this->yesNo(PluginHelper::isEnabled('editors-xtd', 'sigplus')), null];

		$base = trim((string) $this->form->getValue('base_folder', 'params', 'images'));
		if ($base !== '' && !preg_match('#^([A-Za-z]:)?[\\\\/]#', $base)) {
			$path = JPATH_ROOT.'/'.$base;
			$rows[] = [Text::_('SIGPLUS_STATUS_BASEFOLDER').' <code>'.htmlspecialchars($base).'</code>', is_dir($path) ? Text::_('SIGPLUS_STATUS_OK') : Text::_('SIGPLUS_STATUS_MISSING'), is_dir($path)];
		}
		$cache = JPATH_ROOT.'/cache';
		$rows[] = [Text::_('SIGPLUS_STATUS_CACHE'), is_writable($cache) ? Text::_('SIGPLUS_STATUS_WRITABLE') : Text::_('SIGPLUS_STATUS_NOT_WRITABLE'), is_writable($cache)];

		if (defined('SIGPLUS_LOGGING') && SIGPLUS_LOGGING) {
			$rows[] = [Text::_('SIGPLUS_STATUS_LOGGING_MODE'), Text::_('SIGPLUS_STATUS_ENABLED'), false];
		}

		$html = '<table class="table table-striped" style="max-width:48rem"><thead><tr><th>'.Text::_('SIGPLUS_STATUS_ITEM').'</th><th>'.Text::_('SIGPLUS_STATUS_VALUE').'</th></tr></thead><tbody>';
		foreach ($rows as [$label, $value, $ok]) {
			$badge = '';
			if ($ok === true) {
				$badge = ' <span class="badge bg-success">&#10003;</span>';
			} elseif ($ok === false) {
				$badge = ' <span class="badge bg-warning text-dark">!</span>';
			}
			$html .= '<tr><td>'.$label.'</td><td>'.$value.$badge.'</td></tr>';
		}
		return $html.'</tbody></table>';
	}

	private function yesNo(bool $value): string {
		return Text::_($value ? 'SIGPLUS_STATUS_AVAILABLE' : 'SIGPLUS_STATUS_UNAVAILABLE');
	}

	private function pluginVersion(): string {
		$file = dirname(__DIR__, 2).'/sigplus.xml';
		if (is_file($file)) {
			$xml = simplexml_load_file($file);
			if ($xml !== false && isset($xml->version)) {
				return htmlspecialchars((string) $xml->version);
			}
		}
		return '?';
	}

	/** @return array<string> */
	private function missingTables(): array {
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);
			$existing = array_map('strtolower', $db->getTableList());
			$prefix = $db->getPrefix();
			$missing = [];
			foreach (['language', 'country', 'property', 'folder', 'foldercaption', 'hierarchy', 'view', 'image', 'caption', 'imageview'] as $name) {
				if (!in_array(strtolower($prefix.'sigplus_'.$name), $existing, true)) {
					$missing[] = 'sigplus_'.$name;
				}
			}
			return $missing;
		} catch (\Throwable $e) {
			return ['?'];
		}
	}
}
