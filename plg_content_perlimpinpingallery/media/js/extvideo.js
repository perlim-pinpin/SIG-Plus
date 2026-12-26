/**@license
* @file
* @brief     Perlimpinpin Gallery: YouTube and Vimeo videos in the pop-up window, played only on request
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
* A gallery photo whose line in "labels.txt" ends with the address of a YouTube or Vimeo video is the poster of that video.
* In the pop-up window the poster is shown with a "Play" button and a notice: nothing is loaded from YouTube or Vimeo
* (no connection, no address sent) until the visitor presses the button.
* @param {{play:string,youtube:string,vimeo:string}} labels Texts for the button and the notice of each service.
*/
function __sigplusExtVideo(labels) {
	/** Players that may be put in a page: host name, service, beginning of the path. */
	const PLAYERS = {
		'www.youtube-nocookie.com': { service: 'youtube', path: '/embed/' },
		'player.vimeo.com': { service: 'vimeo', path: '/video/' }
	};

	/** Address of a player that is allowed, or null. */
	function checkPlayer(address) {
		let url;
		try {
			url = new URL(address, document.baseURI);
		} catch (e) {
			return null;
		}
		const player = PLAYERS[url.hostname];
		if (url.protocol !== 'https:' || !player || url.pathname.indexOf(player.path) !== 0 || url.port !== '') {
			return null;
		}
		return { src: url.href, service: player.service };
	}

	/**
	* The picture displayed in the pop-up window: an image, or (when the images are protected) an element with the image as background.
	* @return {?{element:!Element,url:string}}
	*/
	function findPicture(content) {
		const image = content.querySelector('img');
		if (image) {
			return { element: image, url: image.currentSrc || image.src };
		}
		const elements = content.querySelectorAll('div');
		for (let k = 0; k < elements.length; ++k) {
			const match = /url\(["']?([^"')]+)["']?\)/.exec(elements[k].style.backgroundImage || '');
			if (match) {
				return { element: elements[k], url: new URL(match[1], document.baseURI).href };
			}
		}
		return null;
	}

	/** The video that goes with the picture displayed in the pop-up window, or null. */
	function findVideo(shown) {
		const anchors = document.querySelectorAll('a.sigplus-image[data-video]');
		for (let k = 0; k < anchors.length; ++k) {
			const anchor = anchors[k];
			if (anchor.href === shown) {
				const player = checkPlayer(anchor.getAttribute('data-video') || '');
				if (player) {
					player.title = (anchor.getAttribute('data-title') || '').replace(/<[^>]*>/g, '').trim();
					return player;
				}
			}
		}
		return null;
	}

	function addCover(picture, video) {
		const holder = picture.element.parentNode;
		if (!holder || holder.querySelector('.sigplus-extvideo')) {
			return;
		}
		if (window.getComputedStyle(holder).position === 'static') {
			holder.style.position = 'relative';
		}

		const cover = document.createElement('div');
		cover.className = 'sigplus-extvideo';
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'sigplus-extvideo-play';
		button.textContent = labels.play || 'Play';
		const notice = document.createElement('p');
		notice.className = 'sigplus-extvideo-notice';
		notice.textContent = labels[video.service] || '';
		cover.appendChild(button);
		cover.appendChild(notice);
		cover.addEventListener('click', function (event) {  // a click on the poster must not act on the pop-up window
			event.stopPropagation();
		});
		button.addEventListener('click', function () {
			const frame = document.createElement('iframe');
			frame.className = 'sigplus-extvideo-frame';
			frame.title = video.title || video.service;
			frame.allow = 'autoplay; fullscreen; picture-in-picture';
			frame.allowFullscreen = true;
			frame.referrerPolicy = 'strict-origin-when-cross-origin';
			frame.src = video.src;
			cover.textContent = '';
			cover.classList.add('sigplus-extvideo-playing');
			cover.appendChild(frame);
		});
		holder.appendChild(cover);
	}

	function check(content) {
		const picture = findPicture(content);
		if (!picture) {
			return;
		}
		const video = findVideo(picture.url);
		if (video) {
			addCover(picture, video);
		}
	}

	let watched = null;
	function watch() {
		const content = document.querySelector('.boxplusx-content');
		if (!content || content === watched) {
			return;
		}
		watched = content;
		new MutationObserver(function () {
			check(content);
		}).observe(content, { childList: true, subtree: true });
		check(content);
	}

	// the pop-up window is created when the first photo is opened
	document.addEventListener('click', function (event) {
		if (event.target instanceof Element && event.target.closest('a.sigplus-image[data-video]')) {
			window.setTimeout(watch, 0);
			window.setTimeout(watch, 300);
		}
	}, true);
	if (typeof MutationObserver === 'function' && document.body) {
		new MutationObserver(watch).observe(document.body, { childList: true });
	}
	watch();
}
