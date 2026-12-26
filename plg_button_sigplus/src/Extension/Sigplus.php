<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla
* @package   SIG-Plus (plg_editors-xtd_sigplus)
* @version   1.62.3
* @author    Levente Hunyadi (original work)
* @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @copyright (C) 2009-2026 Levente Hunyadi (original work)
* @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see       https://hunyadi.info.hu/projects/sigplus (original project)
* @link      https://github.com/perlim-pinpin/SIG-Plus
* @link      https://www.perlimpinpin.fr/software/sig-plus
*/

/*
* SIG-Plus (sigplus Image Gallery Plus) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* SIG-Plus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* SIG-Plus is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

declare(strict_types=1);

namespace Hunyadi\Plugin\EditorsXtd\Sigplus\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

if (!defined('SIGPLUS_PLUGIN_FOLDER')) {
	define('SIGPLUS_PLUGIN_FOLDER', 'sigplus');
}
if (!defined('SIGPLUS_MEDIA_FOLDER')) {
	define('SIGPLUS_MEDIA_FOLDER', 'sigplus');
}

/**
* Triggered when the sigplus content plug-in is unavailable or there is a version mismatch.
*/
class EditorDependencyException extends \Exception {
	/**
	* Creates a new exception instance.
	*/
	public function __construct() {
		$key = 'SIGPLUS_EXCEPTION_EXTENSION';
		$message = '['.$key.'] '.Text::_($key);  // get localized message text
		parent::__construct($message);
	}
}

/**
* Editor button for sigplus.
*/
final class Sigplus extends CMSPlugin implements SubscriberInterface {
	protected $autoloadLanguage = true;

	public static function getSubscribedEvents(): array {
		return ['onEditorButtonsSetup' => 'onEditorButtonsSetup'];
	}

	private function getResourceURL(string $base_dir, string $relative_path): string {
		/** @var string */
		$relative_dir = pathinfo($relative_path, PATHINFO_DIRNAME);
		$absolute_dir = realpath($base_dir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative_dir));

		/** @var string */
		$filename = pathinfo($relative_path, PATHINFO_FILENAME);
		/** @var string */
		$extension = pathinfo($relative_path, PATHINFO_EXTENSION);
		$original_name = $filename.'.'.$extension;
		$minified_name = $filename.'.min.'.$extension;
		$original_path = $absolute_dir.DIRECTORY_SEPARATOR.$original_name;
		$minified_path = $absolute_dir.DIRECTORY_SEPARATOR.$minified_name;
		if (!file_exists($original_path) || file_exists($minified_path) && filemtime($minified_path) >= filemtime($original_path)) {
			$resource_name = $minified_name;
		} else {
			$resource_name = $original_name;
		}

		$resource_path = $absolute_dir.DIRECTORY_SEPARATOR.$resource_name;
		if (file_exists($resource_path)) {
			$resource_hash = md5_file($resource_path);
			$resource_query = "v={$resource_hash}";
		} else {
			$resource_query = '';
		}
		return "{$relative_dir}/{$resource_name}?{$resource_query}";
	}

	/**
	* Registers the editor button (Joomla 5/6 editor buttons registry).
	*/
	public function onEditorButtonsSetup(EditorButtonsSetupEvent $event): void {
		$disabled = $event->getDisabledButtons();
		if (in_array($this->_name, $disabled, true)) {
			return;
		}

		$button = $this->createButton((string) $event->getEditorId(), $event->getAsset(), (int) $event->getAuthor());
		if ($button !== null) {
			$event->getButtonsRegistry()->add($button);
		}
	}

	/**
	* Creates the editor button, or null if the user may not edit content or the content plug-in is missing.
	*/
	private function createButton(string $editorname, $asset, int $author): ?Button {
		// the asset is an asset name (string) or, for an existing item, an asset identifier (integer)
		$app = $this->getApplication();
		$user = $app->getIdentity();
		if ($user === null) {
			return null;
		}
		$input = $app->getInput();
		$extension = $input->getString('option');

		// check the extension for categories (e.g. "component.section")
		if ($extension === 'com_categories') {
			$parts = explode('.', $input->getString('extension', 'com_content'));
			$extension = $parts[0];
		}

		$asset = ($asset !== null && $asset !== '' && $asset !== 0 && $asset !== '0') ? $asset : $extension;

		if (!$user->authorise('core.edit', $asset) &&
			!$user->authorise('core.create', $asset) &&
			!(count($user->getAuthorisedCategories((string) $extension, 'core.create')) > 0) &&
			!($user->authorise('core.edit.own', $asset) && $author === $user->id) &&
			!(count($user->getAuthorisedCategories($extension, 'core.edit')) > 0) &&
			!(count($user->getAuthorisedCategories($extension, 'core.edit.own')) > 0 && $author === $user->id)) {
				return null;
		}

		try {
			// load sigplus content plug-in
			if (!PluginHelper::importPlugin('content', SIGPLUS_PLUGIN_FOLDER)) {
				throw new EditorDependencyException();
			}

			// load language file for internationalized labels
			$lang = $app->getLanguage();
			$lang->load('plg_content_'.SIGPLUS_PLUGIN_FOLDER, JPATH_ADMINISTRATOR);

			// notice: SIG-Plus is now Perlimpinpin Gallery (administrators only, can be dismissed for seven days)
			$notice_file = JPATH_ROOT.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'content'.DIRECTORY_SEPARATOR.SIGPLUS_PLUGIN_FOLDER.DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'renamenotice.php';
			if (is_file($notice_file)) {
				require_once $notice_file;
				\SigPlusNovoRenameNotice::show();
			}

			$xml_file = JPATH_ROOT.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'content'.DIRECTORY_SEPARATOR.SIGPLUS_PLUGIN_FOLDER.DIRECTORY_SEPARATOR.SIGPLUS_PLUGIN_FOLDER.'.xml';
			$media_dir = JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.'plg_button_'.SIGPLUS_PLUGIN_FOLDER;
			$html_dir = $media_dir.DIRECTORY_SEPARATOR.'html';
			$html_file = $html_dir.DIRECTORY_SEPARATOR.'button.'.$lang->getTag().'.html';

			// check for existence of content plug-in XML configuration file
			if (!file_exists($xml_file)) {
				throw new \SigPlusNovoAccessException($xml_file);
			}

			// regenerate dialog form if content plug-in has been upgraded
			if (!file_exists($html_file) || !(filemtime($html_file) >= max(filemtime($xml_file), filemtime(__FILE__)))) {  // also regenerate when this plug-in has been upgraded
				// load configuration XML file
				$form = new Form(SIGPLUS_PLUGIN_FOLDER);
				$form->loadFile($xml_file, true, '/extension/config/fields');
				$fieldSets = $form->getFieldsets('params');

				// get permissible gallery parameters
				$vars = get_class_vars(\SigPlusNovoGalleryParameters::class);
				foreach (array_keys(get_class_vars(\SigPlusNovoConfigurationBase::class)) as $key) {
					unset($vars[$key]);
				}

				// use Bootstrap 5 form classes for Joomla 4+, Bootstrap 2 for Joomla 3
				$form_element_class = 'mb-3';

				ob_start();
				print '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">'.PHP_EOL;
				print '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="'.$lang->getTag().'" lang="'.$lang->getTag().'">'.PHP_EOL;
				print '<head>'.PHP_EOL;
				print '<meta http-equiv="content-type" content="text/html; charset=utf-8" />'.PHP_EOL;

				// explicitly load Bootstrap 5
				print '<link rel="stylesheet" href="'.Uri::root(true).'/media/vendor/bootstrap/css/bootstrap.min.css" type="text/css" />'.PHP_EOL;

				print '<link rel="stylesheet" href="'.$this->getResourceURL($html_dir, '../css/button.css').'" type="text/css" />'.PHP_EOL;
				print '<script type="text/javascript" src="'.$this->getResourceURL($html_dir, '../js/button.js').'"></script>'.PHP_EOL;
				print '</head>'.PHP_EOL;
				print '<body>'.PHP_EOL;
				print '<form id="sigplus-settings-form">'.PHP_EOL;
				print '<div class="sigplus-bar"><button id="sigplus-settings-submit" class="btn btn-primary" type="button">'.Text::_('SIGPLUS_EDITOR_BUTTON_INSERT').'</button></div>'.PHP_EOL;
				foreach ($fieldSets as $name => $fieldSet) {
					$fields = $form->getFieldset($name);

					$has_fields = false;
					foreach ($fields as $field) {
						/** @var \Joomla\CMS\Form\FormField $field */
						if (array_key_exists($field->fieldname, $vars)) {  // @phpstan-ignore property.protected
							$has_fields = true;
							break;
						}
					}
					if (!$has_fields) {
						continue;
					}

					// field group title
					$label = isset($fieldSet->label) && is_string($fieldSet->label) && $fieldSet->label !== '' ? $fieldSet->label : 'COM_PLUGINS_'.$name.'_FIELDSET_LABEL';
					// each group of settings is a closed section that opens when its title is clicked
					print '<details class="sigplus-group"><summary>'.Text::_($label).'</summary>'.PHP_EOL;
					if (isset($fieldSet->description) && is_string($fieldSet->description) && trim($fieldSet->description)) {
						print '<p class="tip">'.Text::_($fieldSet->description).'</p>';
					}

					// field group elements
					$fieldset_classes = 'panelform j4-form';
					print '<fieldset class="'.$fieldset_classes.'">'.PHP_EOL;
					$hidden_fields = '';
					print '<ul>'.PHP_EOL;
					foreach ($fields as $field) {
						/** @var \Joomla\CMS\Form\FormField $field */
						if (!array_key_exists($field->fieldname, $vars)) {  // @phpstan-ignore property.protected
							continue;
						}
						if (!$field->hidden) {  // @phpstan-ignore property.protected
							print '<li class="'.$form_element_class.'">';
							print $field->label;  // @phpstan-ignore property.protected
							print $field->input;  // @phpstan-ignore property.protected
							print '</li>'.PHP_EOL;
						} else {
							$hidden_fields .= $field->input;  // @phpstan-ignore property.protected
						}
					}
					print '</ul>'.PHP_EOL;
					print $hidden_fields;
					print '</fieldset>'.PHP_EOL;
					print '</details>'.PHP_EOL;
				}
				print '</form>'.PHP_EOL;
				print '<p>'.Text::_('SIGPLUS_EDITOR_BUTTON_DOCUMENTATION').'</p>'.PHP_EOL;  // spellchecker: disable-line
				print '</body>'.PHP_EOL;
				print '</html>'.PHP_EOL;
				$html = ob_get_clean();
				if (file_put_contents($html_file, $html) === false) {
					throw new \SigPlusNovoAccessException($html_file);
				}
			}

			// load sigplus content plug-in parameters
			$params = null;
			$plugin = PluginHelper::getPlugin('content', SIGPLUS_PLUGIN_FOLDER);
			if (is_object($plugin) && isset($plugin->params) && is_string($plugin->params)) {
				$params = json_decode($plugin->params);
				if (is_object($params)) {
					// hide configuration parameters that cannot be set in the modal window to avoid information leakage
					unset($params->base_folder);
					unset($params->base_url);
					unset($params->cache_image);
					unset($params->library_image);
					unset($params->debug_client);
					unset($params->debug_server);
					unset($params->clean_database);
				}
			}

			// allow modal window script to access default parameter values
			$doc = $app->getDocument();
			$doc->addScriptDeclaration('window.sigplus = '.json_encode($params).';');

			// add modal window
			$css_dir = $media_dir.DIRECTORY_SEPARATOR.'css';
			// the dialog page generated above for the current language (button.html is only an empty placeholder)
			$link = 'media/plg_button_'.SIGPLUS_PLUGIN_FOLDER.'/html/button.'.$lang->getTag().'.html';

			return new Button(
				$this->_name,
				[
					'action'  => 'modal',
					'link'    => $link,
					'text'    => 'sigplus',
					'icon'    => 'pictures',
					'iconSVG' => (string) file_get_contents($css_dir.DIRECTORY_SEPARATOR.'picture.svg'),  // also used by TinyMCE
				],
				[
					'popupType'  => 'iframe',
					'textHeader' => 'sigplus',
					'iconHeader' => 'icon-pictures',
					'src'        => Uri::root(true).'/'.$link,
					'width'      => '720px',
					'height'     => '720px',
				]
			);
		} catch (\Exception $e) {
			$app->enqueueMessage($e->getMessage(), 'error');
		}

		return null;
	}
}

