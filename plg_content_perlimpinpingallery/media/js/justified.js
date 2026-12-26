/**@license
* @file
* @brief     Perlimpinpin Gallery: justified rows (every row has the same height and fills the width of the gallery)
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

'use strict';

/**
* Gives each preview a share of its row that is proportional to its proportions (width / height): with the same height for the previews of a row,
* the row then fills the gallery exactly and nothing is cropped or stretched. Previews added later ("show more") are handled too.
* @param {string} id HTML identifier of the gallery.
*/
function __sigplusJustified(id) {
	const gallery = document.getElementById(id);
	if (!gallery) {
		return;
	}

	/** Width and height of the preview of a list item, or null (group heading). */
	function getSize(item) {
		const image = item.tagName === 'LI' ? item.querySelector('img.sigplus-preview') : null;
		if (!image) {
			return null;
		}
		const width = parseInt(image.getAttribute('width'), 10);
		const height = parseInt(image.getAttribute('height'), 10);
		return width > 0 && height > 0 ? { width: width, height: height } : null;
	}

	/** The empty item that ends a row (see below). */
	function createEnd() {
		const end = document.createElement('li');
		end.className = 'sigplus-justified-end';
		end.setAttribute('aria-hidden', 'true');
		end.style.cssText = 'flex:1000000 1 0px !important;height:0 !important;min-height:0;margin:0 !important;padding:0 !important;border:0 !important;overflow:hidden;list-style:none !important;';
		return end;
	}

	function isEnd(item) {
		return item.classList.contains('sigplus-justified-end');
	}

	/**
	* Previews may have different heights (a preview is fitted in a box: a portrait photo can be taller than a landscape one).
	* The share of a row must follow the proportions (width / height), not the width: then all previews of a row get the same height.
	*/
	function update() {
		const list = gallery.querySelector(':scope > ul');
		if (!list) {
			return;
		}
		// the last row of the gallery and of every group (the next item is a group heading) must not be stretched to the width of the page:
		// an empty item that takes all the space left ends the row
		[].slice.call(list.children).forEach(function (item) {
			if (isEnd(item)) {  // a marker is useful only before a group heading or at the very end ("show more" adds items after it)
				const next = item.nextElementSibling;
				if (next && !next.classList.contains('sigplus-group')) {
					list.removeChild(item);
				}
			}
		});
		[].slice.call(list.children).forEach(function (item) {
			if (item.tagName === 'LI' && item.classList.contains('sigplus-group')) {
				const before = item.previousElementSibling;
				if (before && !isEnd(before)) {
					list.insertBefore(createEnd(), item);
				}
			}
		});
		const lastItem = list.lastElementChild;
		if (lastItem && !isEnd(lastItem) && getSize(lastItem)) {
			list.appendChild(createEnd());
		}
		// shares of the rows
		const items = [];
		let rowHeight = 0;
		[].forEach.call(list.children, function (item) {
			const size = getSize(item);
			if (size) {
				items.push({ item: item, size: size });
				rowHeight = Math.max(rowHeight, size.height);
			}
		});
		items.forEach(function (entry) {
			const basis = Math.round(entry.size.width / entry.size.height * rowHeight);
			entry.basis = basis;
			const flex = basis + ' 1 ' + basis + 'px';
			if (entry.item.style.flex !== flex) {
				entry.item.style.flex = flex;
			}
		});
		enlargeLastRows(list, items);
	}

	/**
	* The last row of the gallery and of a group is not stretched, but it would look small next to the full rows:
	* its previews are enlarged to the height of the row just above it (never more than the width of the gallery allows).
	* The rows are worked out here from the widths of the previews, in the way the browser breaks lines, not read from the page:
	* a page that is still moving (images, fonts, scroll bar) cannot give a wrong result.
	*/
	function enlargeLastRows(list, items) {
		if (typeof window.getComputedStyle !== 'function') {
			return;
		}
		const gap = parseFloat(window.getComputedStyle(list).columnGap) || 0;
		const available = list.clientWidth;
		if (!(available > 0)) {
			return;
		}
		const byItem = new Map();
		items.forEach(function (entry) { byItem.set(entry.item, entry); });

		// what the theme adds around the width of an item (margins, padding, borders): the browser counts it when it breaks lines
		let extra = 0;
		if (items.length > 0) {
			const style = window.getComputedStyle(items[0].item);
			const sum = function (names) {
				return names.reduce(function (total, name) { return total + (parseFloat(style[name]) || 0); }, 0);
			};
			extra = sum(['marginLeft', 'marginRight']);
			if (style.boxSizing !== 'border-box') {
				extra += sum(['paddingLeft', 'paddingRight', 'borderLeftWidth', 'borderRightWidth']);
			}
		}

		/** Rows of the group of previews that was just read: each row is a list of entries. */
		function enlargeGroup(group) {
			const rows = [];
			let row = [];
			let used = 0;
			group.forEach(function (entry) {
				const needed = (row.length > 0 ? gap : 0) + entry.basis + extra;
				if (row.length > 0 && used + needed > available + 0.5) {
					rows.push(row);
					row = [];
					used = 0;
				}
				used += needed;
				row.push(entry);
			});
			if (row.length > 0) {
				rows.push(row);
			}
			if (rows.length < 2) {
				return;  // a single row: nothing to compare with
			}
			function share(r) {  // by what factor the browser enlarges the previews of a full row
				let sum = 0;
				r.forEach(function (entry) { sum += entry.basis; });
				return (available - (gap + extra) * r.length + gap) / sum;
			}
			const last = rows[rows.length - 1];
			const factor = Math.min(share(rows[rows.length - 2]), share(last));
			if (factor > 1.01) {
				last.forEach(function (entry) {
					const width = Math.floor(entry.basis * factor);
					entry.item.style.flex = '0 0 ' + width + 'px';  // no growth, no shrinking
				});
			}
		}

		let group = [];
		[].forEach.call(list.children, function (item) {
			if (byItem.has(item)) {
				group.push(byItem.get(item));
			} else if (item.classList.contains('sigplus-group') || isEnd(item)) {
				if (group.length > 0) {
					enlargeGroup(group);
				}
				group = [];
			}
		});
		if (group.length > 0) {
			enlargeGroup(group);
		}
	}

	update();
	let timer = null;
	function later(delay) {
		window.clearTimeout(timer);
		timer = window.setTimeout(update, delay);
	}
	window.addEventListener('resize', function () {  // rows change with the width of the page
		later(150);
	});
	window.addEventListener('load', function () {  // the page may have moved (fonts, scroll bar, other scripts) since the first pass
		later(0);
	});
	[400, 1500].forEach(function (delay) {
		window.setTimeout(update, delay);
	});
	if (typeof ResizeObserver === 'function') {  // the width of the gallery can change without a resize of the window (menus, side columns, tabs)
		const list = gallery.querySelector(':scope > ul') || gallery;
		let width = list.clientWidth;
		new ResizeObserver(function () {
			if (list.clientWidth !== width) {
				width = list.clientWidth;
				later(50);
			}
		}).observe(list);
	}
	if (typeof MutationObserver === 'function') {
		new MutationObserver(function () { later(0); }).observe(gallery, { childList: true, subtree: true });
	}
}
