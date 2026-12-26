<?php
/**
* @file
* @brief     sigplus Image Gallery Plus editor button installer script
* @package   Perlimpinpin Gallery (plg_editors-xtd_perlimpinpingallery)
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
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;

return new class () implements InstallerScriptInterface {
	public function install(InstallerAdapter $adapter): bool { return true; }

	public function uninstall(InstallerAdapter $adapter): bool { return true; }

	public function update(InstallerAdapter $adapter): bool { return true; }

	public function postflight(string $type, InstallerAdapter $adapter): bool {
		if ($type === 'install' || $type === 'update') {
			self::migrateFromSigplus();
		}
		return true;
	}

	/**
	* On installation and update (nothing happens when there is nothing to move): if the former editor button (element "sigplus") was on, switch the new one on and the former one off.
	* The former button is not uninstalled.
	*/
	private static function migrateFromSigplus(): void {
		try {
			$db = Factory::getContainer()->get('DatabaseDriver');
			$where = ' WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('editors-xtd').' AND element = ';
			$db->setQuery('SELECT extension_id, enabled FROM #__extensions'.$where.$db->quote('sigplus'));
			$old = $db->loadObject();
			$db->setQuery('SELECT extension_id FROM #__extensions'.$where.$db->quote('perlimpinpingallery'));
			$new = $db->loadObject();
			if (is_object($old) && is_object($new) && (int) $old->enabled === 1) {
				$db->setQuery('UPDATE #__extensions SET enabled = 1 WHERE extension_id = '.(int) $new->extension_id);
				$db->execute();
				$db->setQuery('UPDATE #__extensions SET enabled = 0 WHERE extension_id = '.(int) $old->extension_id);
				$db->execute();
			}
		} catch (\Throwable $e) {
			// the button can be switched on by hand: nothing more to do
		}
	}

	public function preflight(string $type, InstallerAdapter $adapter): bool {
		// the button inserts {gallery} tags handled by the content plug-in: refuse to install it alone
		if ($type !== 'uninstall' && !self::contentPluginInstalled()) {
			$messages = array(
				'fr' => 'Le bouton d\'éditeur Perlimpinpin Gallery a besoin du plugin « Contenu - Galerie d\'images - Perlimpinpin Gallery » (plg_content_perlimpinpingallery). Installez d\'abord ce plugin (ou le paquet pkg_perlimpinpingallery), puis le bouton.',
				'de' => 'Die Perlimpinpin-Gallery-Editor-Schaltfläche benötigt das Plugin „Inhalt – Bildergalerie – Perlimpinpin Gallery“ (plg_content_perlimpinpingallery). Installieren Sie zuerst dieses Plugin (oder das Paket pkg_perlimpinpingallery) und danach die Schaltfläche.',
				'es' => 'El botón de editor Perlimpinpin Gallery necesita el plugin «Contenido - Galería de imágenes - Perlimpinpin Gallery» (plg_content_perlimpinpingallery). Instale primero ese plugin (o el paquete pkg_perlimpinpingallery) y después el botón.',
				'en' => 'The Perlimpinpin Gallery editor button needs the "Content - Image gallery - Perlimpinpin Gallery" plug-in (plg_content_perlimpinpingallery). Install that plug-in (or the pkg_perlimpinpingallery package) first, then the button.',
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
		$db->setQuery('SELECT COUNT(*) FROM #__extensions WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = '.$db->quote('perlimpinpingallery'));
		return (int) $db->loadResult() > 0;
	}
};
