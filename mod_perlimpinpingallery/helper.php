<?php
/**
* @file
* @brief     sigplus Image Gallery Plus module for Joomla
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
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

/**
* Triggered when a mandatory dependency is missing or there is a version mismatch.
*/
class PerlimpinpinGalleryModuleDependencyException extends Exception {
	/** @var string */
	protected $version_module;
	/** @var string */
	protected $version_plugin;

	/**
	* Creates a new exception instance.
	* @param string $key Error message language key.
	* @param ?string $version Content plug-in version found.
	*/
	public function __construct(string $key, ?string $version = null) {
		$this->version_module = PERLIMPINPINGALLERY_VERSION_MODULE;
		$this->version_plugin = isset($version) ? $version : 'PERLIMPINPINGALLERY_UNKNOWN';

		$message = '['.$key.'] '.Text::_($key);  // get localized message text
		$search = array();
		$replace = array();
		foreach (get_object_vars($this) as $property => $value) {
			if (!is_scalar($value)) {
				continue;
			}
			$search[] = '{$'.$property.'}';  // replace placeholders in message text
			$text = (string) $value;
			if (preg_match('/^[A-Z][0-9A-Z_]*$/', $text)) {  // could be a language key
				$text = Text::_($text);
			}
			$replace[] = htmlspecialchars($text);
		}
		$message = str_replace($search, $replace, $message);
		parent::__construct($message);
	}
}

class PerlimpinpinGalleryModuleHelper {
	/**
	* Holds the core instance.
	* @var ?PerlimpinpinGalleryCore
	*/
	private static $cores = [];

	/**
	* Imports module dependencies.
	*/
	public static function import(bool $use_defaults = true): PerlimpinpinGalleryCore {
		$key = $use_defaults ? 'defaults' : 'plain';
		if (isset(self::$cores[$key])) {
			return self::$cores[$key];
		}

		// load sigplus content plug-in
		if (!PluginHelper::importPlugin('content', PERLIMPINPINGALLERY_PLUGIN_FOLDER)) {
			throw new PerlimpinpinGalleryModuleDependencyException('PERLIMPINPINGALLERY_EXCEPTION_DEPENDENCY_MISSING');
		}

		if (!defined('PERLIMPINPINGALLERY_VERSION')) {
			throw new PerlimpinpinGalleryModuleDependencyException('PERLIMPINPINGALLERY_EXCEPTION_DEPENDENCY_MISMATCH');
		}

		// the module and the plug-in are released separately: they must share the same major.minor version (patch releases may differ)
		if (PERLIMPINPINGALLERY_VERSION_MODULE !== '$__'.'VERSION'.'__$' && implode('.', array_slice(explode('.', PERLIMPINPINGALLERY_VERSION_MODULE), 0, 2)) !== implode('.', array_slice(explode('.', PERLIMPINPINGALLERY_VERSION), 0, 2))) {
			throw new PerlimpinpinGalleryModuleDependencyException('PERLIMPINPINGALLERY_EXCEPTION_DEPENDENCY_MISMATCH', PERLIMPINPINGALLERY_VERSION);
		}

		// load sigplus content plug-in parameters
		$plugin = PluginHelper::getPlugin('content', PERLIMPINPINGALLERY_PLUGIN_FOLDER);
		$params = null;
		if (is_object($plugin) && isset($plugin->params) && is_string($plugin->params)) {
			$params = json_decode($plugin->params);
			if (!is_object($params)) {
				$params = null;
			}
		}

		// create configuration parameter objects
		$service_params = new PerlimpinpinGalleryServiceParameters();
		$service_params->setParameters($params);
		$gallery_params = new PerlimpinpinGalleryGalleryParameters();
		if ($use_defaults) {  // plug-in defaults for galleries may be switched off
			$gallery_params->setParameters($params);
		}
		$configuration = new PerlimpinpinGalleryConfigurationParameters($service_params, $gallery_params);

		if (PERLIMPINPINGALLERY_LOGGING || $configuration->service->debug_server === 'verbose') {
			PerlimpinpinGalleryLogging::setService(new PerlimpinpinGalleryHTMLLogging());
		} else {
			PerlimpinpinGalleryLogging::setService(new PerlimpinpinGalleryNoLogging());
		}

		self::$cores[$key] = new PerlimpinpinGalleryCore($configuration);

		return self::$cores[$key];
	}
}
