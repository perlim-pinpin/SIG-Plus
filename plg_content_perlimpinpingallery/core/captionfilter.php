<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla: safety pass on HTML captions
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
*/

/*
* Perlimpinpin Gallery (derived from sigplus Image Gallery Plus by Levente Hunyadi) for Joomla 5/6
* Copyright (C) 2026 perlimpinpin.fr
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

/**
* Second line of defence for captions that contain HTML (titles and summaries from "labels.txt", IPTC data, etc.).
*
* The caption text first goes through the whitelist filter of Joomla (allowed tags and attributes). This pass then
* looks at what the whitelist cannot judge: where a link leads, and how a link opened in a new window behaves.
* - A link address must be a web address (http, https), an e-mail or phone link (mailto, tel), a page address
*   without scheme (/page, page.html, ?a=1, #part) or a Joomla article reference; anything else (javascript:,
*   data:, vbscript:, file:, ...) loses its address, whatever the case or the characters hidden in the scheme.
* - A link that opens in a new window (target="_blank") gets rel="noopener noreferrer", so that the opened page
*   cannot act on the gallery page; other values of target are removed, except _self.
* - The id attribute is removed: an identifier chosen in a caption could take the place of an element of the page.
*/
class PerlimpinpinGalleryCaptionSanitizer {
	/** Schemes accepted at the start of a link address. */
	private const SAFE_SCHEMES = array('http', 'https', 'mailto', 'tel');

	/**
	* Cleans the HTML of a caption.
	* @param ?string $html Caption text that already went through the whitelist filter.
	* @return string Safe caption text; text without any tag is returned as it is.
	*/
	public static function sanitize(?string $html): string {
		if ($html === null || $html === '') {
			return '';
		}
		if (strpos($html, '<') === false) {  // no tag, no link
			return $html;
		}

		$previous = libxml_use_internal_errors(true);
		try {
			$dom = new DOMDocument();
			$loaded = $dom->loadHTML(
				'<?xml encoding="UTF-8"><div id="sigplus-caption-root">'.$html.'</div>',  // spellchecker: disable-line
				LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
			);
			libxml_clear_errors();
			if (!$loaded) {
				return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			}

			$root = null;
			foreach ($dom->childNodes as $node) {
				if ($node instanceof DOMElement) {
					$root = $node;
					break;
				}
			}
			if ($root === null) {
				return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
			}

			// every element, collected first because the tree is modified while it is visited
			$elements = array();
			foreach ($root->getElementsByTagName('*') as $element) {
				$elements[] = $element;
			}
			foreach ($elements as $element) {
				self::cleanElement($element);
			}

			$result = '';
			foreach ($root->childNodes as $child) {
				$result .= $dom->saveHTML($child);
			}
			return $result;
		} finally {
			libxml_use_internal_errors($previous);
		}
	}

	private static function cleanElement(DOMElement $element): void {
		$element->removeAttribute('id');

		if (strtolower($element->tagName) !== 'a') {
			$element->removeAttribute('target');
			return;
		}

		if ($element->hasAttribute('href') && !self::isSafeAddress($element->getAttribute('href'))) {
			$element->removeAttribute('href');
		}

		if ($element->hasAttribute('target')) {
			$target = strtolower(trim($element->getAttribute('target')));
			if ($target === '_blank') {
				$element->setAttribute('target', '_blank');
				$tokens = preg_split('/\s+/', strtolower($element->getAttribute('rel')), -1, PREG_SPLIT_NO_EMPTY);
				$tokens = is_array($tokens) ? $tokens : array();
				foreach (array('noopener', 'noreferrer') as $needed) {
					if (!in_array($needed, $tokens, true)) {
						$tokens[] = $needed;
					}
				}
				$element->setAttribute('rel', implode(' ', $tokens));
			} elseif ($target === '_self') {
				$element->setAttribute('target', '_self');
			} else {
				$element->removeAttribute('target');
			}
		}
	}

	/**
	* Tells whether a link address is acceptable in a caption.
	*/
	private static function isSafeAddress(string $address): bool {
		// browsers ignore control characters and spaces inside and around the scheme ("java\tscript:")
		$clean = preg_replace('/[[:cntrl:][:space:]]+/', '', $address);
		if (!is_string($clean) || $clean === '') {
			return true;  // an empty address is harmless
		}
		$colon = strpos($clean, ':');
		$cut = strcspn($clean, '/?#');  // a colon after a slash, a question mark or a hash belongs to the path, not to a scheme
		if ($colon === false || $colon > $cut) {
			return true;  // no scheme: an address on this site or in this page
		}
		return in_array(strtolower(substr($clean, 0, $colon)), self::SAFE_SCHEMES, true);
	}
}
