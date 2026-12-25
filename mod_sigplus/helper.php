<?php
/**
* @file
* @brief     sigplus Image Gallery Plus module for Joomla
* @package   SIG-Plus (mod_sigplus)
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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

/**
* Triggered when a mandatory dependency is missing or there is a version mismatch.
*/
class SigPlusNovoModuleDependencyException extends Exception {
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
		$this->version_module = SIGPLUS_VERSION_MODULE;
		$this->version_plugin = isset($version) ? $version : 'SIGPLUS_UNKNOWN';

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

class SigPlusNovoModuleHelper {
	/**
	* Holds the core instance.
	* @var ?SigPlusNovoCore
	*/
	private static $cores = [];

	/**
	* Imports module dependencies.
	*/
	public static function import(bool $use_defaults = true): SigPlusNovoCore {
		$key = $use_defaults ? 'defaults' : 'plain';
		if (isset(self::$cores[$key])) {
			return self::$cores[$key];
		}

		// load sigplus content plug-in
		if (!PluginHelper::importPlugin('content', SIGPLUS_PLUGIN_FOLDER)) {
			throw new SigPlusNovoModuleDependencyException('SIGPLUS_EXCEPTION_DEPENDENCY_MISSING');
		}

		if (!defined('SIGPLUS_VERSION')) {
			throw new SigPlusNovoModuleDependencyException('SIGPLUS_EXCEPTION_DEPENDENCY_MISMATCH');
		}

		// the module and the plug-in are released separately: they must share the same major.minor version (patch releases may differ)
		if (SIGPLUS_VERSION_MODULE !== '$__'.'VERSION'.'__$' && implode('.', array_slice(explode('.', SIGPLUS_VERSION_MODULE), 0, 2)) !== implode('.', array_slice(explode('.', SIGPLUS_VERSION), 0, 2))) {
			throw new SigPlusNovoModuleDependencyException('SIGPLUS_EXCEPTION_DEPENDENCY_MISMATCH', SIGPLUS_VERSION);
		}

		// load sigplus content plug-in parameters
		$plugin = PluginHelper::getPlugin('content', SIGPLUS_PLUGIN_FOLDER);
		$params = null;
		if (is_object($plugin) && isset($plugin->params) && is_string($plugin->params)) {
			$params = json_decode($plugin->params);
			if (!is_object($params)) {
				$params = null;
			}
		}

		// create configuration parameter objects
		$service_params = new SigPlusNovoServiceParameters();
		$service_params->setParameters($params);
		$gallery_params = new SigPlusNovoGalleryParameters();
		if ($use_defaults) {  // plug-in defaults for galleries may be switched off
			$gallery_params->setParameters($params);
		}
		$configuration = new SigPlusNovoConfigurationParameters($service_params, $gallery_params);

		if (SIGPLUS_LOGGING || $configuration->service->debug_server === 'verbose') {
			SigPlusNovoLogging::setService(new SigPlusNovoHTMLLogging());
		} else {
			SigPlusNovoLogging::setService(new SigPlusNovoNoLogging());
		}

		self::$cores[$key] = new SigPlusNovoCore($configuration);

		return self::$cores[$key];
	}
}
