<?php
/**
* @file
* @brief     sigplus Image Gallery Plus installer script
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

require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'fields'.DIRECTORY_SEPARATOR.'constants.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'setup.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;

define('PERLIMPINPINGALLERY_PLUGIN_PATH', JPATH_ROOT.DIRECTORY_SEPARATOR.'plugins'.DIRECTORY_SEPARATOR.'content'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_PLUGIN_FOLDER);
define('PERLIMPINPINGALLERY_VERSION_FILE', PERLIMPINPINGALLERY_PLUGIN_PATH.DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'version.php');
define('PERLIMPINPINGALLERY_MANIFEST_FILE', PERLIMPINPINGALLERY_PLUGIN_PATH.DIRECTORY_SEPARATOR.'perlimpinpingallery.xml');

/**
* Wrapper for preg_replace that preserves the original value if the operation fails
*
* @template S as string|array<string>
* @param string|array<string> $pattern
* @param string|array<string> $replacement
* @param S $subject
* @param int $limit
* @return S
*/
function preg_replace_fwd(
	$pattern,
	$replacement,
	$subject,
	int $limit = -1
) {
	/** @var S|null */
	$result = preg_replace($pattern, $replacement, $subject, $limit);
	return $result !== null ? $result : $subject;
}

/**
* Wrapper for preg_replace_callback that preserves the original value if the operation fails
*
* @template S as string|array<string>
* @param string|array<string> $pattern
* @param callable $callback
* @param S $subject
* @param int $limit
* @return S
*/
function preg_replace_callback_fwd(
	$pattern,
	$callback,
	$subject,
	int $limit = -1
) {
	/** @var S|null */
	$result = preg_replace_callback($pattern, $callback, $subject, $limit);
	return $result !== null ? $result : $subject;
}

/**
* Class Minify_CSS_Compressor
* @package Minify
*/

/**
* Compress CSS
*
* This is a heavy regex-based removal of whitespace, unnecessary
* comments and tokens, and some CSS value minimization, where practical.
* Many steps have been taken to avoid breaking comment-based hacks,
* including the ie5/mac filter (and its inversion), but expect tricky
* hacks involving comment tokens in 'content' value strings to break
* minimization badly. A test suite is available.
*
* @package Minify
* @author Stephen Clay <steve@mrclay.org>
* @author http://code.google.com/u/1stvamp/ (Issue 64 patch)
* @see https://code.google.com/p/minify/downloads/detail?name=minify-2.1.5.zip
*/

class Minify_CSS_Compressor {

	/**
	* Minify a CSS string
	*
	* @param string $css
	*
	* @param array<mixed> $options (currently ignored)
	*
	* @return string
	*/
	public static function process(string $css, array $options = array()): string
	{
		$obj = new Minify_CSS_Compressor($options);
		return $obj->_process($css);
	}

	/**
	* @var array<mixed>
	*/
	protected $_options = null;

	/**
	* Are we "in" a hack? I.e. are some browsers targeted until the next comment?
	*
	* @var bool
	*/
	protected $_inHack = false;


	/**
	* Constructor
	*
	* @param array<mixed> $options (currently ignored)
	*/
	private function __construct(array $options) {
		$this->_options = $options;
	}

	/**
	* Minify a CSS string
	*
	* @param string $css
	*
	* @return string
	*/
	protected function _process(string $css): string
	{
		$css = str_replace("\r\n", "\n", $css);

		// preserve empty comment after '>'
		// http://www.webdevout.net/css-hacks#in_css-selectors
		$css = preg_replace_fwd('@>/\\*\\s*\\*/@', '>/*keep*/', $css);

		// preserve empty comment between property and value
		// http://css-discuss.incutio.com/?page=BoxModelHack
		$css = preg_replace_fwd('@/\\*\\s*\\*/\\s*:@', '/*keep*/:', $css);
		$css = preg_replace_fwd('@:\\s*/\\*\\s*\\*/@', ':/*keep*/', $css);

		// apply callback to all valid comments (and strip out surrounding ws
		$css = preg_replace_callback_fwd(
			'@\\s*/\\*([\\s\\S]*?)\\*/\\s*@',
			/** @param array<string> $m */
			function(array $m): string { return $this->_commentCB($m); },  // @phpstan-ignore argument.type
			$css
		);

		// remove ws around { } and last semicolon in declaration block
		$css = preg_replace_fwd('/\\s*{\\s*/', '{', $css);
		$css = preg_replace_fwd('/;?\\s*}\\s*/', '}', $css);

		// remove ws surrounding semicolons
		$css = preg_replace_fwd('/\\s*;\\s*/', ';', $css);

		// remove ws around urls
		$css = preg_replace_fwd('/
				url\\(      # url(
				\\s*
				([^\\)]+?)  # 1 = the URL (really just a bunch of non right parenthesis)
				\\s*
				\\)         # )
			/x', 'url($1)', $css);

		// remove ws between rules and colons
		$css = preg_replace_fwd('/
				\\s*
				([{;])              # 1 = beginning of block or rule separator
				\\s*
				([\\*_]?[\\w\\-]+)  # 2 = property (and maybe IE filter)
				\\s*
				:
				\\s*
				(\\b|[#\'"-])        # 3 = first character of a value
			/x', '$1$2:$3', $css);

		// remove ws in selectors
		$css = preg_replace_callback_fwd('/
				(?:              # non-capture
					\\s*
					[^~>+,\\s]+  # selector part
					\\s*
					[,>+~]       # combinators
				)+
				\\s*
				[^~>+,\\s]+      # selector part
				{                # open declaration block
			/x',
			/** @param array<string> $m */
			function(array $m): string { return $this->_selectorsCB($m); },  // @phpstan-ignore argument.type
			$css
		);

		// minimize hex colors
		$css = preg_replace_fwd('/([^=])#([a-f\\d])\\2([a-f\\d])\\3([a-f\\d])\\4([\\s;\\}])/i'
			, '$1#$2$3$4$5', $css);

		// remove spaces between font families
		$css = preg_replace_callback_fwd('/font-family:([^;}]+)([;}])/',
			/** @param array<string> $m */
			function(array $m): string { return $this->_fontFamilyCB($m); },  // @phpstan-ignore argument.type
			$css
		);

		$css = preg_replace_fwd('/@import\\s+url/', '@import url', $css);

		// replace any ws involving newlines with a single newline
		$css = preg_replace_fwd('/[ \\t]*\\n+\\s*/', "\n", $css);

		// separate common descendent selectors w/ newlines (to limit line lengths)
		$css = preg_replace_fwd('/([\\w#\\.\\*]+)\\s+([\\w#\\.\\*]+){/', "$1\n$2{", $css);

		// Use newline after 1st numeric value (to limit line lengths).
		$css = preg_replace_fwd('/
			((?:padding|margin|border|outline):\\d+(?:px|em)?) # 1 = prop : 1st numeric value
			\\s+
			/x'
			,"$1\n", $css);

		// prevent triggering IE6 bug: http://www.crankygeek.com/ie6pebug/
		$css = preg_replace_fwd('/:first-l(etter|ine)\\{/', ':first-l$1 {', $css);  // spellchecker: disable-line

		return trim($css);
	}

	/**
	* Replace what looks like a set of selectors
	*
	* @param array<string> $m regex matches
	*
	* @return string
	*/
	protected function _selectorsCB(array $m): string
	{
		// remove ws around the combinators
		return preg_replace_fwd('/\\s*([,>+~])\\s*/', '$1', $m[0]);
	}

	/**
	* Process a comment and return a replacement
	*
	* @param array<string> $m regex matches
	*
	* @return string
	*/
	protected function _commentCB(array $m): string
	{
		$hasSurroundingWs = (trim($m[0]) !== $m[1]);
		$m = $m[1];
		// $m is the comment content w/o the surrounding tokens,
		// but the return value will replace the entire comment.
		if ($m === 'keep') {
			return '/**/';
		}
		if ($m === '" "') {
			// component of http://tantek.com/CSS/Examples/midpass.html
			return '/*" "*/';
		}
		if (preg_match('@";\\}\\s*\\}/\\*\\s+@', $m)) {
			// component of http://tantek.com/CSS/Examples/midpass.html
			return '/*";}}/* */';
		}
		if ($this->_inHack) {
			// inversion: feeding only to one browser
			if (preg_match('@
					^/               # comment started like /*/
					\\s*
					(\\S[\\s\\S]+?)  # has at least some non-ws content
					\\s*
					/\\*             # ends like /*/ or /**/
				@x', $m, $n)) {
				// end hack mode after this comment, but preserve the hack and comment content
				$this->_inHack = false;
				return "/*/{$n[1]}/**/";
			}
		}
		if (substr($m, -1) === '\\') { // comment ends like \*/
			// begin hack mode and preserve hack
			$this->_inHack = true;
			return '/*\\*/';
		}
		if ($m !== '' && $m[0] === '/') { // comment looks like /*/ foo */
			// begin hack mode and preserve hack
			$this->_inHack = true;
			return '/*/*/';
		}
		if ($this->_inHack) {
			// a regular comment ends hack mode but should be preserved
			$this->_inHack = false;
			return '/**/';
		}
		// Issue 107: if there's any surrounding whitespace, it may be important, so
		// replace the comment with a single space
		return $hasSurroundingWs // remove all other comments
			? ' '
			: '';
	}

	/**
	* Process a font-family listing and return a replacement
	*
	* @param array<string> $m regex matches
	*
	* @return string
	*/
	protected function _fontFamilyCB(array $m): string
	{
		// Issue 210: must not eliminate WS between words in unquoted families
		$pieces = preg_split('/(\'[^\']+\'|"[^"]+")/', $m[1], -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
		$out = 'font-family:';
		while (null !== ($piece = array_shift($pieces))) {  // @phpstan-ignore argument.type
			/** @var string $piece */
			if ($piece[0] !== '"' && $piece[0] !== "'") {
				$piece = preg_replace_fwd('/\\s+/', ' ', $piece);
				$piece = preg_replace_fwd('/\\s?,\\s?/', ',', $piece);
			}
			$out .= $piece;
		}
		return $out . $m[2];
	}
}

return new class () implements InstallerScriptInterface {
	public function install(InstallerAdapter $adapter): bool { return true; }

	public function uninstall(InstallerAdapter $adapter): bool {
		self::removeCacheFolder();
		return true;
	}

	public function update(InstallerAdapter $adapter): bool { return true; }

	public function preflight(string $type, InstallerAdapter $adapter): bool {
		switch ($type) {
			case 'install':
			case 'discover_install':
			case 'update':
				if (defined('PERLIMPINPINGALLERY_VERSION')) {
					$current = PERLIMPINPINGALLERY_VERSION;
				} elseif (file_exists(PERLIMPINPINGALLERY_VERSION_FILE)) {  // available since 1.5.0
					include_once PERLIMPINPINGALLERY_VERSION_FILE;
					$current = PERLIMPINPINGALLERY_VERSION;  // version number of installed plug-in
				} elseif (file_exists(PERLIMPINPINGALLERY_MANIFEST_FILE)) {  // available since 1.4.x
					if (function_exists('simplexml_load_file')) {
						$xml = simplexml_load_file(PERLIMPINPINGALLERY_MANIFEST_FILE);
						$current = $xml !== false ? (string) $xml->version : false;
					} else {
						$current = false;
					}
				} else {  // not yet installed
					$current = false;
				}

				$required = '1.5.0';  // minimum version required for silent upgrade installation to succeed
				$supported = $current === false || $current === '$__'.'VERSION'.'__$' || version_compare($current, $required) >= 0;  // allow upgrading experimental versions

				// raise a warning unless upgrading one Novo version to another Novo version
				if (!$supported) {
					$message = str_replace(array('{$current}','{$required}'), array($current, $required), Text::_('PERLIMPINPINGALLERY_INSTALLER_MIGRATE_SETTINGS'));
					$app = Factory::getApplication();
					$app->enqueueMessage($message, 'warning');
				}

				PerlimpinpinGalleryDatabaseSetup::update();
				break;
		}

		return true;
	}

	public function postflight(string $type, InstallerAdapter $adapter): bool {
		if ($type === 'install' || $type === 'update') {
			self::migrateFromSigplus();  // once: take over an existing sigplus / SIG-Plus plug-in (the marker keeps later updates from redoing it)
		}

		switch ($type) {
			case 'update':
				self::migrateConfiguration();
				self::removeCacheFolder(false);
			case 'install':  // runs after installation is complete
				self::checkDependencies();
				self::installFancybox();
				self::minifyAllStylesheets();
				PerlimpinpinGalleryDatabaseSetup::populate();
				break;
		}

		return true;
	}

	/**
	* Downloads Fancybox 3 onto the site (media/perlimpinpingallery-fancybox3) unless it is already there. A failure never blocks the installation.
	*/
	private static function installFancybox(): void {
		try {
			require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'fancybox.php';
			if (PerlimpinpinGalleryFancyboxInstaller::isInstalled()) {
				return;
			}
			$result = PerlimpinpinGalleryFancyboxInstaller::install();
			Factory::getApplication()->enqueueMessage(
				Text::_($result['ok'] ? 'PERLIMPINPINGALLERY_INSTALLER_FANCYBOX3_OK' : 'PERLIMPINPINGALLERY_INSTALLER_FANCYBOX3_FAIL'),
				$result['ok'] ? 'message' : 'warning'
			);
		} catch (\Throwable $e) {
			// optional step: the plug-in keeps loading Fancybox 3 from cdnjs
		}
	}

	private static function checkDependencies(): void {
		require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'librarian.php';

		$app = Factory::getApplication();
		if (!is_gd_supported() && !is_imagick_supported() && !is_gmagick_supported()) {
			$app->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_LIBRARY_IMAGE'), 'warning');
		}
		if (!function_exists('exif_read_data')) {
			$app->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_LIBRARY_EXIF'), 'warning');
		}
		if (!extension_loaded('openssl')) {
			$app->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_LIBRARY_OPENSSL'), 'warning');
		}
		if (!ini_get('allow_url_fopen')) {
			$app->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_PHP_URL_FOPEN'), 'warning');
		}
		if (!in_array('http', stream_get_wrappers(), true)) {
			$app->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_PHP_HTTP_WRAPPER'), 'warning');
		}
	}

	/**
	* Minifies a group of stylesheets in the specified folder.
	* To be used as a callback function to walkdir.
	* @param string $path The root folder for the traversal.
	* @param array<string> $files The list of files in the current folder.
	* @param array<string> $folders The list of sub-folders in the current folder.
	*/
	public static function minifyStylesheets(string $path, array $files, array $folders): void {
		foreach ($files as $file) {
			if (preg_match('/(?<!\.min)\.css$/', $file)) {
				$original_file_full_path = $path.DIRECTORY_SEPARATOR.$file;
				$minified_file_full_path = $path.DIRECTORY_SEPARATOR.basename($file,'.css').'.min.css';

				// make sure there is no corresponding minified file or the original file has been modified since the minified file was created
				if (file_exists($original_file_full_path) && file_exists($minified_file_full_path)) {
					$original_file_last_modified = filemtime($original_file_full_path);
					$minified_file_last_modified = filemtime($minified_file_full_path);
					if ($original_file_last_modified <= $minified_file_last_modified) {
						continue;
					}
				}

				// minify stylesheet files
				$content = file_get_contents($original_file_full_path);
				if ($content !== false) {
					$stylesheet = Minify_CSS_Compressor::process($content);

					// image url() references are kept as is: the minified file sits next to the original, so relative paths still work

					// write file
					file_put_contents($minified_file_full_path, $stylesheet);
				}
			}
		}
	}

	/**
	* Minifies stylesheets.
	*/
	private static function minifyAllStylesheets(): void {
		require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'filesystem.php';

		walkdir(
			JPATH_ROOT.DIRECTORY_SEPARATOR.'media'.DIRECTORY_SEPARATOR.PERLIMPINPINGALLERY_MEDIA_FOLDER,
			array(),
			-1,
			function(string $path, array $files, array $folders): void {
				self::minifyStylesheets($path, $files, $folders);
			}
		);
	}

	/**
	* Cleans a cache folder.
	* @param bool $complete Whether to remove the folder itself.
	*/
	private static function removeCacheFolder(bool $complete = true): void {
		$folder = JPATH_ROOT.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'perlimpinpingallery';  // use site cache folder, not administrator cache folder
		if (file_exists($folder)) {
			$files = scandir($folder);
			if ($files !== false) {
				foreach ($files as $file) {
					if ($file[0] != '.') {  // skip parent directory entries and hidden files
						unlink($folder.DIRECTORY_SEPARATOR.$file);
					}
				}
				if ($complete) {
					rmdir($folder);
				}
			}
		}
	}

	/**
	* Takes over the settings of the former content plug-in (element "sigplus": sigplus or SIG-Plus up to 1.62.x), once.
	* Joomla fills the new plug-in with the default values of its settings when it installs it, so the values of the former
	* plug-in are laid over those defaults. A marker in the custom_data column of the new plug-in keeps later updates from
	* doing it again (that would overwrite settings changed since). The former plug-in is only switched off, never uninstalled,
	* and nothing is removed from the database.
	*/
	private static function migrateFromSigplus(): void {
		try {
			$db = PerlimpinpinGalleryDatabaseSetup::getDriver();
			$where = ' WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = ';

			$db->setQuery('SELECT extension_id, params, enabled FROM #__extensions'.$where.$db->quote('sigplus'));
			$old = $db->loadObject();
			if (!is_object($old)) {
				return;  // nothing to take over
			}

			$db->setQuery('SELECT extension_id, params, custom_data FROM #__extensions'.$where.$db->quote('perlimpinpingallery'));
			$new = $db->loadObject();
			if (!is_object($new) || (string) $new->custom_data === 'migrated-from-sigplus') {
				return;
			}

			$old_params = json_decode((string) $old->params, true);
			if (!is_array($old_params)) {
				throw new \RuntimeException('the settings of the former plug-in cannot be read');
			}
			$new_params = json_decode((string) $new->params, true);
			$params = is_array($new_params) ? $new_params : [];
			if (!empty($old_params)) {
				$params = array_merge($params, $old_params);  // the values of the former plug-in win over the defaults
			}
			$params_string = json_encode($params);
			if ($params_string === false) {
				throw new \RuntimeException('settings cannot be encoded');
			}

			$enabled = (int) $old->enabled === 1 ? ', enabled = 1' : '';
			$db->setQuery('UPDATE #__extensions SET params = '.$db->quote($params_string).', custom_data = '.$db->quote('migrated-from-sigplus').$enabled.' WHERE extension_id = '.(int) $new->extension_id);
			$db->execute();
			if ($enabled !== '') {  // the new plug-in is on: the former one goes off
				$db->setQuery('UPDATE #__extensions SET enabled = 0 WHERE extension_id = '.(int) $old->extension_id);
				$db->execute();
			}
			Factory::getApplication()->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_FROM_SIGPLUS'), 'message');
		} catch (\Throwable $e) {
			Factory::getApplication()->enqueueMessage(Text::_('PERLIMPINPINGALLERY_INSTALLER_FROM_SIGPLUS_FAILED'), 'warning');
		}
	}

	private static function migrateConfiguration(): void {
		$db = PerlimpinpinGalleryDatabaseSetup::getDriver();

		// read existing plug-in configuration settings
		$db->setQuery('SELECT params FROM #__extensions WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = '.$db->quote('perlimpinpingallery'));
		/** @var ?string */
		$old_params_string = $db->loadResult();
		/** @var ?array<string,mixed> */
		$old_params = isset($old_params_string) ? json_decode($old_params_string, true) : null;

		// make sure we are migrating a 1.4.x installation to a 1.5.x installation
		if (   !empty($old_params)
			&& !isset($old_params['preview_width'])
			&& !isset($old_params['preview_height'])
			&& !isset($old_params['library_image'])
			&& !isset($old_params['tag_gallery'])
		) {
			$new_params = PerlimpinpinGalleryDatabaseSetup::migrateExtensionConfiguration($old_params);

			// store the combined new and existing plug-in settings back as a JSON string
			$param_string = json_encode($new_params);
			if ($param_string !== false) {
				$db->setQuery('UPDATE #__extensions SET params = ' . $db->quote($param_string) . ' WHERE type = '.$db->quote('plugin').' AND folder = '.$db->quote('content').' AND element = '.$db->quote('perlimpinpingallery'));
				$db->execute();
			}
		}
	}
};
