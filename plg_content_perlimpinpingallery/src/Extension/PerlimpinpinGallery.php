<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla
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

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Plugin\AjaxEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

if (!defined('PERLIMPINPINGALLERY_VERSION_PLUGIN')) {
	define('PERLIMPINPINGALLERY_VERSION_PLUGIN', '2.0.0');
}
if (!defined('PERLIMPINPINGALLERY_DEBUG')) {
	/** Triggers debug mode (uncompressed scripts). */
	define('PERLIMPINPINGALLERY_DEBUG', false);
}
if (!defined('PERLIMPINPINGALLERY_LOGGING')) {
	/** Triggers logging mode (verbose status messages in the output). */
	define('PERLIMPINPINGALLERY_LOGGING', false);
}

require_once dirname(__DIR__, 2).'/fields/constants.php';
require_once dirname(__DIR__, 2).'/core/core.php';

/**
* sigplus Image Gallery Plus plug-in (Joomla 5/6 structure).
*/
final class PerlimpinpinGallery extends CMSPlugin implements SubscriberInterface {
	/**
	* Activation tag used to produce galleries with the plug-in.
	* @var string
	*/
	private $tag_gallery = 'gallery';
	/**
	* Activation tag used to produce a lightbox-powered link with the plug-in.
	* @var string
	*/
	private $tag_lightbox = 'lightbox';
	/**
	* Core service object.
	* @var ?\PerlimpinpinGalleryCore
	*/
	private $core;

	/**
	* Événements Joomla écoutés par le plugin.
	*/
	public static function getSubscribedEvents(): array {
		return [
			'onContentPrepare'        => 'onContentPrepare',
			'onExtensionAfterSave'    => 'onExtensionAfterSave',
			'onAjaxPerlimpinpingallery'           => 'onAjaxPerlimpinpingallery',
		];
	}

	/**
	* Lit les balises d'activation dans les paramètres du plugin (lettres et chiffres seulement).
	*/
	private function loadTags(): void {
		$tag_gallery = $this->params->get('tag_gallery', $this->tag_gallery);
		if (is_string($tag_gallery) && ctype_alnum($tag_gallery)) {
			$this->tag_gallery = $tag_gallery;
		}
		$tag_lightbox = $this->params->get('tag_lightbox', $this->tag_lightbox);
		if (is_string($tag_lightbox) && ctype_alnum($tag_lightbox)) {
			$this->tag_lightbox = $tag_lightbox;
		}
	}

	private function getCoreInstance(): \PerlimpinpinGalleryCore {
		/** @var \PerlimpinpinGalleryCore */
		$core = $this->core;
		return $core;
	}

	/**
	* Fired when content are to be processed by the plug-in.
	* Parses the article for occurrences of the activation tag.
	*
	* Recommended activation tag usage syntax:
	* a) POSIX fully portable file names
	*    Folder name characters are in [A-Za-z0-9._-])
	*    Regular expression: ^[/\w.-]+$
	*    Example: {gallery rows=1 cols=1}  /sigplus/birds/  {/gallery}
	* b) URL-encoded absolute URLs
	*    Regular expression: ^(?:[0-9A-Za-z!#$&\'()*+,./:;=?@\[\]_~-]|%[0-9A-Fa-f]{2})+$
	*    Example: {gallery} http://example.com/image.jpg {/gallery}
	*
	* @param string $context The context of the content passed to the plug-in.
	* @param \stdClass $article The content object or article that is being rendered by the view.
	* @param object|string $params An object containing relevant parameters.
	* @param int $limitstart An integer that determines the "page" of the content that is to be generated.
	*/
	public function onContentPrepare(ContentPrepareEvent $event): void {
		$this->loadTags();

		$context = $event->getContext();
		$article = $event->getItem();

		if (!is_object($article)) {
			return;
		}

		if (($context === 'com_content.category' || $context === 'com_content.featured') && isset($article->introtext) && is_string($article->introtext)) {  // spellchecker: disable-line
			// only introductory text is visible, do not make replacements elsewhere
			if ($this->hasNoActivationTags($article->introtext)) {  // spellchecker: disable-line
				return;  // short-circuit plugin activation, no replacements to be made in introductory text
			}
		}

		if (isset($article->text) && is_string($article->text)) {
			// full article text is visible
			if ($this->hasNoActivationTags($article->text)) {
				return;  // short-circuit plugin activation, plugin is not used anywhere
			}
			$text = $article->text;
			$this->parseContent($context, $text);
			$article->text = $text;
		}
	}

	/** True if no activation tag use occurs in the search text. */
	private function hasNoActivationTags(?string $text): bool {
		return empty($text)
			|| strpos($text, '{'.$this->tag_gallery) === false && strpos($text, '{'.$this->tag_lightbox) === false
			&& strpos($text, '['.$this->tag_gallery) === false && strpos($text, '['.$this->tag_lightbox) === false
		;
	}

	/**
	* Generates image thumbnails with alternate text, title and lightbox pop-up activation on mouse click by finding
	* and replacing activation tags in article content.
	* @param string $text Article (content item) text.
	*/
	private function parseContent(string $context, string &$text): bool {
		if (\PerlimpinpinGalleryTimer::checkTimeout()) {
			return false;  // short-circuit plugin activation, allotted execution time expired, error message already printed
		}

		// load language file for internationalized labels and error messages
		$this->getApplication()->getLanguage()->load('plg_content_perlimpinpingallery', JPATH_ADMINISTRATOR);

		if (!isset($this->core)) {
			try {
				// create configuration parameter objects
				$service_params = new \PerlimpinpinGalleryServiceParameters();
				$service_params->setParameters($this->params);
				$gallery_params = new \PerlimpinpinGalleryGalleryParameters();
				if ((int) $this->params->get('use_defaults', 1) !== 0) {  // gallery defaults may be switched off in the settings
					$gallery_params->setParameters($this->params);
				} else {
					// variables shared by all galleries of the site, written in the Variables tab (a tag still overrides them)
					$site_variables = trim(strip_tags((string) $this->params->get('site_variables', '')));
					if ($site_variables !== '') {
						$gallery_params->setString($site_variables);
					}
				}
				$configuration = new \PerlimpinpinGalleryConfigurationParameters($service_params, $gallery_params);

				if ($context === 'com_finder.indexer') {
					// produce only text when the content is being indexed
					$configuration->gallery->target_media = 'indexing';
				}

				if (PERLIMPINPINGALLERY_LOGGING || ($configuration->service->debug_server == 'verbose' && $configuration->service->debugVisible())) {
					\PerlimpinpinGalleryLogging::setService(new \PerlimpinpinGalleryHTMLLogging());
				} else {
					\PerlimpinpinGalleryLogging::setService(new \PerlimpinpinGalleryNoLogging());
				}

				$this->core = new \PerlimpinpinGalleryCore($configuration);
			} catch (\Exception $e) {
				/** @var \Joomla\CMS\Application\CMSApplication */
				$app = $this->getApplication();
				if (!isset($service_params) || $service_params->debugVisible()) {  // configuration errors are for administrators when debugging is reserved to them
					$app->enqueueMessage($e->getMessage(), 'error');
				}
			}
		}

		if (isset($this->core)) {
			if (PERLIMPINPINGALLERY_LOGGING) {
				\PerlimpinpinGalleryLogging::appendStatus(Text::_('PERLIMPINPINGALLERY_STATUS_LOGGING'));
			}

			// patterns for key/value parameter list
			$variable_pattern = '\{\$[^{}\[\]/]+\}';  // variable substitutions in the style "{$variable}"
			$param_pattern_cu = '(?:[^\{\}/]+|/(?!\})|'.$variable_pattern.')*+';  // characters other than curly braces
			$param_pattern_sq = '(?:[^\[\]/]+|/(?!\])|'.$variable_pattern.')*+';  // characters other than square brackets

			// patterns for matching activation tags
			$tag_gallery = preg_quote($this->tag_gallery, '#');
			$tag_lightbox = preg_quote($this->tag_lightbox, '#');

			// selected examples that match pattern:
			// * {gallery rows=1 cols=1 lightbox=boxplus/dark}budapest{/gallery}
			// * {gallery lightbox="boxplus/dark"} budapest {/gallery}
			// * {gallery rows=3 cols=1 preview-crop=yes rotator_delay=3000}budapest{/gallery}
			// * {gallery lightbox:navigation=bottom lightbox:controls=below}budapest{/gallery}
			// * {lightbox alt="alternate text" src="https://example.com/image.jpg"}link{/lightbox}
			// * {lightbox}<img src="https://example.com/image.jpg" />{/lightbox}
			// * {lightbox/}
			$pattern = '#(?|'.implode('|', array(  // backreference reset "?|" ensures all matched subgroups start with index 1
				// find compact {gallery/} tags and regular {gallery}...{/gallery} tags
				'\{'.$tag_gallery.'\b('.$param_pattern_cu.')(?:/\}|\}(.+?)\{/'.$tag_gallery.'\})',
				// find compact [gallery/] tags and regular [gallery]...[/gallery] tags
				'\['.$tag_gallery.'\b('.$param_pattern_sq.')(?:/\]|\](.+?)\[/'.$tag_gallery.'\])',

				// find compact {lightbox/} tags and regular {lightbox}...{/lightbox} tags wrapping HTML
				'\{'.$tag_lightbox.'\b('.$param_pattern_cu.')(?:/\}|\}(.+?)\{/'.$tag_lightbox.'\})',
				// find compact [lightbox/] tags and regular [lightbox]...[/lightbox] tags wrapping HTML
				'\['.$tag_lightbox.'\b('.$param_pattern_sq.')(?:/\]|\](.+?)\[/'.$tag_lightbox.'\])',
			)).')#msSu';

			$body = preg_replace_callback(
				$pattern,
				function (array $matches): string {
					return $this->getReplacements($matches);
				},
				$text,
				-1,  // no limit on number of replacements
				$count
			);
			if (isset($body)) {
				$text = $body;
			}

			$log = \PerlimpinpinGalleryLogging::fetch();
			if ($log) {
				$text = $log.$text;
			}

			return $count > 0;
		}
		return false;
	}

	/**
	* Replaces all occurrences of gallery and lightbox activation tags.
	* This function is to be called in a regular expression callback.
	* @param array<string> $matches The array of matches as produced by preg_replace_callback.
	* @return string
	*/
	private function getReplacements(array $matches) {
		$entire_match = $matches[0];

		if (\PerlimpinpinGalleryTimer::checkTimeout()) {
			// allotted execution time expired: a gallery is replaced by the waiting notice (the page reloads itself), the rest is short-circuited
			if (self::starts_with_tag($entire_match, $this->tag_gallery)) {
				return \PerlimpinpinGalleryWaiting::html();
			}
			switch ($this->getCoreInstance()->verbosityLevel()) {
				case 'none':
				case 'laconic':
					// hide activation tag completely
					return '';
				case 'verbose':
				default:
					// leave activation tag as it appears
					return $entire_match;
			}
		}

		$inner_text = isset($matches[2]) ? $matches[2] : null;  // text in between start and end tags (unless omitted)
		$param_text = $matches[1];

		$body = '';
		try {
			if (self::starts_with_tag($entire_match, $this->tag_gallery)) {
				// gallery activation tag matches
				$body = $this->getGalleryReplacement($inner_text, $param_text);
				if ($this->getCoreInstance()->diagnosticVisible()) {  // blue banner: information without gravity, administrators only
					$body = '<div class="alert alert-info">'.Text::sprintf('PERLIMPINPINGALLERY_DIAG_INFO', htmlspecialchars(trim((string) $inner_text), ENT_QUOTES, 'UTF-8')).'</div>'.$body;
				}
			} elseif (self::starts_with_tag($entire_match, $this->tag_lightbox)) {
				// lightbox activation tag matches
				if (isset($inner_text)) {
					$body = $this->getLightboxReplacement($matches);
				} else {
					$body = $this->getSelectorReplacement($matches);
				}
			}
		} catch (\Exception $e) {
			// catch all exceptions as we are inside a replace callback
			if ($e instanceof \PerlimpinpinGalleryTimeoutException) {  // not an error: the images are being created, the page reloads itself until they are ready
				return \PerlimpinpinGalleryWaiting::html();
			}
			$app = $this->getApplication();
			if ($this->getCoreInstance()->diagnosticVisible()) {
				// yellow banner: a problem to fix, with its cause, administrators only (the tag is left as written)
				return '<div class="alert alert-warning">'.Text::sprintf('PERLIMPINPINGALLERY_DIAG_ERROR', htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')).'</div>'.$entire_match;
			}
			switch ($this->getCoreInstance()->verbosityLevel()) {
				case 'none':
					// display no message, hide activation tag completely
					$body = '';
					break;
				case 'laconic':
					if ($e instanceof \PerlimpinpinGalleryTimeoutException) {  // display a timeout message
						$message = Text::_('PERLIMPINPINGALLERY_EXCEPTION_MESSAGE_TIMEOUT');
					} else {  // display a very general, uninformative message
						$message = Text::_('PERLIMPINPINGALLERY_EXCEPTION_MESSAGE');
					}

					// hide activation tag completely
					$body = '';

					// show error message
					$app->enqueueMessage($message, 'error');
					break;
				case 'verbose':
				default:
					// display a specific, informative message
					$message = $e->getMessage();

					// leave activation tag as it appears
					$body = $entire_match;

					// show error message
					$app->enqueueMessage($message, 'error');
					break;
			}
		}
		return $body;
	}

	/**
	* Replaces a gallery activation tag. With `folders=1`, shows one preview per subfolder of the folder named in the tag,
	* each opening a gallery of its own subfolder; otherwise (or when there are no subfolders) shows a regular gallery.
	* @param ?string $source_text A string that identifies the image source.
	* @param string $param_text A string that stores parameter key/value pairs.
	* @return string HTML code for the gallery activation tag.
	*/
	private function getGalleryReplacement(?string $source_text, string $param_text) {
		$core = $this->getCoreInstance();

		// read the settings of the tag that decide how to show the gallery
		$clean_param_text = self::strip_html($param_text);
		$core->setParameterString($clean_param_text);
		$params = $core->getParameters();
		$folders = $params->folders && !isset($params->trigger_text) && !$params->source;
		$show_label = $params->folders_label;
		$show_count = $params->folders_count;
		$alignment = (string) $params->alignment;
		$core->resetParameters();

		if (!$folders || !isset($source_text)) {
			return $this->getGalleryReplacementSingle($source_text, $param_text);
		}
		$source = trim(html_entity_decode($source_text, ENT_QUOTES, 'utf-8'));
		if ($source === '' || is_url_http($source) || is_absolute_path($source) || strpbrk($source, '*?') !== false) {
			return $this->getGalleryReplacementSingle($source_text, $param_text);
		}
		$source = trim($source, '/\\');

		$names = $core->getSubfolders($source);
		if ($show_count) {
			$this->loadLanguage();  // "1 photo", "12 photos"
			$core->setParameterString($clean_param_text);  // depth of the gallery, for the count
		}
		$items = array();
		foreach ($names as $name) {
			// the name of the subfolder is the title of the thumbnail
			$title = preg_replace('/[\"\'<>{}\[\]\\\\]/u', '', str_replace('_', ' ', $name));
			$title = trim((string) preg_replace('/\s+/u', ' ', (string) $title));
			$show_caption = $show_label;
			if ($show_count) {
				$number = $core->countFolderImages($source.'/'.$name);
				$counter = sprintf(Text::_($number === 1 ? 'PERLIMPINPINGALLERY_FOLDERS_COUNT_ONE' : 'PERLIMPINPINGALLERY_FOLDERS_COUNT_MANY'), $number);
				$title = $show_label && $title !== '' ? $title.' · '.$counter : $counter;
				$show_caption = true;  // the count is shown even when the name is not
			}
			$extra = ' maxcount=1 folders=0 alignment=left-clear';
			if ($show_caption && $title !== '') {
				$extra .= ' caption_visibility=always caption_position=below caption_title="'.$title.'"';
			} else {
				$extra .= ' caption_visibility=none';
			}
			try {
				$html = $this->getGalleryReplacementSingle($source.'/'.$name, $clean_param_text.$extra);
			} catch (\PerlimpinpinGalleryTimeoutException $e) {
				throw $e;
			} catch (\Exception $e) {
				continue;  // skip a subfolder that cannot be shown
			}
			$items[] = '<div class="sigplus-folder">'.$html.'</div>';
		}
		if ($show_count) {
			$core->resetParameters();
		}
		if (empty($items)) {  // no subfolder to show: regular gallery of the folder
			return $this->getGalleryReplacementSingle($source_text, $param_text);
		}

		if (strpos($alignment, 'left') === 0) {
			$text_align = 'left';
		} elseif (strpos($alignment, 'right') === 0) {
			$text_align = 'right';
		} else {
			$text_align = 'center';
		}
		return '<div class="sigplus-folders" style="text-align:'.$text_align.'">'.implode('', $items).'</div>';
	}

	/**
	* Replaces a single occurrence of a gallery activation tag.
	* @param ?string $source_text A string that identifies the image source.
	* @param string $param_text A string that stores parameter key/value pairs.
	* @return string HTML code for the gallery activation tag.
	*/
	private function getGalleryReplacementSingle(?string $source_text, string $param_text) {
		$core = $this->getCoreInstance();

		// the activation code {gallery key=value}my-folder{/gallery} translates into a source and a parameter string
		$param_text = self::strip_html($param_text);
		$core->setParameterString($param_text);

		// update parameters if a module is specified that acts as a base for gallery parameters
		// pushes a new set of parameters on the parameter stack
		$inherits = $this->setInheritedParameters($param_text);

		// get special-purpose parameter "source"
		$params = $core->getParameters();

		// restricted gallery: visitors who do not have the required access level see nothing in place of the gallery
		if ($params->access !== null) {
			$visitor = $this->getApplication()->getIdentity() ?? new \Joomla\CMS\User\User();
			if (!in_array($params->access, $visitor->getAuthorisedViewLevels())) {
				$message = $params->access_message;
				$core->resetParameters();
				if ($inherits) {  // pops the extra set of parameters from the parameter stack
					$core->resetParameters();
				}
				return $message !== null ? '<p class="sigplus-access-message">'.htmlspecialchars($message, ENT_QUOTES, 'UTF-8').'</p>' : '';
			}
		}

		// set image source
		$source = null;
		if (isset($source_text)) {
			$source = trim(html_entity_decode($source_text, ENT_QUOTES, 'utf-8'));
		}
		if ($params->source) {
			$source = $params->source;
		}
		if (is_url_http($source)) {
			/** @var string */
			$http_source = $source;  // type narrowing hint for type checkers
			$source = safe_url_encode($http_source);
		} elseif (!empty($source)) {
			$source = trim($source, '/\\');  // allow users to add leading and trailing (back)slashes but ignore them
		}

		// gallery protected by a password: until the visitor has entered it, a form takes the place of the gallery (and of image and ZIP downloads)
		if ($params->password !== '') {
			$password = $params->password;
			$params->password = '';  // never goes any further (diagnostic output, scripts)
			$this->password_anchor = '';
			$form = $this->getPasswordGate($password, $params->password_hint, (string) $source);
			if ($form !== null) {
				$core->resetParameters();
				if ($inherits) {  // pops the extra set of parameters from the parameter stack
					$core->resetParameters();
				}
				return $form;
			}
		}

		try {
			if (empty($source)) {
				throw new \PerlimpinpinGalleryImageSourceException('');
			}

			if (is_absolute_path($source)) {  // do not permit an absolute path enclosed in activation tags
				throw new \PerlimpinpinGalleryImageSourceException($source);
			}

			// download image
			try {
				if ($core->downloadImage($source)) {  // an image has been requested for download
					$this->getApplication()->close();  // do not produce a page
				}
				if ($core->downloadZip($source)) {  // the ZIP archive of the gallery has been requested for download
					$this->getApplication()->close();  // do not produce a page
				}
			} catch (\PerlimpinpinGalleryImageDownloadAccessException | \PerlimpinpinGalleryZipDownloadException $e) {  // signal download errors but do not stop page processing
				$app = $this->getApplication();
				$app->enqueueMessage($e->getMessage(), 'error');
			}

			// generate image gallery
			$id = null;
			$body = $core->getGalleryHTML($source, $id);
			if ($this->password_anchor !== '') {  // the page comes back here after the password has been entered
				$body = '<span id="'.$this->password_anchor.'" style="scroll-margin-top:6em"></span>'.$body;
				$this->password_anchor = '';
			}
			$core->addStyles($id);
			$core->addScripts($id);

			$core->resetParameters();
			if ($inherits) {  // pops the extra set of parameters from the parameter stack
				$core->resetParameters();
			}

			return $body;
		} catch (\Exception $e) {
			$core->resetParameters();
			if ($inherits) {  // pops the extra set of parameters from the parameter stack
				$core->resetParameters();
			}

			throw $e;
		}
	}

	/** Identifier of the anchor placed before an unlocked gallery, or an empty string. */
	private $password_anchor = '';

	/**
	* Password gate of a gallery.
	* Returns `null` when the visitor has already entered the password (in this session), otherwise the HTML of the password form.
	* A correct password is remembered in the session and the page is reloaded (so that a refresh does not send the form again).
	* After five wrong passwords in five minutes, the form is closed for the rest of that time. The page is never cached while it holds such a gallery.
	*/
	private function getPasswordGate(string $password, ?string $hint, string $source): ?string {
		$this->loadLanguage();  // the texts of the form (loaded once)
		$app = $this->getApplication();

		// neither the page cache nor a server cache may keep a page that depends on the visitor
		if (method_exists($app, 'allowCache')) {
			$app->allowCache(false);
		}
		if (method_exists($app, 'setHeader')) {
			$app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
			$app->setHeader('X-LiteSpeed-Cache-Control', 'no-cache', true);
		}

		$session = $app->getSession();
		$key = substr(hash('sha256', $password."\0".$source), 0, 16);
		$unlocked = $session->get('sigplus.unlocked', array());
		if (!is_array($unlocked)) {
			$unlocked = array();
		}
		$anchor = 'sigplus-gate-'.$key;  // the page stays at the gallery after a wrong password and after the right one
		if (isset($unlocked[$key])) {
			$this->password_anchor = $anchor;
			return null;
		}

		$input = $app->getInput();
		$message = '';
		$tries = $session->get('sigplus.pwtries', array());
		if (!is_array($tries)) {
			$tries = array();
		}
		$now = time();
		$state = isset($tries[$key]) && is_array($tries[$key]) ? $tries[$key] : array(0, $now);
		if ($now - (int) $state[1] > 300) {
			$state = array(0, $now);  // new window of five minutes
		}
		$locked = (int) $state[0] >= 5;

		if ($input->getMethod() === 'POST' && $input->post->getString('sigplus_pw_key', '') === $key) {
			if ($locked) {
				$message = Text::_('PERLIMPINPINGALLERY_PASSWORD_LOCKED');
			} elseif (!Session::checkToken('post')) {
				$message = Text::_('PERLIMPINPINGALLERY_PASSWORD_EXPIRED');
			} else {
				$given = trim((string) $input->post->getRaw('sigplus_pw'));
				if (hash_equals(hash('sha256', $password), hash('sha256', $given))) {
					$unlocked[$key] = $now;
					$session->set('sigplus.unlocked', $unlocked);
					unset($tries[$key]);
					$session->set('sigplus.pwtries', $tries);
					$app->redirect(Uri::getInstance()->toString().'#'.$anchor, 303);  // ends the request
					return null;
				}
				$state = array((int) $state[0] + 1, (int) $state[1]);
				$tries[$key] = $state;
				$session->set('sigplus.pwtries', $tries);
				$locked = (int) $state[0] >= 5;
				$message = $locked ? Text::_('PERLIMPINPINGALLERY_PASSWORD_LOCKED') : Text::_('PERLIMPINPINGALLERY_PASSWORD_WRONG');
			}
		}

		$e = static function (string $text): string {
			return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
		};
		$field = 'sigplus-pw-'.$key;
		$html = '<form method="post" id="'.$anchor.'" action="#'.$anchor.'" class="sigplus-password" style="scroll-margin-top:6em;"max-width:26em;margin:1em 0;padding:1em;border:1px solid #bbb;border-radius:6px">';
		$html .= '<p style="margin-top:0"><strong>'.$e(Text::_('PERLIMPINPINGALLERY_PASSWORD_PROMPT')).'</strong></p>';
		if ($hint !== null) {
			$html .= '<p class="sigplus-password-hint">'.$e(sprintf(Text::_('PERLIMPINPINGALLERY_PASSWORD_HINT_LINE'), $hint)).'</p>';
		}
		if ($message !== '') {
			$html .= '<p class="sigplus-password-message" role="alert" style="color:#b00020">'.$e($message).'</p>';
		}
		if (!$locked) {
			$html .= '<p><label for="'.$field.'">'.$e(Text::_('PERLIMPINPINGALLERY_PASSWORD_LABEL')).'</label><br>'
				.'<input type="password" id="'.$field.'" name="sigplus_pw" autocomplete="off" required style="max-width:100%"></p>'
				.'<input type="hidden" name="sigplus_pw_key" value="'.$key.'">'
				.'<input type="hidden" name="'.$e(Session::getFormToken()).'" value="1">'
				.'<p style="margin-bottom:0"><button type="submit" class="btn btn-primary">'.$e(Text::_('PERLIMPINPINGALLERY_PASSWORD_SUBMIT')).'</button></p>';
		}
		$html .= '</form>';
		return $html;
	}

	/**
	* Replaces a single occurrence of a lightbox activation tag.
	* This function is to be called in a regular expression callback.
	* @param array<string> $match The array of matches as produced by preg_replace_callback.
	*/
	private function getLightboxReplacement(array $match): string {
		$core = $this->getCoreInstance();

		// extract parameter string
		$params = \PerlimpinpinGalleryConfigurationBase::string_to_array(self::strip_html($match[1]));
		$content = $match[2];

		if ($params === false) {
			return $content;
		}

		// extract or create identifier
		if (!isset($params['id'])) {
			$params['id'] = $core->getUniqueGalleryId();
		}

		if (!isset($params['href']) && !isset($params['link'])) {
			return $content;  // do not change text for unsupported combination of parameters
		}

		$core->setParameterArray($params);

		// build anchor components
		if (isset($params['link'])) {  // create link to gallery on the same page
			$core->addLightboxLinkScript($params['id'], $params['link']);
			unset($params['link']);
			$params['href'] = 'javascript:void(0);';  // artificial link target
		} elseif (isset($params['href'])) {  // create link to (external) image
			if (!is_url_http($params['href'])) {  // make relative URLs absolute
				$params['href'] = Uri::base(false).$params['href'];
			}
			$params['href'] = safe_url_encode($params['href']);

			// add lightbox scripts to page header
			$selector = '#'.$params['id'];  // build selector from the identifier of the anchor that links to a resource
			$core->addLightboxScripts($selector);
		}

		$core->resetParameters();

		// generate anchor HTML
		$attributes = array();
		foreach (array('id','href','rel','class','style','title') as $attr) {
			if (isset($params[$attr])) {
				$attributes[] = $attr.'="'.htmlspecialchars($params[$attr]).'"';
			}
		}
		foreach ($params as $attr => $value) {
			if (strpos($attr , 'data-') === 0) {  // an HTML data-* attribute
				$attributes[] = $attr.'="'.htmlspecialchars($value).'"';
			}
		}
		$anchor = '<a '.implode(' ', $attributes).'>'.$content.'</a>';
		return $anchor;
	}

	/**
	* Replaces a single occurrence of a compact lightbox activation tag.
	* This function is to be called in a regular expression callback.
	* @param array<string> $match The array of matches as produced by preg_replace_callback.
	*/
	private function getSelectorReplacement(array $match): string {
		$core = $this->getCoreInstance();

		$replacement = $match[0];  // no replacements

		// extract parameter string
		$params = \PerlimpinpinGalleryConfigurationBase::string_to_array(self::strip_html($match[1]));

		// apply lightbox to all items that satisfy the CSS selector
		if ($params !== false && isset($params['selector'])) {
			// add lightbox scripts to page header
			$core->setParameterArray($params);
			try {
				$core->addLightboxScripts($params['selector']);
				$core->resetParameters();
			} catch (\Exception $e) {
				$core->resetParameters();
				throw $e;
			}
			$replacement = '';
		}

		return $replacement;
	}

	/**
	* Sets plug-in parameters inherited from a module.
	*
	* Parameters of a module may in this way act as a template for plug-in parameters. Plug-in parameters override
	* the parameter values inherited from the base module.
	*/
	private function setInheritedParameters(string $params): bool {
		$core = $this->getCoreInstance();

		// get current parameters
		$cur_params = $core->getParameters();

		if (!isset($cur_params->base_module)) {
			return false;
		}

		// import parameters from module
		$module = ModuleHelper::getModule('mod_perlimpinpingallery', $cur_params->base_module);
		if (!is_object($module) || !isset($module->params) || !is_string($module->params)) {
			return false;
		}

		// pop parameters recently pushed to parameter stack
		$core->resetParameters();

		// process parameters from module that acts as base source for parameters
		$base_params = json_decode($module->params);
		if (!$base_params instanceof \stdClass) {
			return false;
		}
		unset($base_params->source);  // ignore parameter "source" not meaningful in this context

		// push base parameters to parameter stack
		$core->setParameterObject($base_params);

		// (re-)push activation code parameters to parameter stack
		$core->setParameterString($params);
		$cur_params = $core->getParameters();

		return true;
	}

	private static function strip_html(string $html): string {
		$text = html_entity_decode($html, ENT_QUOTES, 'utf-8');  // translate HTML entities to regular characters
		$text = str_replace("\u{00A0}", ' ', $text);  // translate non-breaking space to regular space
		$text = strip_tags($text);  // remove HTML tags
		return $text;
	}

	/** True if the text starts with the given activation tag such as "{tag" or "[tag". */
	private static function starts_with_tag(string $text, string $tag): bool {
		return preg_match('#^[\{\[]'.preg_quote($tag, '#').'\b#msSu', $text) != 0;
	}

	/**
	* Called by com_ajax (index.php?option=com_ajax&plugin=perlimpinpingallery&group=content&format=json) from the administrator:
	* downloads Fancybox 3 into media/perlimpinpingallery-fancybox3. Restricted to super administrators and protected by the form token.
	*/
	public function onAjaxPerlimpinpingallery(AjaxEvent $event): void {
		$this->loadLanguage();
		$app = Factory::getApplication();
		$user = $app->getIdentity();

		if (!$app->isClient('administrator') || $user === null || !$user->authorise('core.admin')) {
			$event->addResult(['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_FANCYBOX3_ERR_RIGHTS')]);
			return;
		}
		if (!Session::checkToken('post')) {
			$event->addResult(['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_FANCYBOX3_ERR_TOKEN')]);
			return;
		}

		if ($app->getInput()->post->getString('action', '') === 'report') {
			// any stray output (PHP notices) would break the JSON answer: it is discarded
			ob_start();
			try {
				$report = $this->imageReport($app->getInput()->post);
			} catch (\Throwable $e) {
				$report = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER').' ('.$e->getMessage().')'];
			}
			ob_end_clean();
			$event->addResult($report);
			return;
		}

		require_once dirname(__DIR__, 2).'/core/fancybox.php';
		$result = \PerlimpinpinGalleryFancyboxInstaller::install();
		$key = ['ok' => 'PERLIMPINPINGALLERY_FANCYBOX3_OK', 'download' => 'PERLIMPINPINGALLERY_FANCYBOX3_ERR_DOWNLOAD', 'invalid' => 'PERLIMPINPINGALLERY_FANCYBOX3_ERR_INVALID', 'write' => 'PERLIMPINPINGALLERY_FANCYBOX3_ERR_WRITE'][$result['code']] ?? 'PERLIMPINPINGALLERY_FANCYBOX3_ERR_DOWNLOAD';
		$event->addResult(['ok' => $result['ok'], 'message' => Text::_($key)]);
	}

	/**
	* Read-only report of problematic images below the images base folder (see core/imagereport.php).
	* @return array<string,mixed>
	*/
	private function imageReport($post): array {
		require_once dirname(__DIR__, 2).'/core/imagereport.php';
		return \PerlimpinpinGalleryImageReport::request($this->params, $post);
	}

	/**
	* Après l'enregistrement du plugin : reconstruit la base de données si la configuration l'exige.
	*/
	public function onExtensionAfterSave(AfterSaveEvent $event): void {
		$table = $event->getItem();

		if (!is_object($table) ||
			!isset($table->type) || $table->type !== 'plugin' ||
			!isset($table->folder) || $table->folder !== 'content' ||
			!isset($table->element) || $table->element !== 'perlimpinpingallery')
		{  // function invoked in the context of an unrelated extension
			return;
		}

		// previous extension configuration that is being overwritten
		$old_params = new \PerlimpinpinGalleryServiceParameters();
		$old_params->setParameters($this->params);
		$old_settings = $this->params->get('settings');
		if (is_string($old_settings) && $old_settings !== '') {
			$old_params->setString($old_settings);
		}

		// new extension configuration that has been persisted
		$new_params = new \PerlimpinpinGalleryServiceParameters();
		if (isset($table->params) && is_string($table->params)) {
			$params = json_decode($table->params, true);
			if (!empty($params) && is_array($params)) {
				/** @var array<string,mixed> $params */
				$new_params->setArray($params);
				$settings = $params['settings'] ?? null;
				if (is_string($settings) && $settings !== '') {
					$new_params->setString($settings);
				}
			}
		}

		// check if database tables have to be re-populated
		$clean_database =
			// instructed to clean database on every save when plugin configuration changes
			$new_params->clean_database ||
			// there has been a change in image metadata extraction strategy, which requires an image re-scan
			$old_params->metadata_filter != $new_params->metadata_filter ||
			// there has been a change in where generated images are saved, which requires a directory re-scan
			$old_params->cache_image != $new_params->cache_image;

		if ($clean_database) {
			require_once dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'core'.DIRECTORY_SEPARATOR.'setup.php';
			\PerlimpinpinGalleryDatabaseSetup::update();
			\PerlimpinpinGalleryDatabaseSetup::populate();
		}
	}
}

