/**@license
* @file
* @brief     sigplus "show more" button and endless scrolling for long galleries
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

/*
* A gallery with maxcount and load_more shows its first maxcount previews. The other previews are already in the page,
* hidden, and already known to the pop-up window (which browses all the photos): this script only moves them, by batches,
* into the visible list when the visitor clicks the button or, with load_more=scroll, reaches the end of the gallery.
* No photo file is modified; the hidden previews are not downloaded before they are shown (loading="lazy").
*/
'use strict';

/**
* @param {string} id An HTML identifier of the gallery.
* @param {{mode: string, count: number, label: string}} options
*/
function __sigplusLoadMore(id, options) {
	const gallery = document.getElementById(id);
	if (!gallery || !options) {
		return;
	}

	/** Photos waiting to be shown, in order, each with the heading template that goes before it (gallery split by date), if any. */
	const waiting = [];
	let heading = null;
	[].forEach.call(gallery.children, function (child) {
		if (child.tagName === 'TEMPLATE' && child.classList.contains('sigplus-group-template')) {
			heading = child;
		} else if (child.tagName === 'A' && child.classList.contains('sigplus-image')) {
			waiting.push({ anchor: child, heading: heading });
			heading = null;
		}
	});
	if (waiting.length === 0) {
		return;
	}

	const step = Math.max(1, parseInt(options.count, 10) || 1);
	const box = document.createElement('div');
	box.className = 'sigplus-loadmore';
	const button = document.createElement('button');
	button.type = 'button';
	button.className = 'sigplus-loadmore-button';
	box.appendChild(button);
	box.setAttribute('aria-live', 'polite');
	gallery.parentNode.insertBefore(box, gallery.nextSibling);

	/** @type {?IntersectionObserver} */
	let observer = null;

	function updateLabel() {
		button.textContent = String(options.label || '%d').replace('%d', String(waiting.length));
	}

	/** Moves the next batch of previews into the visible list of the gallery; false if the list is not ready yet. */
	function reveal() {
		const list = gallery.querySelector(':scope > ul') || gallery.querySelector('ul');
		if (!list) {
			return false;  // the gallery has not been unwrapped from its <noscript> container yet
		}
		for (let n = 0; n < step && waiting.length > 0; n++) {
			const item = waiting.shift();
			if (item.heading && item.heading.content && item.heading.content.firstElementChild) {
				list.appendChild(item.heading.content.firstElementChild.cloneNode(true));
				if (item.heading.parentNode) {
					item.heading.parentNode.removeChild(item.heading);
				}
			}
			item.anchor.style.removeProperty('display');
			if (!item.anchor.getAttribute('style')) {
				item.anchor.removeAttribute('style');
			}
			const li = document.createElement('li');
			li.appendChild(item.anchor);  // the same element: the pop-up window keeps its click handler and its place in the sequence
			list.appendChild(li);
			if (window['CaptionPlus'] && list['sigplusCaptionOptions']) {  // overlay captions are attached to each list item by the caption engine
				try {
					new window['CaptionPlus'](li, list['sigplusCaptionOptions']);
				} catch (e) {
					// the preview is shown without its overlay caption
				}
			}
		}
		if (waiting.length === 0) {
			if (observer) {
				observer.disconnect();
			}
			box.parentNode.removeChild(box);
			gallery.setAttribute('data-sigplus-loadmore-done', '1');
		} else {
			updateLabel();
		}
		let event;
		try {
			event = new CustomEvent('sigplus:loadmore', { bubbles: true, detail: { remaining: waiting.length } });
		} catch (e) {
			event = null;
		}
		if (event) {
			gallery.dispatchEvent(event);
		}
		return true;
	}

	updateLabel();
	button.addEventListener('click', function () {
		reveal();
	});

	if (options.mode === 'scroll' && window.IntersectionObserver) {
		let busy = false;
		observer = new IntersectionObserver(function (records) {
			if (busy || !records.some(function (r) { return r.isIntersecting; })) {
				return;
			}
			busy = true;
			if (reveal() && waiting.length > 0) {
				// the end of the gallery moved down: look again, the next batch may be needed at once
				observer.unobserve(box);
				window.requestAnimationFrame(function () {
					busy = false;
					observer.observe(box);
				});
			} else {
				busy = false;
			}
		}, { rootMargin: '0px 0px 400px 0px' });
		observer.observe(box);
	}
}
window['__sigplusLoadMore'] = __sigplusLoadMore;
