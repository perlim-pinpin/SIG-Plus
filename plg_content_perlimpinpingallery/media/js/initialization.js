/**@license
* @file
* @brief     sigplus client-side initialization script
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

let sigplus = window['sigplus'] || {};
window['sigplus'] = sigplus;
sigplus['lightbox'] = sigplus['lightbox'] || {};

/**
* Unwraps galleries protected by <noscript>, applies anchor and image attributes and removes helper elements.
* @param {string} id An HTML identifier.
*/
function __sigplusInitialize(id) {
	if (window.CSS && window.CSS.escape) {
		id = window.CSS.escape(id);
	}

	let gallery = document.querySelector('#' + id + '.sigplus-gallery');

	if (gallery) {
		// unwrap galleries from <noscript> elements
		[].forEach.call(gallery.querySelectorAll('noscript'), function (item) {
			let noscript = /** @type {!Element} */ (item);
			let elem = document.createElement('div');
			elem.innerHTML = /** @type {string} */ (noscript['innerText']);  // <noscript> elements are not parsed when javascript is enabled
			let replacement = elem.firstChild === elem.lastChild ? elem.firstChild : elem;  // unwrap child from parent element with single child
			noscript.parentNode.replaceChild(replacement, noscript);
		});

		// apply anchor and image attributes
		[].forEach.call(gallery.querySelectorAll('a'), function (item) {
			let anchor = /** @type {!HTMLAnchorElement} */ (item);
			let image = /** @type {HTMLImageElement} */ (anchor.querySelector('img'));
			if (image) {
				anchor.setAttribute('title', image.getAttribute('alt'));
			}

			// assign summary text (with HTML support)
			let parent = anchor.parentNode;
			if (parent) {  // skip anchors that are not sigplus gallery image anchors
				let summary = /** @type {HTMLElement} */ (parent.querySelector('.sigplus-summary'));
				if (summary) {
					anchor.setAttribute('title', summary['innerText']);
					let html = summary.innerHTML;
					if (html) {
						anchor.setAttribute('data-summary', html);
					}

					let target_anchor = /** @type {!HTMLAnchorElement} */ (summary.querySelector('a'));
					if (target_anchor) {  // summary contains an anchor, which should be set as a preferred target for the image
						anchor.setAttribute('data-href', target_anchor.href);
						anchor.setAttribute('data-target', target_anchor.target);
					}

					summary.parentNode.removeChild(summary);
				}

				// assign download URL
				let download_anchor = /** @type {HTMLAnchorElement} */ (parent.querySelector('.sigplus-download'));
				if (download_anchor) {
					anchor.setAttribute('data-download', download_anchor.href);
					download_anchor.parentNode.removeChild(download_anchor);
				}

				let title = /** @type {HTMLElement} */ (parent.querySelector('.sigplus-title'));
				if (title) {
					let html = title.innerHTML;
					if (html) {
						anchor.setAttribute('data-title', html);
					}
					title.parentNode.removeChild(title);
				}
			}
		});
	}

	// apply click prevention to galleries without lightbox
	[].forEach.call(document.querySelectorAll('#' + id + '.sigplus-lightbox-none a.sigplus-image'), function (item) {
		let anchor = /** @type {!HTMLAnchorElement} */ (item);
		let link = anchor.getAttribute('data-href');
		if (link) {  // there is a preferred target for the image
			anchor.href = link;
			anchor.target = anchor.getAttribute('data-target');
			anchor.removeAttribute('data-href');
			anchor.removeAttribute('data-target');
		} else {
			anchor.addEventListener('click', function (event) {
				event.preventDefault();
			});
		}
	});
}
window['__sigplusInitialize'] = __sigplusInitialize;

/**
* Apply caption text templates.
* @param {string} id An HTML identifier.
* @param {string} title_template A template for titles to use for making substitutions.
* @param {string} summary_template A template for summary text to use for making substitutions.
*/
function __sigplusCaption(id, title_template, summary_template) {
	if (window.CSS && window.CSS.escape) {
		id = window.CSS.escape(id);
	}

	/**
	* @param {number} bytes
	* @return {string}
	*/
	function bytesToSize(bytes) {
		if (bytes == 0) {
			return '0 B';
		} else {
			let sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
			let i = (Math.log(bytes) / Math.log(1000)) | 0;  // coerce to integer
			return (bytes / Math.pow(1000, i)).toPrecision(3) + ' ' + sizes[i];
		}
	};

	/**
	* Matches a string against a regular expression and returns the first matched group if any.
	* @param {string} str A string to be matched.
	* @param {!RegExp} regexp A regular expression to match.
	* @return {string}
	*/
	function match(str, regexp) {
		let res = regexp.exec(str);
		return res ? res[1] : '';
	}

	let anchors = document.querySelectorAll('#' + id + ' a.sigplus-image');
	title_template = title_template || '{$text}';
	summary_template = summary_template || '{$text}';
	[].forEach.call(anchors, function (item, index) {
		let anchor = /** @type {!HTMLAnchorElement} */ (item);

		/**
		* @param {string} template
		* @param {string} text
		*/
		function _subs(template, text) {
			let filename = decodeURIComponent(anchor.getAttribute('data-image-file-name') || anchor.pathname || '');
			let replacement = {  // template replacement rules
				'text': text || '',
				'name': match(filename, /([^\/]+?)(\.[^.\/]+)?$/),  // keep only file name from path (excluding extension)
				'filename': match(filename, /([^\/]+)$/),  // keep only file name component from path (including extension)
				'filesize': bytesToSize(parseInt(anchor.getAttribute('data-image-file-size'), 10)),
				'current': index + 1,  // index is zero-based but user interface needs one-based counter
				'total': anchors.length
			};

			return template.replace(/\\?\{\$([^{}]+)\}/g, function (match, name) {
				return replacement[name];
			});
		}

		/**
		* @param {!HTMLElement} elem
		* @param {string} attr
		* @param {string} template
		*/
		function _subs_attr(elem, attr, template) {
			elem.setAttribute(attr, _subs(template, elem.getAttribute(attr)));
		}

		// apply template to summary text
		_subs_attr(anchor, 'data-summary', summary_template);

		// apply template to "title" attribute of anchor element
		_subs_attr(anchor, 'title', summary_template);

		if (anchor.hasAttribute('data-title-alt')) {  // the alternative text is a description of the photo, the title is in "data-title"
			if (anchor.getAttribute('data-title')) {
				_subs_attr(anchor, 'data-title', title_template);
			}
		} else {
			// apply template to "alt" attribute of image element wrapped in anchor
			let image = /** @type {HTMLImageElement} */ (anchor.querySelector('img'));
			if (image) {
				_subs_attr(image, 'alt', title_template);
			}
		}
	});
}
window['__sigplusCaption'] = __sigplusCaption;
