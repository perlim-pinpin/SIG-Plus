<?php
/**
* @file
* @brief     sigplus Image Gallery Plus editor button installer script
* @package   SIG-Plus (plg_editors-xtd_sigplus)
* @version   1.50.1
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

// no direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;

return new class () implements InstallerScriptInterface {
	public function install(InstallerAdapter $adapter): bool { return true; }

	public function uninstall(InstallerAdapter $adapter): bool { return true; }

	public function update(InstallerAdapter $adapter): bool { return true; }

	public function postflight(string $type, InstallerAdapter $adapter): bool { return true; }

	public function preflight(string $type, InstallerAdapter $adapter): bool {
		// the button inserts {gallery} tags handled by the content plug-in: refuse to install it alone
		if ($type !== 'uninstall' && !self::contentPluginInstalled()) {
			$messages = array(
				'fr' => 'Le bouton d\'éditeur SIG-Plus a besoin du plugin « Contenu - Galerie d\'images - SIG-Plus » (plg_content_sigplus). Installez d\'abord ce plugin (ou le paquet pkg_sigplus), puis le bouton.',
				'de' => 'Die SIG-Plus-Editor-Schaltfläche benötigt das Plugin „Inhalt – Bildergalerie – SIG-Plus“ (plg_content_sigplus). Installieren Sie zuerst dieses Plugin (oder das Paket pkg_sigplus) und danach die Schaltfläche.',
				'es' => 'El botón de editor SIG-Plus necesita el plugin «Contenido - Galería de imágenes - SIG-Plus» (plg_content_sigplus). Instale primero ese plugin (o el paquete pkg_sigplus) y después el botón.',
				'en' => 'The SIG-Plus editor button needs the "Content - Image gallery - SIG-Plus" plug-in (plg_content_sigplus). Install that plug-in (or the pkg_sigplus package) first, then the button.',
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
		$db->setQuery('SELECT COUNT(*) FROM #__extensions WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = '.$db->quote('sigplus'));
		return (int) $db->loadResult() > 0;
	}
};
