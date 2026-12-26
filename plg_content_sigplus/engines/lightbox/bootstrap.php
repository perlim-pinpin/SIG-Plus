<?php
/**
* @file
* @brief     sigplus Image Gallery Plus Bootstrap lightweight pop-up window engine
* @package   SIG-Plus (plg_content_sigplus)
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

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

use Joomla\CMS\Language\Text;

/**
* Support class for jQuery-based Bootstrap lightweight pop-up window engine, integrated into Joomla 3.0.
* @see https://getbootstrap.com/
*/
class SigPlusNovoBootstrapLightboxEngine extends SigPlusNovoLightboxEngine {
	public function getIdentifier(): string {
		return 'bootstrap';
	}

	public function getLibrary(): string {
		return 'bootstrap';
	}

	/**
	* Adds style sheet references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addStyles(string $selector, SigPlusNovoGalleryParameters $params): void {
		parent::addStyles($selector, $params);
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, SigPlusNovoGalleryParameters $params): void {
		static $uninitialized = true;

		parent::addScripts($selector, $params);

		// get reference to sigplus engine services
		$instance = SigPlusNovoEngineServices::instance();

		if ($uninitialized) {
			$instance->addOnReadyScript(''
				.'window.sigplus.bootstrap.initialize({'
					.'previous:'.json_encode(Text::_('SIGPLUS_PREVIOUS'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).','
					.'next:'.json_encode(Text::_('SIGPLUS_NEXT'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).','
					.'close:'.json_encode(Text::_('SIGPLUS_CLOSE'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
				.'});'
			);
			$uninitialized = false;
		}

		// wire Bootstrap with sigplus gallery
		$instance->addOnReadyScript(''
			.'(function ($) {'
				.'var items = $('.json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).');'
				.'items.click(function (event) {'
					.'window.sigplus.bootstrap.show(items, $(this));'
					.'event.preventDefault();'  // prevent click event on anchor triggering default browser behavior
				.'});'
			.'})(jQuery);'
		);
	}
}
