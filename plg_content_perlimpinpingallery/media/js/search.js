/**@license
* @file
* @brief     sigplus Image Gallery Plus index image population for search results script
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
**/

/*{"compilation_level":"ADVANCED_OPTIMIZATIONS"}*/
'use strict';

function __sigplusSearch(url, preview_url, width, height, title, summary) {
	// Internet Explorer supports Element.msMatchesSelector() but not Element.matches()
	let matches = Element.prototype.matches || Element.prototype.msMatchesSelector;

	/**
	* Finds an ancestor element (or returns self) that matches a CSS selector.
	* @param {Element} elem The element whose ancestor element to seek.
	* @param {string} selector A CSS selector to match against.
	* @return {Element} The element found or null.
	*/
	function closest(elem, selector) {
		let ancestor = null;
		while (elem) {
			if (matches.call(elem, selector)) {
				ancestor = elem;
				break;
			}
			elem = elem.parentElement;
		}
		return ancestor;
	}

	/**
	* Finds a next sibling element that matches a CSS selector.
	* @param {Element} elem The element whose sibling element to seek.
	* @param {string} selector A CSS selector to match against.
	* @return {Element} The element found or null.
	*/
	function following(elem, selector) {
		let follower = null;
		if (elem) {
			elem = elem.nextElementSibling;
			while (elem) {
				if (matches.call(elem, selector)) {
					follower = elem;
					break;
				}
				elem = elem.nextElementSibling;
			}
		}
		return follower;
	}

	/**
	* Redirects an Event from one element to another.
	* Since an Event cannot be reused once it is thrown, it needs to be recreated before being dispatched.
	* @param {string} eventType The type of the event to be redirected, e.g. 'click'.
	* @param {!Element} fromElement The source element.
	* @param {!Element} toElement The target element.
	*/
	function redirectEvent(eventType, fromElement, toElement) {
		fromElement.addEventListener(eventType, function (event) {
			toElement.dispatchEvent(new event.constructor(event.type, event));
			event.preventDefault();
			event.stopPropagation();
		});
	}

	let result_link = document.querySelector('.result-title a[href="' + url + '"]');
	if (result_link) {
		if (title) {
			result_link.dataset['title'] = title;
		}
		if (summary) {
			result_link.dataset['summary'] = summary;
		}

		let result_text = following(closest(result_link, '.result-title'), '.result-text');
		if (result_text) {
			result_text.classList.add('sigplus-search-result');
			let image = /** @type {!HTMLImageElement} */ (document.createElement('img'));
			image.classList.add('sigplus-search-preview');
			image.src = preview_url;
			image.width = width;
			image.height = height;
			redirectEvent('click', image, result_link);
			result_text.insertBefore(image, result_text.firstChild);
		}
	}
}
window['__sigplusSearch'] = __sigplusSearch;
