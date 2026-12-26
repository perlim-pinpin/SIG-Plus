/**@license
* @file
* @brief     sigplus client-side image protection
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

/*
* Blocks the context menu (right click, long press), drag-and-drop and text selection on the images of
* protected galleries, both in the page and in the pop-up window (lightbox) opened from them, so that
* the visitor cannot easily copy the address of an image or save it. Determined users can still find
* images in the page source or the browser cache: no script can prevent that.
*/
'use strict';

(function () {
	/** URLs of protected images and previews. @type {!Object<string,boolean>} */
	const urls = {};
	/** Protected gallery elements. @type {!Array<!Element>} */
	const galleries = [];
	/** Containers of pop-up windows of the supported lightbox engines. */
	const popups = [
		'.boxplusx-dialog', '.boxplusx-container',
		'.fancybox-container', '.fancybox__container', '.fancybox-wrap', '.fancybox-overlay',
		'#lbOverlay', '#lbCenter', '#lbBottomContainer',
		'.hoverplus-viewer', '.hoverplus-dialog',
		'.showplus', '.slideplus',
		'.modal.show', '.modal.in'
	].join(',');
	let listening = false;

	function addUrl(url) {
		if (url) {
			try {
				urls[new URL(url, document.baseURI).href] = true;
			} catch (e) {
				urls[url] = true;
			}
		}
	}

	function backgroundUrl(elem) {
		const bg = window.getComputedStyle(elem).backgroundImage;
		const m = bg && /url\(["']?(.*?)["']?\)/.exec(bg);
		return m ? m[1] : null;
	}

	function isKnownUrl(url) {
		if (!url) {
			return false;
		}
		try {
			url = new URL(url, document.baseURI).href;
		} catch (e) {
			// keep as is
		}
		return !!urls[url];
	}

	/**
	* Whether an event target belongs to a protected gallery or to a pop-up window showing a protected image.
	* @param {EventTarget} target
	*/
	function isProtected(target) {
		if (!(target instanceof Element)) {
			return false;
		}
		for (const gallery of galleries) {
			if (gallery.contains(target)) {
				return true;
			}
		}
		const popup = target.closest(popups);
		if (popup) {
			// protect the pop-up window only if it shows an image of a protected gallery
			for (const img of popup.querySelectorAll('img')) {
				if (isKnownUrl(img.currentSrc) || isKnownUrl(img.src)) {
					return true;
				}
			}
			for (const elem of [popup, ...popup.querySelectorAll('*')]) {
				if (isKnownUrl(backgroundUrl(elem))) {
					return true;
				}
			}
		}
		// an image element anywhere else that shows a protected image
		let elem = /** @type {Element} */ (target);
		while (elem) {
			if (elem instanceof HTMLImageElement && (isKnownUrl(elem.currentSrc) || isKnownUrl(elem.src))) {
				return true;
			}
			if (elem instanceof HTMLAnchorElement && isKnownUrl(elem.href)) {
				return true;
			}
			elem = elem.parentElement;
		}
		return false;
	}

	function block(event) {
		if (isProtected(event.target)) {
			event.preventDefault();
			event.stopPropagation();
			return false;
		}
	}

	function listen() {
		if (listening) {
			return;
		}
		listening = true;
		document.addEventListener('contextmenu', block, true);  // right click and long press
		document.addEventListener('dragstart', block, true);  // dragging the image to the desktop or the address bar
		document.addEventListener('selectstart', block, true);  // selecting the image to copy it
		document.addEventListener('copy', block, true);
		// iOS Safari shows its image menu on long press without a contextmenu event: disable the callout
		document.addEventListener('touchstart', function (event) {
			if (isProtected(event.target) && event.target instanceof HTMLElement) {
				event.target.style.webkitTouchCallout = 'none';
				event.target.style.webkitUserSelect = 'none';
			}
		}, {capture: true, passive: true});
	}

	/**
	* Protects the images of a gallery.
	* @param {string} id The HTML identifier of the gallery.
	*/
	function __sigplusProtect(id) {
		const gallery = document.getElementById(id);
		if (!gallery) {
			return;
		}
		gallery.classList.add('sigplus-protected');
		galleries.push(gallery);

		for (const anchor of gallery.querySelectorAll('a[href]')) {
			addUrl(anchor.getAttribute('href'));
			addUrl(anchor.getAttribute('data-src'));
			addUrl(anchor.getAttribute('data-image-download-url'));
		}
		for (const img of gallery.querySelectorAll('img')) {
			addUrl(img.getAttribute('src'));
			addUrl(img.getAttribute('data-src'));
			img.setAttribute('draggable', 'false');
		}
		for (const source of gallery.querySelectorAll('source[srcset], img[srcset]')) {
			for (const part of source.getAttribute('srcset').split(',')) {
				addUrl(part.trim().split(/\s+/)[0]);
			}
		}
		listen();
	}

	window['__sigplusProtect'] = __sigplusProtect;
})();
