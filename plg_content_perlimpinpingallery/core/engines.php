<?php
/**
* @file
* @brief     sigplus Image Gallery Plus javascript engine service classes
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

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

define('PERLIMPINPINGALLERY_RESOURCE_DATABASE', JPATH_CACHE.DIRECTORY_SEPARATOR.'perlimpinpingallery.json');

/**
* Stores meta-information about resource files such as last modified time and content hash of CSS or JavaScript files.
* This prevents stale CSS and JavaScript resources from being delivered to the browser after an extension update by
* augmenting resource file URLs with version information, e.g. sigplus.min.css?v=123456abcdef
*/
class PerlimpinpinGalleryResourceCache {
	/**
	* A JSON database of file meta-information.
	* @var stdClass
	*/
	private $manifest;
	/**
	* The global MD5 hash of the meta-information manifest file.
	* @var string
	*/
	private $hash = '';

	public function __construct() {
		$this->manifest = new stdClass;

		if (!file_exists(PERLIMPINPINGALLERY_RESOURCE_DATABASE)) {
			return;
		}

		$data = file_get_contents(PERLIMPINPINGALLERY_RESOURCE_DATABASE);
		if (empty($data)) {
			return;
		}

		$json = json_decode($data);
		if (!$json instanceof stdClass) {
			return;
		}

		$this->manifest = $json;
		$this->hash = md5($data);
	}

	public function __destruct() {
		$data = json_encode($this->manifest, JSON_FORCE_OBJECT | JSON_UNESCAPED_SLASHES);
		if ($data !== false && $this->hash != md5($data)) {  // entries have been updated in the manifest
			file_put_contents(PERLIMPINPINGALLERY_RESOURCE_DATABASE, $data);
		}
	}

	public function lookup(string $rel_path): stdClass {
		if (!isset($this->manifest->{$rel_path})) {
			$this->manifest->{$rel_path} = new stdClass;
		}
		/** @var stdClass */
		$item =& $this->manifest->{$rel_path};

		$abs_path = JPATH_ROOT.str_replace('/', DIRECTORY_SEPARATOR, $rel_path);
		if (!isset($item->hash) || !is_string($item->hash) ||
			!isset($item->mtime) || !is_int($item->mtime) || filemtime($abs_path) >= $item->mtime) {
			$item->hash = md5_file($abs_path);
			$item->mtime = filemtime($abs_path);
		}

		return $item;
	}
}

/**
* Service class for JavaScript code management.
*/
class PerlimpinpinGalleryEngineServices {
	/** @var list<string> Custom tags added to the page header. */
	private static $custom_tags = array();

	/**
	* True if one of the engines uses the MooTools library.
	* @var bool
	*/
	private $mootools = false;
	/**
	* True if one of the engines uses the jQuery library.
	* @var bool
	*/
	private $jquery = false;
	/**
	* True if one of the engines uses the Bootstrap library.
	* @var bool
	*/
	private $bootstrap = false;
	/**
	* JavaScript snippets to run on HTML DOM ready event.
	* @var array<string>
	*/
	private $scripts = array();

	/**
	* Engine directory.
	* @var array<string,PerlimpinpinGalleryEngine>
	*/
	private $engines = array();

	/**
	* Whether to use uncompressed versions of scripts.
	* @var ?bool
	*/
	public $debug = null;  // true = enabled, false = disabled, null = not set (disabled)

	/** @var PerlimpinpinGalleryResourceCache */
	private $cache;

	/**
	* Singleton instance.
	* @var ?PerlimpinpinGalleryEngineServices
	*/
	private static $object = null;

	public static function initialize(): void {
		if (!isset(self::$object)) {
			self::$object = new PerlimpinpinGalleryEngineServices();
		}
	}

	public static function instance(): PerlimpinpinGalleryEngineServices {
		return self::$object;  // @phpstan-ignore return.type (initialization guaranteed by the time this method is called)
	}

	public function __construct() {
		$this->cache = new PerlimpinpinGalleryResourceCache();
	}

	/**
	* Adds MooTools support.
	*/
	public function addMooTools(): void {
		if ($this->mootools) {
			return;
		}

		// load MooTools Core from CDN
		Factory::getApplication()->getDocument()->addScript('https://cdnjs.cloudflare.com/ajax/libs/mootools/1.4.5/mootools-core-full-nocompat-yc.min.js');

		$this->mootools = true;
	}

	/**
	* Adds jQuery support.
	*/
	public function addJQuery(): void {
		if ($this->jquery) {
			return;
		}

		HTMLHelper::_('jquery.framework');

		$this->jquery = true;
	}

	public function addBootstrap(): void {
		if ($this->bootstrap) {
			return;
		}

		$this->addJQuery();
		HTMLHelper::_('bootstrap.framework');

		$this->bootstrap = true;
	}

	/**
	* Fetch an engine from the engine registry, adding a new instance if necessary.
	* @param string $engine_type Engine type (e.g. "lightbox" or "rotator").
	* @param string $engine A unique name used to instantiate the engine.
	*/
	private function getEngine(string $engine_type, string $engine): PerlimpinpinGalleryEngine {
		if (isset($this->engines[$engine])) {
			return $this->engines[$engine];
		} else {
			return $this->engines[$engine] = PerlimpinpinGalleryEngine::create($engine_type, $engine);
		}
	}

	public function getLightboxEngine(string $lightbox_engine): PerlimpinpinGalleryLightboxEngine {
		try {
			/** @var PerlimpinpinGalleryLightboxEngine */
			$engine = $this->getEngine('lightbox', $lightbox_engine);
		} catch (PerlimpinpinGalleryEngineUnavailableException $e) {
			// the requested pop-up engine does not exist (misspelt name, engine no longer shipped): fall back to the default engine
			if ($lightbox_engine === 'boxplusx') {
				throw $e;
			}
			/** @var PerlimpinpinGalleryLightboxEngine */
			$engine = $this->getEngine('lightbox', 'boxplusx');
		}
		return $engine;
	}

	public function getRotatorEngine(string $rotator_engine): PerlimpinpinGalleryRotatorEngine {
		/** @var PerlimpinpinGalleryRotatorEngine */
		$engine = $this->getEngine('rotator', $rotator_engine);
		return $engine;
	}

	public function getCaptionEngine(string $caption_engine): PerlimpinpinGalleryCaptionEngine {
		/** @var PerlimpinpinGalleryCaptionEngine */
		$engine = $this->getEngine('caption', $caption_engine);
		return $engine;
	}

	public function addCustomTag(string $tag): void {
		if (!in_array($tag, self::$custom_tags)) {
			$document = Factory::getApplication()->getDocument();
			if ($document->getType() == 'html') {  // custom tags are supported by HTML document type only
				/** @var HtmlDocument $document */
				$document->addCustomTag($tag);
			}
			self::$custom_tags[] = $tag;
		}
	}

	/**
	* Returns a path to the minified version of a style or script file if available and newer than the original.
	* @param string $rel_path A path relative to the Joomla root.
	*/
	private function getResourceRelativePath(string $rel_path): string {
		$basename = pathinfo($rel_path, PATHINFO_BASENAME);  // e.g. "sigplus.css"
		$folder = pathinfo($rel_path, PATHINFO_DIRNAME);  // e.g. "/plugins/content/sigplus/css"
		$p = strrpos($basename, '.');  // search from backwards
		if ($p !== false) {
			$filename = substr($basename, 0, $p);  // drop extension from filename
			$extension = substr($basename, $p);
		} else {
			$filename = $basename;
			$extension = '';
		}

		$path = JPATH_ROOT.str_replace('/', DIRECTORY_SEPARATOR, $rel_path);
		$dir = pathinfo($path, PATHINFO_DIRNAME);
		$original = $dir.DIRECTORY_SEPARATOR.$basename;
		$minified = $dir.DIRECTORY_SEPARATOR.$filename.'.min'.$extension;
		if (!$this->debug && (!file_exists($original) || file_exists($minified) && filemtime($minified) >= filemtime($original))) {
			return $folder.'/'.$filename.'.min'.$extension;
		} else {
			return $rel_path;
		}
	}

	/**
	* Returns an URL to the minified version of a style or script file if available and newer than the original.
	* @param string $rel_path A path relative to the Joomla root.
	*/
	private function getResourceURL(string $rel_path): string {
		$rel_path = $this->getResourceRelativePath($rel_path);
		if (parse_url(Uri::base(false), PHP_URL_HOST) != 'localhost') {
			$item = $this->cache->lookup($rel_path);
			if (isset($item->hash) && is_string($item->hash) && $item->hash !== '') {
				$rel_path .= "?v={$item->hash}";  // ensures that the URL is unique
			}
		}
		return Uri::base(true).$rel_path;
	}

	/**
	* Adds standard stylesheet references to the HTML head.
	*/
	public function addStandardStyles(): void {
		$document = Factory::getApplication()->getDocument();
		$document->addStyleSheet($this->getResourceURL('/media/perlimpinpingallery/css/sigplus.css'));
	}

	/**
	* Adds a stylesheet reference to the HTML head.
	* @param string $path Stylesheet path.
	* @param array<string,string>|null $attrs HTML attributes for the link tag.
	*/
	public function addStylesheet(string $path, ?array $attrs = null): void {
		$url = $this->getResourceURL($path);
		$document = Factory::getApplication()->getDocument();
		if (isset($attrs)) {
			if (version_compare(JVERSION, '4.0') >= 0) {
				$document->addStyleSheet($url, array(), $attrs);
			} else {
				$document->addStyleSheet($url, 'text/css', null, $attrs);  // @phpstan-ignore arguments.count, argument.type, argument.type
			}
		} else {
			$document->addStyleSheet($url);
		}
	}

	/**
	* Adds a conditional stylesheet reference for old IE versions.
	* @param string $path Stylesheet path.
	* @param int $version IE version number.
	* @param array<string,string> $attrs HTML attributes for the link tag.
	*/
	public function addConditionalStylesheet(string $path, int $version = 9, array $attrs = array()): void {
		$attr_string = '';
		foreach ($attrs as $key => $value) {
			$attr_string .= ' '.$key.'="'.htmlspecialchars($value).'"';
		}
		$this->addCustomTag('<!--[if lt IE '.$version.']><link rel="stylesheet" href="'.$this->getResourceURL($path).'" type="text/css"'.$attr_string.' /><![endif]-->');
	}

	/**
	* Adds CSS style declarations.
	* @param array<string,array<string,string>> $selectors Map of CSS selectors to style rules.
	*/
	public function addStyles(array $selectors): void {
		$css = '';
		foreach ($selectors as $selector => $rules) {
			if (!empty($rules)) {
				$css .= $selector." {\n";
				foreach ($rules as $name => $value) {
					$css .= $name.':'.$value.";\n";
				}
				$css .= "}\n";
			}
		}

		if (!empty($css)) {
			$document = Factory::getApplication()->getDocument();
			$document->addStyleDeclaration($css);
		}
	}

	/**
	* Adds a script reference to the HTML head.
	*/
	public function addScript(string $path): void {
		$document = Factory::getApplication()->getDocument();
		$document->addScript($this->getResourceURL($path), array(), array('defer' => true));
	}

	/**
	* Appends a JavaScript snippet to the code to be run on the HTML DOM ready event.
	* This method is usually invoked by engines.
	*/
	public function addOnReadyScript(string $script): void {
		$this->scripts[] = $script;
	}

	/**
	* Appends the contents of a JavaScript file to the code to be run on the HTML DOM ready event.
	* @param array<string,string> $map Map of placeholders to replacement values.
	*/
	public function addOnReadyScriptFile(string $path, array $map = array()): void {
		$path = str_replace('/', DIRECTORY_SEPARATOR, $this->getResourceRelativePath($path));
		if ($contents = file_get_contents(JPATH_BASE.DIRECTORY_SEPARATOR.$path)) {
			$search_map = array();
			foreach ($map as $key => $value) {
				$search_map['{$__'.$key.'__$}'] = addslashes($value);
				$search_map['$__'.$key.'__$'] = '"'.addslashes($value).'"';  // wrap into string
			}
			$this->addOnReadyScript(str_replace(array_keys($search_map), array_values($search_map), $contents));
		}
	}

	/**
	* Adds all HTML DOM ready event scripts to the page in an HTML script block.
	* This method is usually invoked in the HTML content generation phase.
	*/
	public function addOnReadyEvent(): void {
		if (!empty($this->scripts)) {
			// add script block to page
			$document = Factory::getApplication()->getDocument();
			$document->addScriptDeclaration('document.addEventListener("DOMContentLoaded", function () {'."\n".implode("\n", $this->scripts)."\n".'}, false);');

			// clear "on ready" event scripts
			$this->scripts = array();  // clear scripts added to document
		}
	}

	/**
	* Saves the JavaScript variable "lightbox" in the current scope to the elements storage.
	* @see self::activateLightbox
	* @param string $display_func JavaScript function code that takes an index, and displays the pop-up window.
	*/
	public function storeLightbox(string $selector, string $display_func): void {
		$selector = json_encode($selector);
		$script = "window.sigplus=window.sigplus||{};window.sigplus.lightbox=window.sigplus.lightbox||{};window.sigplus.lightbox[{$selector}]={$display_func};";
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addOnReadyScript($script);
	}

	/**
	* Adds JavaScript code subscribed to an anchor click event to programmatically activate a gallery.
	* @param int<1,max> $index The (one-based) index of the image within the gallery to show.
	* @see self::storeLightbox
	*/
	public function activateLightbox(string $link_id, string $selector, int $index = 1): bool {
		$link_id = json_encode($link_id);
		$selector = json_encode($selector);
		$zero_index = $index - 1;
		$script =
			"(function (e) {".
				"e && e.addEventListener('click', function () {".
					"var fn = window.sigplus.lightbox[{$selector}];".
					"fn && fn({$zero_index});".
				"});".
			"})(document.getElementById({$link_id}));";
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addOnReadyScript($script);
		return false;
	}
}

PerlimpinpinGalleryEngineServices::initialize();

/**
* Base class for engines based on a javascript framework.
*/
abstract class PerlimpinpinGalleryEngine {
	abstract public function getIdentifier(): string;

	public function getLibrary(): ?string {
		return null;
	}

	/**
	* Adds style sheet references to the HTML @c head element.
	*/
	public function addStyles(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		$instance = PerlimpinpinGalleryEngineServices::instance();
		if (file_exists(JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER.DIRECTORY_SEPARATOR.'engines'.DIRECTORY_SEPARATOR.$this->getIdentifier().DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.$this->getIdentifier().'.css')) {
			$instance->addStylesheet('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/css/'.$this->getIdentifier().'.css');
		}

		// add right-to-left reading order stylesheet (if available)
		$language = Factory::getApplication()->getLanguage();
		if ($language->isRTL() && file_exists(JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER.DIRECTORY_SEPARATOR.'engines'.DIRECTORY_SEPARATOR.$this->getIdentifier().DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.$this->getIdentifier().'.rtl.css')) {
			$instance->addStylesheet('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/css/'.$this->getIdentifier().'.rtl.css');
		}
	}

	protected function addDependencyScripts(): void {
		$instance = PerlimpinpinGalleryEngineServices::instance();

		// add script library dependency
		switch ($this->getLibrary()) {
			case 'mootools':  $instance->addMooTools();  break;
			case 'jquery':    $instance->addJQuery();    break;
			case 'bootstrap': $instance->addBootstrap(); break;
		}
	}

	/**
	* Adds script references to the HTML @c head element.
	* @param string $selector A CSS selector.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, PerlimpinpinGalleryGalleryParameters $params): void {
		$this->addDependencyScripts();
		$instance = PerlimpinpinGalleryEngineServices::instance();
		$instance->addScript('/media/perlimpinpingallery/engines/'.$this->getIdentifier().'/js/'.$this->getIdentifier().'.js');
	}

	/**
	* Factory method for engine instantiation.
	*/
	public static function create(string $engine_type, string $engine): PerlimpinpinGalleryEngine {
		// check for parameters passed to engine
		$pos = strpos($engine, '/');
		if ($pos !== false) {
			$params = array('theme'=>substr($engine, $pos+1));
			$engine = substr($engine, 0, $pos);
		} else {
			$params = array();
		}

		if (!ctype_alnum($engine)) {  // simple name required
			throw new PerlimpinpinGalleryEngineUnavailableException($engine, $engine_type);  // naming failure
		}

		$engine_class = 'PerlimpinpinGallery'.$engine.$engine_type.'Engine';
		$engine_dir = dirname(__FILE__).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'engines';
		if (is_file($engine_file = $engine_dir.DIRECTORY_SEPARATOR.$engine_type.DIRECTORY_SEPARATOR.$engine.'.php')) {
			require_once $engine_file;
		}
		if (class_exists($engine_class)) {
			/** @var PerlimpinpinGalleryEngine $engine_object */
			$engine_object = new $engine_class($params);
			return $engine_object;
		} else {
			throw new PerlimpinpinGalleryEngineUnavailableException($engine, $engine_type);  // inclusion failure
		}
	}
}

/**
* Base class for pop-up window (lightbox-clone) support.
*/
abstract class PerlimpinpinGalleryLightboxEngine extends PerlimpinpinGalleryEngine {
	/**
	* A default constructor that ignores all optional arguments.
	* @param array<string,mixed>|false $_params
	*/
	public function __construct($_params = false) { }
}

/**
* Base class for image rotator support.
*/
abstract class PerlimpinpinGalleryRotatorEngine extends PerlimpinpinGalleryEngine {
	/**
	* Whether the rotator engine has its own built-in way to display image captions.
	*/
	public function isCaptionSupported(): bool {
		return false;
	}
}

/**
* Base class for image caption support.
*/
abstract class PerlimpinpinGalleryCaptionEngine extends PerlimpinpinGalleryEngine {

}
