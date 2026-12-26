<?php
/**
* @file
* @brief     Perlimpinpin Gallery status panel (administration back-end)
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

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/**
* Shows a read-only status table: versions, PHP extensions, database tables and folders.
*/
class StatusField extends FormField {
	protected $type = 'Status';

	protected function getLabel(): string {
		return '';
	}

	protected function getInput(): string {
		Factory::getApplication()->getLanguage()->load('plg_content_perlimpinpingallery', JPATH_ADMINISTRATOR);

		// "Clear the log" button: answered here, while the settings page is being built (same address and session, no com_ajax needed).
		// It deletes a file, so it is accepted as a POST request only, from a super administrator, with the session token in the request body.
		$app = Factory::getApplication();
		if ($app->getInput()->post->getString('sigplus_clearlog', '') === '1') {
			$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_CLEAR_FAILED')];
			$user = $app->getIdentity();
			if ($user !== null && $user->authorise('core.admin') && Session::checkToken('post')) {
				try {
					require_once dirname(__DIR__, 2).'/core/imagegenerator.php';
					$path = \PerlimpinpinGalleryWatermarkStamp::errorLogPath();
					$done = !is_file($path) || @unlink($path) || @file_put_contents($path, '') !== false;
					$data = ['ok' => $done, 'message' => Text::_($done ? 'PERLIMPINPINGALLERY_STATUS_ERRLOG_CLEARED' : 'PERLIMPINPINGALLERY_STATUS_ERRLOG_CLEAR_FAILED'), 'empty' => Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_EMPTY')];
				} catch (\Throwable $e) {
					$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_CLEAR_FAILED')];
				}
			}
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			if (!headers_sent()) {
				header('Content-Type: application/json; charset=utf-8');
				header('Cache-Control: no-store');
			}
			echo json_encode($data);
			$app->close();
		}

		// General
		$general = [];
		$general[] = [Text::_('PERLIMPINPINGALLERY_STATUS_VERSION'), $this->pluginVersion(), null];
		$general[] = [Text::_('PERLIMPINPINGALLERY_STATUS_JOOMLA'), htmlspecialchars(JVERSION), null];
		$general[] = [Text::_('PERLIMPINPINGALLERY_STATUS_PHP'), htmlspecialchars(PHP_VERSION), version_compare(PHP_VERSION, '8.1.0', '>=')];
		$general[] = [Text::_('PERLIMPINPINGALLERY_STATUS_BUTTON'), $this->yesNo(PluginHelper::isEnabled('editors-xtd', 'perlimpinpingallery')), null];
		if (defined('PERLIMPINPINGALLERY_LOGGING') && PERLIMPINPINGALLERY_LOGGING) {
			$general[] = [Text::_('PERLIMPINPINGALLERY_STATUS_LOGGING_MODE'), Text::_('PERLIMPINPINGALLERY_STATUS_ENABLED'), false];
		}

		// Image libraries and watermark: same checks as the list "Image processing library" of the advanced configuration, so both always agree
		require_once dirname(__DIR__, 2).'/core/librarian.php';
		$images = [];
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_LIB_GD'), $this->libraryState('gd', is_gd_supported()), extension_loaded('gd') ? is_gd_supported() : false];
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_LIB_IMAGICK'), $this->libraryState('imagick', is_imagick_supported()), extension_loaded('imagick') ? is_imagick_supported() : null];
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_LIB_GMAGICK'), $this->libraryState('gmagick', is_gmagick_supported()), extension_loaded('gmagick') ? is_gmagick_supported() : null];
		[$used_html, $used_ok] = $this->libraryUsed();
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_LIB_USED'), $used_html, $used_ok];
		$freetype = extension_loaded('gd') && function_exists('imagettftext') && !empty(gd_info()['FreeType Support']);
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_FREETYPE'), $this->yesNo($freetype), $freetype];
		$fonts = glob(dirname(__DIR__, 2).'/fonts/*.ttf');
		$font_count = $fonts === false ? 0 : count($fonts);
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_FONTS'), $font_count.' / 7', $font_count >= 7];
		[$test_html, $test_ok] = $this->watermarkTest();
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_WMTEST'), $test_html, $test_ok];
		$images[] = [Text::_('PERLIMPINPINGALLERY_STATUS_WMLOG'), $this->watermarkLog(), null];

		// Formats and options (optional PHP extensions)
		$formats = [];
		$exif = extension_loaded('exif') && function_exists('exif_read_data');
		$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_EXIF'), $this->yesNo($exif).'<div class="small text-muted mt-1">'.Text::_($exif ? 'PERLIMPINPINGALLERY_STATUS_EXIF_WHY_OK' : 'PERLIMPINPINGALLERY_STATUS_EXIF_WHY_NO').'</div>', $exif];
		$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_MBSTRING'), $this->yesNo(extension_loaded('mbstring')), null];
		$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_OPENSSL'), $this->yesNo(extension_loaded('openssl')), null];
		$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_URL_FOPEN'), $this->yesNo((bool) ini_get('allow_url_fopen')), null];

		// Fancybox 3 source (cdnjs or local copy)
		$fb_dir = JPATH_ROOT.'/media/perlimpinpingallery-fancybox3/';
		$fb_local = is_file($fb_dir.'jquery.fancybox.min.js') && is_file($fb_dir.'jquery.fancybox.min.css');
		$fb_choice = (string) $this->form->getValue('fancybox3_source', 'params', 'cdn');
		if ($fb_choice === 'local') {
			$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_FANCYBOX3'), $fb_local ? Text::_('PERLIMPINPINGALLERY_STATUS_FANCYBOX3_LOCAL') : Text::_('PERLIMPINPINGALLERY_STATUS_FANCYBOX3_MISSING'), $fb_local];
		} else {
			$formats[] = [Text::_('PERLIMPINPINGALLERY_STATUS_FANCYBOX3'), Text::_('PERLIMPINPINGALLERY_STATUS_FANCYBOX3_CDN'), null];
		}

		// Database and folders
		$folders = [];
		$missing = $this->missingTables();
		$folders[] = [Text::_('PERLIMPINPINGALLERY_STATUS_DATABASE'), $missing === [] ? Text::_('PERLIMPINPINGALLERY_STATUS_OK') : Text::_('PERLIMPINPINGALLERY_STATUS_MISSING').' '.htmlspecialchars(implode(', ', $missing)), $missing === []];
		$base = trim((string) $this->form->getValue('base_folder', 'params', 'images'));
		if ($base !== '' && !preg_match('#^([A-Za-z]:)?[\\\\/]#', $base)) {
			$path = JPATH_ROOT.'/'.$base;
			$folders[] = [Text::_('PERLIMPINPINGALLERY_STATUS_BASEFOLDER').' <code>'.htmlspecialchars($base).'</code>', is_dir($path) ? Text::_('PERLIMPINPINGALLERY_STATUS_OK') : Text::_('PERLIMPINPINGALLERY_STATUS_MISSING'), is_dir($path)];
		}
		$cache = JPATH_ROOT.'/cache';
		$folders[] = [Text::_('PERLIMPINPINGALLERY_STATUS_CACHE'), is_writable($cache) ? Text::_('PERLIMPINPINGALLERY_STATUS_WRITABLE') : Text::_('PERLIMPINPINGALLERY_STATUS_NOT_WRITABLE'), is_writable($cache)];

		return '<div class="sigplus-info w-100">'
			.'<p>'.Text::_('PERLIMPINPINGALLERY_STATUS_INTRO').'</p>'
			.$this->table('PERLIMPINPINGALLERY_STATUS_SEC_GENERAL', $general)
			.$this->table('PERLIMPINPINGALLERY_STATUS_SEC_IMAGES', $images)
			.$this->table('PERLIMPINPINGALLERY_STATUS_SEC_FORMATS', $formats)
			.$this->table('PERLIMPINPINGALLERY_STATUS_SEC_FOLDERS', $folders)
			.$this->table('PERLIMPINPINGALLERY_STATUS_SEC_ERRORS', [[Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG'), $this->errorLogBlock(), null]])
			.'</div>';
	}

	/**
	* A titled table of rows [label, value, state]: state true = correct (green badge), false = to check (orange badge), null = information.
	* @param array<array{string,string,?bool}> $rows
	*/
	private function table(string $title, array $rows): string {
		$html = '<h4 class="mt-4">'.htmlspecialchars(Text::_($title)).'</h4>'
			.'<table class="table table-striped" style="max-width:52rem"><thead><tr><th>'.Text::_('PERLIMPINPINGALLERY_STATUS_ITEM').'</th><th>'.Text::_('PERLIMPINPINGALLERY_STATUS_VALUE').'</th></tr></thead><tbody>';
		foreach ($rows as [$label, $value, $ok]) {
			$badge = '';
			if ($ok === true) {
				$badge = ' <span class="badge bg-success">&#10003;</span>';
			} elseif ($ok === false) {
				$badge = ' <span class="badge bg-warning text-dark">!</span>';
			}
			$html .= '<tr><td>'.$label.'</td><td>'.$value.$badge.'</td></tr>';
		}
		return $html.'</tbody></table>';
	}

	/**
	* Draws a text watermark on a small generated photo with the image library Perlimpinpin Gallery uses, to show whether it works on this server.
	* @return array{string,?bool} The message and whether the test succeeded.
	*/
	private function watermarkTest(): array {
		$files = [];
		try {
			require_once dirname(__DIR__, 2).'/fields/constants.php';
			require_once dirname(__DIR__, 2).'/core/core.php';

			/** @var string $cache */
			$cache = Factory::getApplication()->get('cache_path', JPATH_CACHE);
			if (!is_dir($cache) || !is_writable($cache)) {
				return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FAIL', htmlspecialchars($cache).' ('.Text::_('PERLIMPINPINGALLERY_STATUS_NOT_WRITABLE').')'), false];
			}

			$id = uniqid('sigwt', true);
			$photo = $cache.DIRECTORY_SEPARATOR.$id.'.jpg';
			$files[] = $photo;
			if (extension_loaded('gd')) {
				$image = imagecreatetruecolor(600, 400);
				imagefilledrectangle($image, 0, 0, 599, 399, imagecolorallocate($image, 48, 112, 176));
				imagejpeg($image, $photo, 90);
			} elseif (extension_loaded('imagick')) {
				$image = new \Imagick();
				$image->newImage(600, 400, new \ImagickPixel('#3070b0'));
				$image->setImageFormat('jpeg');
				$image->writeImage($photo);
			}
			if (!is_file($photo)) {
				return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FAIL', 'no image library'), false];
			}

			$params = new \PerlimpinpinGalleryGalleryParameters();
			$params->setArray(['watermark-position' => 'se', 'watermark-text' => '© test', 'watermark-size' => 30], false);
			$stamp = \PerlimpinpinGalleryWatermarkStamp::render($params, false, 600, $cache);
			if ($stamp === false) {
				$font = \PerlimpinpinGalleryWatermarkStamp::fontPath('dejavu-sans-bold');
				if (!is_file($font)) {
					return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FONT', htmlspecialchars($font)), false];
				}
				return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FAIL', Text::_('PERLIMPINPINGALLERY_STATUS_FREETYPE')), false];
			}
			$files[] = $stamp;

			$library = (string) $this->form->getValue('library_image', 'params', 'default');
			$properties = new \PerlimpinpinGalleryWatermarkProperties('se', 10, 10, 85);
			$attempt = function (\PerlimpinpinGalleryImageLibrary $lib) use ($photo, $stamp, $properties, $cache, $id, &$files): string {
				$out = $cache.DIRECTORY_SEPARATOR.$id.'-'.get_class($lib).'.jpg';
				$files[] = $out;
				try {
					$ok = $lib->createWatermarked($photo, $stamp, $out, $properties);
				} catch (\Throwable $e) {
					return $e->getMessage() !== '' ? $e->getMessage() : get_class($e);
				}
				return ($ok && is_file($out) && filesize($out) > 0 && @getimagesize($out) !== false) ? '' : 'no file written';
			};

			$selected = \PerlimpinpinGalleryImageLibrary::instantiate($library);
			$name = str_replace('PerlimpinpinGalleryImageLibrary', '', get_class($selected));
			$name = $name === '' ? 'none' : $name;
			$error = $attempt($selected);
			if ($error === '') {
				return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_OK', htmlspecialchars($name)), true];
			}
			if (!($selected instanceof \PerlimpinpinGalleryImageLibraryGD) && function_exists('is_gd_supported') && is_gd_supported()) {
				if ($attempt(new \PerlimpinpinGalleryImageLibraryGD()) === '') {
					return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FALLBACK', htmlspecialchars($name), htmlspecialchars($error)), false];
				}
			}
			return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FAIL', htmlspecialchars($name.': '.$error)), false];
		} catch (\Throwable $e) {
			return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_WMTEST_FAIL', htmlspecialchars($e->getMessage())), false];
		} finally {
			foreach ($files as $file) {
				if (is_string($file) && is_file($file)) {
					@unlink($file);
				}
			}
		}
	}

	/**
	* State of an image library: not installed, installed but unusable (JPEG, PNG or GIF missing, so not offered in the list), or available.
	*/
	private function libraryState(string $extension, bool $supported): string {
		if (!extension_loaded($extension)) {
			return Text::_('PERLIMPINPINGALLERY_STATUS_UNAVAILABLE');
		}
		return $supported ? Text::_('PERLIMPINPINGALLERY_STATUS_AVAILABLE') : Text::_('PERLIMPINPINGALLERY_STATUS_LIB_INCOMPLETE');
	}

	/**
	* The library Perlimpinpin Gallery really uses, resolved from the "Image processing library" setting.
	* @return array{string,?bool}
	*/
	private function libraryUsed(): array {
		try {
			require_once dirname(__DIR__, 2).'/fields/constants.php';
			require_once dirname(__DIR__, 2).'/core/core.php';
			$setting = (string) $this->form->getValue('library_image', 'params', 'default');
			$class = get_class(\PerlimpinpinGalleryImageLibrary::instantiate($setting));
			$names = [
				'PerlimpinpinGalleryImageLibraryGD' => Text::_('PERLIMPINPINGALLERY_LIBRARY_IMAGE_GD'),
				'PerlimpinpinGalleryImageLibraryGmagick' => Text::_('PERLIMPINPINGALLERY_LIBRARY_IMAGE_GMAGICK'),
				'PerlimpinpinGalleryImageLibraryImagick' => Text::_('PERLIMPINPINGALLERY_LIBRARY_IMAGE_IMAGICK'),
			];
			if (!isset($names[$class])) {
				return [Text::_('PERLIMPINPINGALLERY_STATUS_LIB_USED_NONE'), false];
			}
			$labels = ['default' => 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_DEFAULT', 'gd' => 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_GD', 'gmagick' => 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_GMAGICK', 'imagick' => 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_IMAGICK', 'none' => 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_NONE'];
			$label = Text::_($labels[$setting] ?? 'PERLIMPINPINGALLERY_LIBRARY_IMAGE_DEFAULT');
			return [Text::sprintf('PERLIMPINPINGALLERY_STATUS_LIB_USED_VALUE', htmlspecialchars($names[$class]), htmlspecialchars($label)), true];
		} catch (\Throwable $e) {
			return [htmlspecialchars($e->getMessage()), false];
		}
	}

	/** Last lines of the watermark log written by the galleries. */
	private function watermarkLog(): string {
		try {
			$path = \PerlimpinpinGalleryWatermarkStamp::logPath();
			$lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
		} catch (\Throwable $e) {
			$lines = false;
		}
		if (!is_array($lines) || $lines === []) {
			return Text::_('PERLIMPINPINGALLERY_STATUS_WMLOG_EMPTY');
		}
		return '<pre class="mb-0" style="white-space:pre-wrap;font-size:.8em">'.htmlspecialchars(implode("\n", array_map([$this, 'translateLogLine'], array_slice($lines, -8)))).'</pre>';
	}

	/** The error log with its file path and a button that empties it. */
	private function errorLogBlock(): string {
		try {
			require_once dirname(__DIR__, 2).'/core/imagegenerator.php';
			$path = \PerlimpinpinGalleryWatermarkStamp::errorLogPath();
		} catch (\Throwable $e) {
			$path = '';
		}
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		$script = '(function(){var TOK='.json_encode(Session::getFormToken(), $flags).';'
			.<<<'JS'
function init(){var b=document.getElementById("sigplus-clearlog");if(!b){return;}var box=document.getElementById("sigplus-errlog"),m=document.getElementById("sigplus-clearlog-msg");
b.addEventListener("click",function(){b.disabled=true;m.textContent="";var f=new URLSearchParams();f.set("sigplus_clearlog","1");f.set(TOK,"1");
fetch(window.location.pathname+window.location.search,{method:"POST",credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"},body:f})
.then(function(r){return r.json();}).then(function(d){m.textContent=d.message||"";if(d.ok){box.textContent=d.empty||"";}b.disabled=false;})
.catch(function(){m.textContent="?";b.disabled=false;});});}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}})();
JS;
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($script);
		return '<div id="sigplus-errlog">'.$this->errorLog().'</div>'
			.'<div class="mt-2 small text-muted">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_FILE')).' <code>'.htmlspecialchars($path).'</code></div>'
			.'<div class="mt-2"><button type="button" class="btn btn-sm btn-outline-danger" id="sigplus-clearlog">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_CLEAR')).'</button> <span id="sigplus-clearlog-msg" class="ms-2" role="status"></span></div>';
	}

	/** Last lines of the error log (watermark and ZIP archive failures). */
	private function errorLog(): string {
		try {
			require_once dirname(__DIR__, 2).'/core/imagegenerator.php';
			$path = \PerlimpinpinGalleryWatermarkStamp::errorLogPath();
			$lines = is_file($path) ? file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
		} catch (\Throwable $e) {
			$lines = false;
		}
		if (!is_array($lines) || $lines === []) {
			return Text::_('PERLIMPINPINGALLERY_STATUS_ERRLOG_EMPTY');
		}
		return '<pre class="mb-0" style="white-space:pre-wrap;font-size:.8em">'.htmlspecialchars(implode("\n", array_map([$this, 'translateLogLine'], array_slice($lines, -15)))).'</pre>';
	}

	/**
	* Shows a line of the watermark or error log in the language of the administrator. The files keep the English lines written by the gallery;
	* the date and time, file names, paths and messages of the image library are kept as they are. A line that is not recognised is left unchanged.
	*/
	private function translateLogLine(string $line): string {
		if (!preg_match('/^(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d) (.*)$/s', $line, $parts)) {
			return $line;
		}
		[, $time, $text] = $parts;
		$prefix = '';
		if (strncmp($text, 'ERROR ', 6) === 0) {
			$prefix = 'ERROR ';
			$text = substr($text, 6);
		}
		$patterns = [
			['/^PAUSE (\S*) - server time limit reached.*$/s', 'PERLIMPINPINGALLERY_LOG_PAUSE'],
			['/^(\S+) - could not save the watermarked image\. ?(.*)$/s', 'PERLIMPINPINGALLERY_LOG_SAVE_FAILED'],
			['/^Library failed \((.*)\), retrying with GD: (.*)$/s', 'PERLIMPINPINGALLERY_LOG_LIB_RETRY'],
			['/^(\S+) - the watermark needs a text or a logo.*$/s', 'PERLIMPINPINGALLERY_LOG_NEEDS_STAMP'],
			['/^(\S+) - the text watermark needs the GD extension.*$/s', 'PERLIMPINPINGALLERY_LOG_NEEDS_GD'],
			['/^(\S+) - font file not found: (.*) \(the fonts folder.*$/s', 'PERLIMPINPINGALLERY_LOG_FONT'],
			['/^(\S+) - unable to prepare the watermark.*$/s', 'PERLIMPINPINGALLERY_LOG_PREPARE'],
			['/^ZIP (\S+) - (\S+) could not be reduced \((\d+x\d+)\), the original size is used\. ?(.*)$/s', 'PERLIMPINPINGALLERY_LOG_ZIP_FAILED'],
		];
		foreach ($patterns as [$regex, $key]) {
			if (preg_match($regex, $text, $found)) {
				array_shift($found);
				$message = Text::sprintf($key, ...array_pad($found, 4, ''));
				return $time.' '.$prefix.trim($message);
			}
		}
		return $line;
	}

	private function yesNo(bool $value): string {
		return Text::_($value ? 'PERLIMPINPINGALLERY_STATUS_AVAILABLE' : 'PERLIMPINPINGALLERY_STATUS_UNAVAILABLE');
	}

	private function pluginVersion(): string {
		$file = dirname(__DIR__, 2).'/perlimpinpingallery.xml';
		if (is_file($file)) {
			$xml = simplexml_load_file($file);
			if ($xml !== false && isset($xml->version)) {
				return htmlspecialchars((string) $xml->version);
			}
		}
		return '?';
	}

	/** @return array<string> */
	private function missingTables(): array {
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);
			$existing = array_map('strtolower', $db->getTableList());
			$prefix = $db->getPrefix();
			$missing = [];
			foreach (['language', 'country', 'property', 'folder', 'foldercaption', 'hierarchy', 'view', 'image', 'caption', 'imageview'] as $name) {
				if (!in_array(strtolower($prefix.'perlimpinpingallery_'.$name), $existing, true)) {
					$missing[] = 'perlimpinpingallery_'.$name;
				}
			}
			return $missing;
		} catch (\Throwable $e) {
			return ['?'];
		}
	}
}
