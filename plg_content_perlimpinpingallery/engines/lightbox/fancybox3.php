<?php
/**
* @file
* @brief     sigplus Image Gallery Plus Fancybox3 lightweight pop-up window engine
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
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

require_once dirname(__DIR__, 2).'/core/fancybox.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

/**
* Support class for jQuery-based Fancybox3 pop-up window engine.
* @see https://fancyapps.com/fancybox/3/
*/
class PerlimpinpinGalleryFancybox3LightboxEngine extends PerlimpinpinGalleryLightboxEngine {
	/** Folder (relative to the site root) holding a local copy of Fancybox 3, see the "fancybox3_source" setting. */
	public const LOCAL_FOLDER = 'media/perlimpinpingallery-fancybox3';
	private const CDN_FOLDER = 'https://cdnjs.cloudflare.com/ajax/libs/fancybox/3.5.7';

	/**
	* Whether the local copy of Fancybox 3 (jquery.fancybox.min.js and .css) is present on the site.
	*/
	public static function hasLocalFiles(): bool {
		$folder = JPATH_ROOT.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, self::LOCAL_FOLDER).DIRECTORY_SEPARATOR;
		return is_file($folder.'jquery.fancybox.min.js') && is_file($folder.'jquery.fancybox.min.css');
	}

	/**
	* Folder (URL) Fancybox 3 files are loaded from: the site when chosen and complete, otherwise cdnjs.
	*/
	private function sourceUrl(): string {
		$source = 'cdn';
		try {
			$plugin = PluginHelper::getPlugin('content', 'perlimpinpingallery');
			if ($plugin && !empty($plugin->params)) {
				$source = (string) (new Registry($plugin->params))->get('fancybox3_source', 'cdn');
			}
		} catch (\Throwable $e) {
			// fall back to the default
		}
		if ($source === 'local' && self::hasLocalFiles()) {
			return rtrim(Uri::root(true), '/').'/'.self::LOCAL_FOLDER;
		}
		return self::CDN_FOLDER;
	}

	/**
	* Attributes making the browser refuse a CDN file that differs from the official Fancybox 3.5.7 file.
	* Empty for the local copy, which is checked when it is installed.
	*
	* @param string $name File name, jquery.fancybox.min.js or jquery.fancybox.min.css.
	*/
	private function integrityAttributes(string $name): array {
		if ($this->sourceUrl() !== self::CDN_FOLDER || !isset(PerlimpinpinGalleryFancyboxInstaller::INTEGRITY[$name])) {
			return array();
		}
		return array('integrity' => 'sha384-'.PerlimpinpinGalleryFancyboxInstaller::INTEGRITY[$name], 'crossorigin' => 'anonymous');
	}

	public function getIdentifier(): string {
		return 'fancybox3';
	}

	public function getLibrary(): string {
		return 'jquery';
	}

	/**
	* Adds style sheet references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addStyles(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		$document = Factory::getApplication()->getDocument();
		$document->addStyleSheet($this->sourceUrl().'/jquery.fancybox.min.css', array(), $this->integrityAttributes('jquery.fancybox.min.css'));
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		$instance = PerlimpinpinGalleryEngineServices::instance();

		$this->addDependencyScripts();

		$document = Factory::getApplication()->getDocument();
		$document->addScript($this->sourceUrl().'/jquery.fancybox.min.js', array(), array('defer' => true) + $this->integrityAttributes('jquery.fancybox.min.js'));

		$js_params = array();
		$js_params['loop'] = $params->loop;
		$js_params['protect'] = $params->protection;
		if ($params->lightbox_slideshow) {
			$slideshow_params = array();
			$slideshow_params['speed'] = $params->lightbox_slideshow;
			$slideshow_params['autoStart'] = $params->lightbox_autostart;
			$js_params['slideShow'] = $slideshow_params;
		} else {
			$js_params['slideShow'] = false;
		}
		if (!isset($params->lightbox_thumbs)) {
			$js_params['thumbs'] = false;
		}
		$language = Factory::getApplication()->getLanguage();
		$language_code = substr($language->getTag(), 0, 2);
		$js_params['lang'] = $language_code;
		switch ($language_code) {
			case 'en':
			case 'de':
				// English and German localization is included in the CDN-distributed Fancybox3 version
				break;
			default:
				// import localization for all supported languages
				$instance->addScript('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/js/'.$this->getIdentifier().'.lang.js');
		}
		$buttons = array();
		$buttons[] = 'zoom';
		$user = Factory::getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
		if ($params->download !== null && in_array($params->download, $user->getAuthorisedViewLevels())) {  // check if user is authorized to download image
			$buttons[] = 'download';
		}
		$buttons[] = 'slideShow';
		$buttons[] = 'fullScreen';
		$buttons[] = 'thumbs';
		$buttons[] = 'close';
		$js_params['buttons'] = $buttons;
		$js_params = array_merge($js_params, $params->lightbox_params);
		$script =
			'jQuery('.json_encode($selector, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).')'.
				'.attr("data-fancybox", '.json_encode($params->id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).')'.
				'.fancybox(jQuery.extend({'.
					'caption: function(instance,item) {'.
						'return jQuery(this).data("summary") || "";'.
					'},'.
					'afterShow: function(instance,current) {'.
						'var src = current.opts.$orig.data("download");'.
						'if (src)'.
							'jQuery("[data-fancybox-download]").attr("href",src);'.
					'}'.
				'},'.json_encode($js_params, JSON_FORCE_OBJECT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).'));';
		$instance->addOnReadyScript($script);
	}
}
