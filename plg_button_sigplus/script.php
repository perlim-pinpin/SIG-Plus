<?php
/**
* @file
* @brief    sigplus Image Gallery Plus editor button installer script
* @author   Levente Hunyadi (original) / perlimpinpin.fr (Joomla 5/6)
* @version  1.20.6
* @remarks  Copyright (C) 2009-2026 Levente Hunyadi
* @remarks  Licensed under GNU/GPLv3, see https://www.gnu.org/licenses/gpl-3.0.html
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
