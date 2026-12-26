<?php
/**
* @file
* @brief     sigplus Image Gallery Plus installer script
* @package   Perlimpinpin Gallery (mod_perlimpinpingallery)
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

if (!defined('PERLIMPINPINGALLERY_PLUGIN_FOLDER')) {
	define('PERLIMPINPINGALLERY_PLUGIN_FOLDER', 'perlimpinpingallery');
}
if (!defined('PERLIMPINPINGALLERY_MEDIA_FOLDER')) {
	define('PERLIMPINPINGALLERY_MEDIA_FOLDER', 'perlimpinpingallery');
}

// protect duplicate class definition when file has already been included from the installation (temporary) directory (e.g. by the plug-in installer)
// (the module can be installed on its own: without the content plug-in there is nothing to load, and preflight() refuses the installation)
if (!class_exists('PerlimpinpinGalleryDatabaseSetup')) {
	$sigplus_setup_file = JPATH_ROOT.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'content'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_PLUGIN_FOLDER.DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'setup.php';
	if (is_file($sigplus_setup_file)) {
		require_once $sigplus_setup_file;
	}
	unset($sigplus_setup_file);
}

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;

return new class () implements InstallerScriptInterface {
	public function install(InstallerAdapter $adapter): bool { return true; }

	public function uninstall(InstallerAdapter $adapter): bool { return true; }

	public function update(InstallerAdapter $adapter): bool { return true; }

	public function preflight(string $type, InstallerAdapter $adapter): bool {
		// the module displays galleries with the content plug-in: refuse to install it alone
		if ($type !== 'uninstall' && !self::contentPluginInstalled()) {
			$messages = array(
				'fr' => 'Le module Perlimpinpin Gallery a besoin du plugin « Contenu - Galerie d\'images - Perlimpinpin Gallery » (plg_content_perlimpinpingallery). Installez d\'abord ce plugin (ou le paquet pkg_perlimpinpingallery), puis le module.',
				'de' => 'Das Perlimpinpin-Gallery-Modul benötigt das Plugin „Inhalt – Bildergalerie – Perlimpinpin Gallery“ (plg_content_perlimpinpingallery). Installieren Sie zuerst dieses Plugin (oder das Paket pkg_perlimpinpingallery) und danach das Modul.',
				'es' => 'El módulo Perlimpinpin Gallery necesita el plugin «Contenido - Galería de imágenes - Perlimpinpin Gallery» (plg_content_perlimpinpingallery). Instale primero ese plugin (o el paquete pkg_perlimpinpingallery) y después el módulo.',
				'en' => 'The Perlimpinpin Gallery module needs the "Content - Image gallery - Perlimpinpin Gallery" plug-in (plg_content_perlimpinpingallery). Install that plug-in (or the pkg_perlimpinpingallery package) first, then the module.',
			);
			$language = substr(Factory::getApplication()->getLanguage()->getTag(), 0, 2);
			Factory::getApplication()->enqueueMessage($messages[$language] ?? $messages['en'], 'error');
			return false;
		}

		return true;
	}

	/**
	* Whether the sigplus content plug-in is installed.
	*/
	private static function contentPluginInstalled(): bool {
		$db = Factory::getContainer()->get('DatabaseDriver');
		$db->setQuery('SELECT COUNT(*) FROM #__extensions WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = '.$db->quote(PERLIMPINPINGALLERY_PLUGIN_FOLDER));
		return (int) $db->loadResult() > 0;
	}

	public function postflight(string $type, InstallerAdapter $adapter): bool {
		// copy language file
		self::copyLanguageFiles();

		if ($type === 'install' || $type === 'update') {
			self::migrateFromSigplus();
		}

		switch ($type) {
			case 'update':
				if (class_exists('PerlimpinpinGalleryDatabaseSetup')) {
					self::migrateConfiguration();
				}
				break;
		}

		return true;
	}

	/**
	* On installation and update (nothing happens when there is nothing to move): module instances of the former module (mod_sigplus) are moved to this module,
	* with their position, settings and menu assignment. The former module stays installed (without instances).
	*/
	private static function migrateFromSigplus(): void {
		try {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$db->setQuery('UPDATE #__modules SET module = '.$db->quote('mod_perlimpinpingallery').' WHERE module = '.$db->quote('mod_sigplus'));
			$db->execute();
		} catch (\Throwable $e) {
			// the module instances can be recreated by hand: nothing more to do
		}
	}

	/**
	* Appends plug-in language strings to the module language file.
	*/
	private static function copyLanguageFiles(): void {
		$admin_language_root = JPATH_ROOT.DIRECTORY_SEPARATOR.'administrator'.DIRECTORY_SEPARATOR.'language';
		$site_language_root = JPATH_ROOT.DIRECTORY_SEPARATOR.'language';
		foreach (scandir($admin_language_root) as $language_code) {  // iterate over installed plug-in languages
			if (!preg_match('/^[a-z]{2}-[A-Z]{2}$/', $language_code) || !is_dir($admin_language_root.DIRECTORY_SEPARATOR.$language_code)) {
				continue;
			}

			$admin_language_folder = $admin_language_root.DIRECTORY_SEPARATOR.$language_code;
			$plugin_language_file = $admin_language_folder.DIRECTORY_SEPARATOR.$language_code.'.plg_content_'.PERLIMPINPINGALLERY_PLUGIN_FOLDER.'.ini';
			$site_language_folder = $site_language_root.DIRECTORY_SEPARATOR.$language_code;
			$module_language_file = $site_language_folder.DIRECTORY_SEPARATOR.$language_code.'.mod_'.PERLIMPINPINGALLERY_PLUGIN_FOLDER.'.ini';

			if (!is_file($plugin_language_file) || !is_file($module_language_file)) {
				continue;
			}

			// parse language file
			$plugin_language = parse_ini_file($plugin_language_file);
			$module_language = parse_ini_file($module_language_file);
			if ($plugin_language === false || $module_language === false) {
				continue;
			}

			// concatenate language data, filtering duplicates
			/** @var array<string,string> $lang_strings */
			$lang_strings = array_merge($module_language, $plugin_language);

			// write language file
			$lang_data = array(
				'; en-GB.mod_perlimpinpingallery.ini'.PHP_EOL,
				'; Copyright (C) 2009-2026 Levente Hunyadi'.PHP_EOL,
				'; License https://www.gnu.org/licenses/gpl-3.0.html GNU/GPL, see LICENSE.php'.PHP_EOL,
				'; Note : All ini files need to be saved as UTF-8 - No BOM'.PHP_EOL,
				PHP_EOL
			);
			foreach ($lang_strings as $lang_key => $lang_value) {
				$lang_data[] = $lang_key.'="'.addcslashes($lang_value, '\\"').'"'.PHP_EOL;
			}
			file_put_contents($module_language_file, $lang_data);
		}
	}

	private static function migrateConfiguration(): void {
		$db = PerlimpinpinGalleryDatabaseSetup::getDriver();

		// iterate over existing module configuration settings
		$db->setQuery('SELECT id FROM #__modules WHERE module = '.$db->quote('mod_perlimpinpingallery'));
		/** @var array<int> $modules */
		$modules = $db->loadColumn();
		if (PerlimpinpinGalleryDatabaseTypes::check()) {
			$modules = PerlimpinpinGalleryDatabaseTypes::column($modules);
		}
		foreach ($modules as $id) {
			// read existing module configuration settings
			$db->setQuery('SELECT params FROM #__modules WHERE module = '.$db->quote('mod_perlimpinpingallery').' AND id = ' . $id);
			/** @var string $params */
			$params = $db->loadResult();
			$old_params = json_decode($params, true);

			// make sure we are migrating a 1.4.x installation to a 1.5.x installation
			if (!empty($old_params) && is_array($old_params) && !isset($old_params['source'])) {
				/** @var array<string,mixed> $old_params */
				$new_params = PerlimpinpinGalleryDatabaseSetup::migrateExtensionConfiguration($old_params);

				// store the combined new and existing module settings back as a JSON string
				$params_string = json_encode($new_params);
				if (is_string($params_string)) {
					$db->setQuery('UPDATE #__modules SET params = ' . $db->quote($params_string) . ' WHERE id = ' . $id);
					$db->execute();
				}
			}
		}
	}
};
