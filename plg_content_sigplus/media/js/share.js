/**@license
* @file
* @brief     sigplus share button of the BoxPlus pop-up window
* @package   SIG-Plus (plg_content_sigplus)
* @version   1.50.1
* @author    perlimpinpin.fr
* @copyright (C) 2026 perlimpinpin.fr
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @link      https://github.com/perlim-pinpin/SIG-Plus
* @link      https://www.perlimpinpin.fr/software/sig-plus
**/

/*
* Adds a share button to the controls of the BoxPlus pop-up window, for galleries that have the variable share.
* The button shares the address of the photo shown in the pop-up window with the sharing menu of the device (Web
* Share API) or, where the browser has none, copies the address to the clipboard. Photos are never modified.
*/
'use strict';

(function () {
	const root = document.documentElement;
	/** Texts of the gallery from which the pop-up window was opened. */
	let labels = { label: '', copied: '' };

	/** Address of the photo shown in the pop-up window that holds the button. */
	function photoUrl(dialog) {
		const content = dialog.querySelector('.boxplusx-content');
		if (!content) {
			return null;
		}
		const items = [content].concat([].slice.call(content.querySelectorAll('*')));
		for (let i = 0; i < items.length; i++) {
			const bg = window.getComputedStyle(items[i]).backgroundImage;
			const m = bg && /url\(["']?(.*?)["']?\)/.exec(bg);
			if (m && m[1]) {
				try {
					return new URL(m[1], document.baseURI).href;
				} catch (e) {
					return m[1];
				}
			}
		}
		return null;
	}

	function toast(dialog, text) {
		if (!text) {
			return;
		}
		let note = dialog.querySelector('.sigplus-share-toast');
		if (!note) {
			note = document.createElement('div');
			note.className = 'sigplus-share-toast';
			note.setAttribute('role', 'status');
			dialog.appendChild(note);
		}
		note.textContent = text;
		note.classList.add('sigplus-share-toast-on');
		window.clearTimeout(note.sigplusTimer);
		note.sigplusTimer = window.setTimeout(function () {
			note.classList.remove('sigplus-share-toast-on');
		}, 2500);
	}

	function copy(dialog, url) {
		const done = function () {
			toast(dialog, labels.copied);
		};
		const fallback = function () {
			const area = document.createElement('textarea');
			area.value = url;
			area.setAttribute('readonly', '');
			area.style.position = 'fixed';
			area.style.opacity = '0';
			dialog.appendChild(area);
			area.select();
			let ok = false;
			try {
				ok = document.execCommand('copy');
			} catch (e) {
				ok = false;
			}
			dialog.removeChild(area);
			if (ok) {
				done();
			} else {
				window.prompt(labels.label, url);  // last resort: show the address so that it can be copied by hand
			}
		};
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(url).then(done, fallback);
		} else {
			fallback();
		}
	}

	function share(button) {
		const dialog = button.closest('.boxplusx-dialog') || button.closest('.boxplusx-container');
		if (!dialog) {
			return;
		}
		const url = photoUrl(dialog);
		if (!url) {
			return;
		}
		const titleElem = dialog.querySelector('.boxplusx-title');
		const title = (titleElem && titleElem.textContent.trim()) || document.title;
		if (navigator.share) {
			navigator.share({ title: title, url: url }).catch(function (e) {
				if (!e || e.name !== 'AbortError') {  // the visitor closing the sharing menu is not an error
					copy(dialog, url);
				}
			});
		} else {
			copy(dialog, url);
		}
	}

	/** Adds the share button to every pop-up window that does not have it yet. */
	function addButtons() {
		[].forEach.call(document.querySelectorAll('.boxplusx-controls'), function (controls) {
			let button = controls.querySelector(':scope > .boxplusx-share');
			if (!button) {
				button = document.createElement('div');
				button.className = 'boxplusx-share';
				button.setAttribute('role', 'button');
				button.setAttribute('tabindex', '0');
				button.addEventListener('click', function (event) {
					event.stopPropagation();
					share(button);
				});
				button.addEventListener('keydown', function (event) {
					if (event.key === 'Enter' || event.key === ' ') {
						event.preventDefault();
						event.stopPropagation();
						share(button);
					}
				});
				controls.appendChild(button);
			}
			button.setAttribute('title', labels.label);
			button.setAttribute('aria-label', labels.label);
		});
	}

	// the pop-up window is opened from a gallery: show the button only if that gallery has the variable share
	document.addEventListener('click', function (event) {
		const target = event.target;
		const link = target && target.closest ? target.closest('a.sigplus-image') : null;
		if (!link) {
			return;
		}
		const gallery = link.closest('[data-sigplus-share]');
		labels = gallery ? { label: gallery.getAttribute('data-share-label') || '', copied: gallery.getAttribute('data-share-copied') || '' } : labels;
		root.setAttribute('data-sigplus-share-on', gallery ? '1' : '0');  // not the attribute of the gallery itself, which closest() would also find on the root element
		addButtons();
	}, true);

	// the pop-up windows are created by the lightbox script, possibly after this one
	if (window.MutationObserver) {
		new MutationObserver(addButtons).observe(document.body || root, { childList: true, subtree: true });
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', addButtons);
	} else {
		addButtons();
	}
})();
