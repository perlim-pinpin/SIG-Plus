/**@license
* @file
* @brief     sigplus filter bar: the visitor shows only the photos that have a given tag
* @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
* @version   2.0.0
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
* @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
**/

/*
* The tags of a photo are written in "labels.txt" ("photo.jpg|Title|Text|tags=Landscapes, Hikes") and reach the page in the
* "data-tags" attribute of the preview, separated by "|". This script builds a bar of buttons above the gallery ("All" and
* one button per tag) and hides the previews that do not have the tag of the button pressed. Nothing is removed from the
* page and no photo file is modified. The pop-up window still browses all the photos of the gallery.
*/
'use strict';

/**
* @param {string} id An HTML identifier of the gallery.
* @param {{all: string, label: string}} options Text of the "all" button and accessible name of the bar.
*/
function __sigplusTagFilter(id, options) {
	const gallery = document.getElementById(id);
	if (!gallery || !options || gallery.querySelector('.sigplus-tagbar')) {
		return;
	}

	/** Previews of the list, with the tags (lower case) of each. */
	const items = [];
	/** Tags in the order of first appearance: lower case key => text as written. */
	const tags = new Map();
	[].forEach.call(gallery.querySelectorAll('a.sigplus-image'), function (anchor) {
		const item = anchor.closest('li');
		if (!item || !gallery.contains(item)) {  // previews beyond the maximum count, kept only for the pop-up window
			return;
		}
		const raw = anchor.getAttribute('data-tags');
		const list = raw ? raw.split('|').filter(function (t) { return t !== ''; }) : [];
		const keys = list.map(function (t) { return t.toLowerCase(); });
		list.forEach(function (t) {
			if (!tags.has(t.toLowerCase())) {
				tags.set(t.toLowerCase(), t);
			}
		});
		items.push({ item: item, keys: keys });
	});
	if (tags.size === 0) {
		return;
	}

	const bar = document.createElement('div');
	bar.className = 'sigplus-tagbar';
	bar.setAttribute('role', 'group');
	bar.setAttribute('aria-label', options.label || '');
	const buttons = [];

	function show(key) {
		items.forEach(function (entry) {
			const visible = key === null || entry.keys.indexOf(key) >= 0;
			if (visible) {
				entry.item.style.removeProperty('display');
			} else {
				entry.item.style.setProperty('display', 'none', 'important');
			}
		});
		// a heading (gallery split by day, month or year) is hidden when none of its photos is shown
		let heading = null;
		let shown = false;
		const finish = function () {
			if (heading) {
				if (shown) {
					heading.style.removeProperty('display');
				} else {
					heading.style.setProperty('display', 'none', 'important');
				}
			}
		};
		[].forEach.call(gallery.querySelectorAll('ul > li'), function (li) {
			if (li.classList.contains('sigplus-group')) {
				finish();
				heading = li;
				shown = false;
			} else if (li.style.display !== 'none') {
				shown = true;
			}
		});
		finish();
		buttons.forEach(function (button) {
			button.setAttribute('aria-pressed', button.getAttribute('data-key') === (key === null ? '' : key) ? 'true' : 'false');
		});
		window.dispatchEvent(new Event('resize'));  // justified rows are computed again
	}

	function add(label, key) {
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'sigplus-tag';
		button.textContent = label;
		button.setAttribute('data-key', key);
		button.setAttribute('aria-pressed', 'false');
		button.addEventListener('click', function () {
			show(key === '' ? null : key);
		});
		bar.appendChild(button);
		buttons.push(button);
	}

	add(options.all || '', '');
	tags.forEach(function (label, key) {
		add(label, key);
	});
	gallery.parentNode.insertBefore(bar, gallery);
	show(null);
}
window['__sigplusTagFilter'] = __sigplusTagFilter;
