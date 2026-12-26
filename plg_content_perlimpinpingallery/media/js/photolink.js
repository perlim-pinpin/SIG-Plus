/**@license
* @file
* @brief     sigplus direct link to a photo of a gallery (BoxPlus pop-up window)
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

/*
* Opens the BoxPlus pop-up window on a given photo when the address of the page ends with #photo-N (the Nth photo of the
* first BoxPlus gallery of the page) or #photo-GALLERY-N (the Nth photo of the gallery whose identifier is GALLERY).
* Nothing is modified on the page and the address bar is left as it is; the share button of the gallery builds such addresses.
*/
'use strict';

(function () {
	/**
	* Reads an address fragment such as #photo-12 or #photo-sigplus_1001-12.
	* @return {?{gallery: ?string, index: number}} The gallery identifier (or null for the first gallery) and the 0-based index of the photo, or null if the fragment is something else.
	*/
	function parseHash(hash) {
		const m = /^#photo-(?:(.+)-)?([0-9]{1,6})$/.exec(hash || '');
		if (!m) {
			return null;
		}
		const number = parseInt(m[2], 10);
		if (!(number >= 1)) {
			return null;
		}
		let gallery = null;
		if (m[1]) {
			try {
				gallery = decodeURIComponent(m[1]);
			} catch (e) {
				gallery = m[1];
			}
		}
		return { gallery: gallery, index: number - 1 };
	}

	/** Finds a gallery shown with the BoxPlus pop-up window, by identifier or, without one, the first of the page. */
	function findGallery(id) {
		const gallery = id ? document.getElementById(id) : document.querySelector('.sigplus-gallery.sigplus-lightbox-boxplusx');
		return gallery && gallery.classList.contains('sigplus-lightbox-boxplusx') ? gallery : null;
	}

	/** Opens the pop-up window on the photo; false if the photo is not there (yet), a pop-up window is already open, or the pop-up window did not react to the click. */
	function openPhoto(target) {
		const gallery = findGallery(target.gallery);
		if (!gallery) {
			return false;
		}
		const anchor = gallery.querySelectorAll('a.sigplus-image')[target.index];
		if (!anchor) {
			return false;
		}
		if (document.querySelector('.boxplusx-container:not(.boxplusx-hidden)')) {
			return false;
		}
		try {
			gallery.scrollIntoView();
		} catch (e) {
			// the page stays where it is
		}
		// the pop-up window cancels the click; if it is not ready, cancel it here rather than leave the page for the image file
		const guard = function (event) {
			if (!event.defaultPrevented) {
				event.preventDefault();
			}
		};
		anchor.addEventListener('click', guard, false);
		anchor.click();
		anchor.removeEventListener('click', guard, false);
		// success only if the pop-up window is really open: if it was not ready to react to the click yet, the caller tries again later
		return document.querySelector('.boxplusx-container:not(.boxplusx-hidden)') !== null;
	}

	let done = false;

	/** Tries to open the photo named by the address; gives up for good when there is none or after the page has loaded. */
	function run(final) {
		if (done) {
			return;
		}
		const target = parseHash(window.location.hash);
		if (!target || openPhoto(target) || final) {
			done = true;
		}
	}

	if (document.readyState === 'complete') {
		window.setTimeout(function () { run(true); }, 0);
	} else {
		document.addEventListener('DOMContentLoaded', function () {
			window.setTimeout(function () { run(false); }, 0);  // after the scripts that unwrap the galleries and bind the pop-up window
		});
		window.addEventListener('load', function () {
			run(true);
		});
	}
	// a link to a photo of this page opened in the same tab only changes the fragment
	window.addEventListener('hashchange', function () {
		done = false;
		run(true);
	});
})();
