/**@license
* @file
* @brief     slideplus image rotator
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

/*
* slideplus image rotator
* Copyright 2011-2017 Levente Hunyadi
*
* slideplus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* slideplus is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with slideplus.  If not, see <https://www.gnu.org/licenses/>.
*/

/*{"compilation_level":"ADVANCED_OPTIMIZATIONS"}*/
'use strict';

/**
* Unit the slider advances in response to navigation buttons Previous or Next.
* @enum {string}
*/
const SlidePlusStep = {
	Single: 'single',
	Page: 'page',
};

/**
* Transition effect used when the slider advances in response to navigation buttons Previous or Next.
* @enum {string}
*/
const SlidePlusTransition = {
	Slide: 'slide',
	Fade: 'fade',
};

/**
* Animation timing used for the transition animation effect.
* @enum {string}
*/
const SlidePlusTiming = {
	Linear: 'linear',
	Quad: 'quad',
	Cubic: 'cubic',
	Quart: 'quart',
	Quint: 'quint',
	Expo: 'expo',
	Circ: 'circ',
	Sine: 'sine',
	Back: 'back',
	Elastic: 'elastic',
	Bounce: 'bounce',
};

/**
* Keyframe set used for the transition animation effect.
* @enum {string}
*/
const SlidePlusProgression = {
	Linear: 'linear',
	Elastic: 'elastic',
	Bounce: 'bounce',
};

/**
* Orientation of the sliding image strip.
* @enum {string}
*/
const SlidePlusOrientation = {
	Horizontal: 'horizontal',
	Vertical: 'vertical',
};

/**
* Layout of the sliding image strip.
* @enum {string}
*/
const SlidePlusLayout = {
	Natural: 'natural',
	Row: 'row',
	Column: 'column',
};

/**
* Position of caption with respect to container slot.
* @enum {string}
*/
const SlidePlusPosition = {
	Hidden: 'hidden',
	Above: 'above',
	Top: 'top',
	Bottom: 'bottom',
	Below: 'below',
};

/**
* Text writing system.
* @enum {string}
*/
const SlidePlusWritingSystem = {
	LeftToRight: 'ltr',
	RightToLeft: 'rtl',
};

/**
* Options for the slideplus slider engine.
* The object has the following properties:
* + rows: The number of rows per slider page.
* + cols: The number of columns per slider page.
* + step: Unit the slider advances in response to navigation buttons Previous or Next ['single'|'page'].
* + loop: Whether the rotator loops around in a circular fashion [false|true].
* + random: Whether the rotator randomizes the order of images on startup [false|true].
* + transition: Transition effect used when the slider advances in response to navigation buttons Previous or Next ['slide'|'fade'].
* + timing: Animation timing for the transition.
* + orientation: Orientation of the sliding image strip ['horizontal'|'vertical'].
* + layout: Layout of the sliding image strip ['natural'|'row'|'column'].
* + links: Whether to show navigation links [true|false].
* + counter: Whether to show page counter [true|false].
* + protection: Whether the context menu appears when right-clicking an image [true|false].
* + delay: Time between successive automatic slide steps [ms], or 0 to disable automatic sliding.
* + dir: Text writing system, left-to-right or right-to-left ['ltr'|'rtl'].
*
* @typedef {{
*     rows: number,
*     cols: number,
*     step: SlidePlusStep,
*     loop: boolean,
*     random: boolean,
*     transition: SlidePlusTransition,
*     timing: SlidePlusTiming,
*     orientation: SlidePlusOrientation,
*     layout: SlidePlusLayout,
*     captions: SlidePlusPosition,
*     links: boolean,
*     counter: boolean,
*     protection: boolean,
*     delay: number,
*     dir: SlidePlusWritingSystem,
* }}
*/
let SlidePlusOptions;

/** @type {SlidePlusOptions} */
const slidePlusDefaults = {
	'rows': 2,
	'cols': 3,
	'step': SlidePlusStep.Page,
	'loop': false,
	'random': false,
	'transition': SlidePlusTransition.Slide,
	'timing': SlidePlusTiming.Linear,
	'orientation': SlidePlusOrientation.Horizontal,
	'layout': SlidePlusLayout.Natural,
	'captions': SlidePlusPosition.Bottom,
	'links': true,
	'counter': true,
	'protection': false,
	'delay': 0,
	'dir': SlidePlusWritingSystem.LeftToRight,
	'lazyload': true,
};

/**
* @typedef {{
*     t: number,
*     p: number,
* }}
*/
let SlidePlusKeyframe;

/**
* @typedef {{
*     x: number,
*     y: number,
* }}
*/
let SlidePlusScale;

/**
* Creates an HTML <div> element.
* @return {!HTMLDivElement}
*/
function createDivElement() {
	return /** @type {!HTMLDivElement} */ (document.createElement('div'));
}

/**
* Creates an HTML <span> element.
* @return {!HTMLSpanElement}
*/
function createSpanElement() {
	return /** @type {!HTMLSpanElement} */ (document.createElement('span'));
}

/**
* @param {!Element} elem
* @param {!Array<string>} attributes
*/
function moveAttributesToDataset(elem, attributes) {
	attributes.forEach(function (name) {
		if (elem.hasAttribute(name)) {
			const dataname = 'data-' + name;
			const value = elem.getAttribute(name);
			elem.setAttribute(dataname, value);
			elem.removeAttribute(name);
		}
	});
}

/**
* @param {!Element} elem
* @param {!Array<string>} attributes
*/
function moveAttributesFromDataset(elem, attributes) {
	attributes.forEach(function (name) {
		const dataname = 'data-' + name;
		if (elem.hasAttribute(dataname)) {
			const value = elem.getAttribute(dataname);
			elem.setAttribute(name, value);
			elem.removeAttribute(dataname);
		}
	});
}

/**
* Pre-loads one or more images in a container element.
* This function injects a user-friendly progress indicator, registers ready callbacks to be triggered when all images
* in the container have finished loading, and hides the pre-loader icon when all images are available.
*
* While the image is being loaded, the following HTML is injected into the container element:
* ```
* <div class="loadplus-progress"></div>
* ```
*
* @constructor
* @param {!HTMLElement} elem The container element in which image elements are to be pre-loaded.
*/
function Preloader(elem) {
	let self = this;

	/** @type {!HTMLElement} */
	this.host = elem;

	/** @type {!Array<!HTMLImageElement>} */
	let pending = [].filter.call(/** @type {!IArrayLike<!HTMLImageElement>} */ (elem.getElementsByTagName('img')), function (/** @type {!HTMLImageElement} */ image) {
		return !image.complete && image.src;
	});
	/** @type {!Array<!HTMLImageElement>} */
	this.pending = pending;

	if (pending.length < 1) {
		return;
	}

	// inject animated loader icon
	let icon = createDivElement();
	icon.classList.add('loadplus-progress');
	elem.appendChild(icon);
	/** @type {!HTMLElement} */
	this.icon = icon;

	pending.forEach(function (image) {
		// hide image to prevent browser from displaying a partial image or broken image icon while data is being transferred
		image.classList.add('loadplus-hidden');

		// move native image attributes to data attributes to prevent the browser from fetching the image
		moveAttributesToDataset(image, ['src','srcset','sizes']);

		// add back-reference to pre-loader instance to allow other scripts to trigger the pre-loader mechanism
		image['preloader'] = self;
	});
}
Preloader.prototype.load = function () {
	let self = this;

	this.pending.forEach(function (image) {
		if (!image.src) {  // make sure the method is reentrant
			image.addEventListener('load', function () {
				image.classList.remove('loadplus-hidden');

				// remove image from list of images waiting to be loaded
				const index = self.pending.indexOf(image);
				if (index >= 0) {
					self.pending.splice(index, 1);
				}

				// check if there are further images in the container pending
				if (self.pending.length == 0) {
					// remove animated loader icon
					let parent = self.icon.parentNode;
					if (parent) {
						parent.removeChild(self.icon);
					}
				}
			});

			// re-apply previously cleared native image attributes by reading data attributes
			moveAttributesFromDataset(image, ['src','srcset','sizes']);

			// remove back-reference to pre-loader instance
			delete image['preloader'];
		}
	});
};
Preloader.prototype['load'] = Preloader.prototype.load;

/**
* Sets all undefined properties on an object using a reference object.
* @param {Object|null|undefined} obj
* @param {!Object} ref
* @return {!Object}
*/
function applyDefaults(obj, ref) {
	/** @type {!Object} */
	let extended = obj || {};
	for (const prop in /** @type {!Object} */ (JSON.parse(JSON.stringify(ref)))) {  // use JSON functions to clone object
		extended[prop] = /** @type {*} */ (extended[prop]) || /** @type {*} */ (ref[prop]);
	}
	return extended;
}

/**
* Fisher-Yates (aka Knuth) unbiased shuffle algorithm.
* @param {!Array<T>} array
* @return {!Array<T>}
* @template T
*/
function shuffle(array) {
	/** @type {number} */
	let currentIndex = array.length;

	while (0 !== currentIndex) {  // while there remain elements to shuffle
		// pick a remaining element
		/** @type {number} */
		let randomIndex = Math.floor(Math.random() * currentIndex);
		currentIndex -= 1;

		// swap element with the current element
		let temporaryValue = array[currentIndex];
		array[currentIndex] = array[randomIndex];
		array[randomIndex] = temporaryValue;
	}

	return array;
}

/**
* @param {!Element} element
*/
function resetPosition(element) {
	['left','right','top','bottom'].forEach(function (/** @type {string} */ dir) {
		element.style.removeProperty(dir);
	});
}

/**
* Removes all elements in a collection from the DOM tree.
* @param {Array<!Element>} items The items to remove.
*/
function removeElementsFromDOM(items) {
	if (items) {
		items.forEach(function (item) {
			let parent = item.parentNode;
			if (parent) {
				parent.removeChild(item);
			}
		});
	}
}

/**
* Clones all items in a collection.
* @param {!Array<!Element>} items An array of elements to duplicate.
* @return {!Array<!Element>} An array of duplicated elements.
*/
function cloneElements(items) {
	return items.map(function (item) {
		return item.cloneNode(true);
	});
}

/**
* Returns the keyframe set corresponding to the transition animation.
* @param {!SlidePlusTiming} timing Effect timing.
* @return {!SlidePlusProgression} Effect progression.
*/
function getProgressionForTiming(timing) {
	if (SlidePlusTiming.Elastic === timing) {
		return SlidePlusProgression.Elastic;
	} else if (SlidePlusTiming.Bounce === timing) {
		return SlidePlusProgression.Bounce;
	} else {
		return SlidePlusProgression.Linear;
	}
}

function generateAnimationStyleDeclarations() {
	/** @type {!Map<SlidePlusProgression, Array<SlidePlusKeyframe>>} */
	const progressions = new Map([
		[SlidePlusProgression.Linear, [
			{t: 0, p: 0},
			{t: 100, p: 100},
		]],
		// https://easings.net/#easeInOutElastic
		[SlidePlusProgression.Elastic, [
			{t: 0, p: 0},
			{t: 4, p: 0.1},
			{t: 8, p: 0.1},
			{t: 18, p: -0.5},
			{t: 20, p: -0.5},
			{t: 28, p: 2.4},
			{t: 30, p: 2.4},
			{t: 38, p: -10},
			{t: 40, p: -10},
			{t: 60, p: 110},
			{t: 62, p: 110},
			{t: 70, p: 97.6},
			{t: 72, p: 97.6},
			{t: 80, p: 100.5},
			{t: 82, p: 100.5},
			{t: 90, p: 99.9},
			{t: 92, p: 99.9},
			{t: 100, p: 100},
		]],
		// https://easings.net/#easeOutBounce
		[SlidePlusProgression.Bounce, [
			{t: 0, p: 0},
			{t: 12, p: 10.89},
			{t: 24, p: 43.56},
			{t: 36, p: 98},
			{t: 54, p: 75},
			{t: 74, p: 98.4},
			{t: 82, p: 93.75},
			{t: 92, p: 99.3},
			{t: 96, p: 98.5},
			{t: 100, p: 100},
		]],
		// https://easings.net/#easeInOutBounce
		/*
		[SlidePlusProgression.InOutBounce, [
			{t: 0, p: 0},
			{t: 2, p: 1},
			{t: 4, p: 0.3},
			{t: 10, p: 3},
			{t: 14, p: 1},
			{t: 22, p: 12.4},
			{t: 32, p: 1},
			{t: 42, p: 40.3},
			{t: 50, p: 50},
			{t: 58, p: 59.7},
			{t: 68, p: 99},
			{t: 78, p: 87.6},
			{t: 86, p: 99},
			{t: 90, p: 97},
			{t: 96, p: 99.7},
			{t: 98, p: 99},
			{t: 100, p: 100},
		]],
		*/
	]);

	/** @type {!Map<string, SlidePlusScale>} */
	const directions = new Map([
		['left', {x: -1, y: 0}],
		['right', {x: 1, y: 0}],
		['top', {x: 0, y: -1}],
		['bottom', {x: 0, y: 1}],
	]);

	/** @type {!Array<string>} */
	let keyframes = [];
	progressions.forEach(function (progressionArray, easingName) {
		directions.forEach(function (scale, directionName) {
			for (let frac = 1; frac < 10; ++frac) {
				keyframes.push('@keyframes slideplus-push-' + easingName + '-' + directionName + '-' + frac + '{\n' +
					progressionArray.map(function (progression) {
						return progression.t + '%{transform:translate(' + (progression.p * scale.x / frac) + '%,' + (progression.p * scale.y / frac) + '%);}';
					}).join('\n') +
				'\n}')
			}
		});
	});

	let stylesheet = document.createElement('style');
	stylesheet.type = 'text/css';
	stylesheet.textContent = keyframes.join('\n');
	document.head.appendChild(stylesheet);
}
generateAnimationStyleDeclarations();

/**
* @constructor
* @param {!Element} holder
* @param {!Element} caption
*/
function SlidePlusSliderItem(holder, caption) {
	/**
	* Element holding an image or arbitrary HTML data.
	* @type {!Element}
	*/
	this.holder = holder;
	/**
	* Element with the caption text assigned to the image or HTML data.
	* @type {!Element}
	*/
	this.caption = caption;
}

/**
* @constructor
* @param {Element=} elem The placeholder element to replace with the slider.
* @param {SlidePlusOptions=} options Settings that customize the appearance and behavior of the slider.
* @param {function(!Element=):string=} titleFunc A function that extracts the caption HTML string corresponding to an element to be shown.
*/
function SlidePlusSlider(elem, options, titleFunc) {
	let self = this;

	// element existence test to ensure element is within DOM, some content management
	// systems may call the script even if the associated content is not on the page,
	// which is the case e.g. with Joomla category list layout or multi-page layout
	if (!elem) {
		return;
	}

	let titleFn = titleFunc || function () { return null; };

	// extracts the contents of a <noscript> element
	let host = elem;
	if (elem.tagName.toLowerCase() === 'noscript') {
		host = createDivElement();
		host.innerHTML = /** @type {string} */ (elem['innerText']);  // <noscript> elements are not parsed when javascript is enabled
	}

	/** @type {!SlidePlusOptions} */
	this.options = /** @type {!SlidePlusOptions} */ (applyDefaults(options, slidePlusDefaults));
	/** @type {number} */
	this.current = 0;

	/** @type {!Array<!HTMLElement>} */
	let listNodes = [].slice.call(/** @type {!IArrayLike<!HTMLElement>} */ (host.getElementsByTagName('li')));

	// randomize order of elements in the list
	if (this.options['random']) {
		listNodes = shuffle(listNodes);
	}

	// save captions for items
	/** @type {!Array<?string>} */
	this.captions = listNodes.map(titleFn);

	/**
	* @param {!HTMLElement} container
	* @param {!HTMLImageElement} img
	*/
	function applyAspectRatio(container, img) {
		container.style.setProperty('aspect-ratio', img.naturalWidth + ' / ' + img.naturalHeight);
	}

	// unwrap items from <li> parent, keeping attached event handlers
	/**
	* List of DOM elements the sliding view pane can be populated with.
	* @type {!Array<!HTMLElement>}
	*/
	let items = listNodes.map(function (/** @type {!HTMLElement} */ listitem) {
		let container = createDivElement();

		// maintain aspect ratio of that of encapsulated image
		let img = /** @type {HTMLImageElement} */ (listitem.querySelector("img"));

		if (img) {
			if (img.complete) {
				applyAspectRatio(container, img);
			} else {
				img.addEventListener('load', function () {
					applyAspectRatio(container, /** @type {!HTMLImageElement} */ (img));
				});
			}
		}

		for (let child = listitem.firstChild; child; child = listitem.firstChild) {
			container.appendChild(child);
		}
		return container;
	});
	/** @type {!Array<!HTMLElement>} */
	this.items = items;

	/** @type {number} */
	let rows = /** @type {number} */ (this.options['rows']);
	/** @type {number} */
	let cols = /** @type {number} */ (this.options['cols']);
	/** @type {boolean} */
	let loop = /** @type {boolean} */ (this.options['loop']);

	// ensure parameters are consistent with one another
	rows = Math.max(1, rows);
	cols = Math.max(1, cols);
	if (items.length <= rows * cols) {  // disable looping if not meaningful
		loop = false;
	}
	this.options['rows'] = rows;
	this.options['cols'] = cols;
	this.options['loop'] = loop;

	const orientation = /** @type {SlidePlusOrientation} */ (this.options['orientation']);
	const writingSystem = /** @type {SlidePlusWritingSystem} */ (this.options['dir']);

	// clone items to handle the case when the current and the successive viewport area display identical indices simultaneously
	/** @type {!Array<!Element>} */
	let clones = [];
	if (items.length < 2 * rows * cols) {
		// insufficient items to populate all slots in current and successive viewport
		while (clones.length < 2 * rows * cols) {
			clones = clones.concat(cloneElements(items));
		}
	} else if (loop) {
		// navigating to first/last page when some items from first/last page are currently visible
		clones = cloneElements(items.slice(0, rows*cols));  // append first rows*cols elements
		clones.length = items.length - rows*cols;  // skip all elements but last rows*cols
		clones = clones.concat(items.slice(-rows*cols));  // append last rows*cols elements
	}
	/** @type {!Array<!Element>} */
	this.clones = clones;

	// initiate pre-loading images after clones have been made
	if (options['lazyload']) {
		/** @type {!Array<!Preloader>} */
		this.preloaders = items.map(function (item) {
			return new Preloader(item);
		});
	}

	/**
	* @param {!Array<!SlidePlusSliderItem>} itemList
	* @return {!HTMLElement}
	*/
	function createStripe(itemList) {
		let grid = createDivElement();
		grid.classList.add('slideplus-stripe');
		grid.classList.add('slideplus-timing-' + /** @type {SlidePlusTiming} */ (self.options['timing']));
		for (let i = 0; i < rows; ++i) {
			let gridRow = createDivElement();
			for (let j = 0; j < cols; ++j) {
				let gridItem = createDivElement();
				gridItem.classList.add('slideplus-slot');
				gridItem.classList.add('slideplus-' + /** @type {SlidePlusPosition} */ (self.options['captions']));

				let contentHolder = createDivElement();
				contentHolder.classList.add('slideplus-content');
				gridItem.appendChild(contentHolder);

				let caption = createDivElement();
				caption.classList.add('slideplus-caption');

				gridRow.appendChild(gridItem);

				itemList.push(new SlidePlusSliderItem(contentHolder, caption));
			}
			grid.appendChild(gridRow);
		}
		return grid;
	}

	/**
	* Tabular (semantically two-dimensional) array of items the sliding view pane is currently populated with.
	* @type {!Array<!SlidePlusSliderItem>}
	*/
	let currentItems = [];
	/** @type {!Array<!SlidePlusSliderItem>} */
	this.currentItems = currentItems;
	let currentGrid = createStripe(currentItems);
	currentGrid.addEventListener('animationend', function () {
		self._layout();
	});
	/** @type {!HTMLElement} */
	this.currentGrid = currentGrid;

	/**
	* Tabular (semantically two-dimensional) array of items the upcoming sliding view pane is to be populated with.
	* @type {!Array<!SlidePlusSliderItem>}
	*/
	let successorItems = [];
	/** @type {!Array<!SlidePlusSliderItem>} */
	this.successorItems = successorItems;
	let successorGrid = createStripe(successorItems);
	successorGrid.classList.add('slideplus-successor');
	successorGrid.classList.add('slideplus-hidden');
	/** @type {!HTMLElement} */
	this.successorGrid = successorGrid;

	let viewport = createDivElement();
	viewport.classList.add('slideplus-viewport');
	viewport.classList.add('slideplus-' + orientation);
	viewport.appendChild(currentGrid);
	viewport.appendChild(successorGrid);

	// navigation by swipe
	/** @type {number} */
	let touchStartX;
	/** @type {number} */
	let touchStartY;
	viewport.addEventListener('touchstart', function (/** @type {Event} */ event) {
		let touchEvent = /** @type {TouchEvent} */ (event);
		let touch = touchEvent.changedTouches[0];
		touchStartX = touch.pageX;
		touchStartY = touch.pageY;
	});
	viewport.addEventListener('touchend', function (/** @type {Event} */ event) {
		let touchEvent = /** @type {TouchEvent} */ (event);

		/**
		* Interpreting touch event locations, navigates to the previous or next set items.
		* @param {number} oldPosition
		* @param {number} newPosition
		*/
		function navigateOnSwipe(oldPosition, newPosition) {
			if (newPosition - oldPosition >= 50) {  // swipe to the right or bottom
				self.previous.call(self);
			} else if (oldPosition - newPosition >= 50) {  // swipe to the left or top
				self.next.call(self);
			}
		}

		let touch = touchEvent.changedTouches[0];
		if (SlidePlusOrientation.Horizontal === orientation) {  // moves from right to left, or left to right
			navigateOnSwipe(touchStartX, touch.pageX);
		} else if (SlidePlusOrientation.Vertical === orientation) {  // moves upwards or downwards
			navigateOnSwipe(touchStartY, touch.pageY);
		}
	});
	viewport.addEventListener('mouseenter', function (/** @type {Event} */ event) {
		self._stopTimer();
	});
	viewport.addEventListener('mouseleave', function (/** @type {Event} */ event) {
		self._startTimer();
	});

	// create navigation control buttons
	let previousButton = createDivElement();
	previousButton.classList.add('slideplus-previous');
	previousButton.classList.add('slideplus-button');
	previousButton.addEventListener('click', function (event) {
		event.preventDefault();
		self.previous();
	});
	viewport.appendChild(previousButton);

	let nextButton = createDivElement();
	nextButton.classList.add('slideplus-next');
	nextButton.classList.add('slideplus-button');
	nextButton.addEventListener('click', function (/** @type {Event} */ event) {
		event.preventDefault();
		self.next();
	});
	viewport.appendChild(nextButton);

	// suppress context menu and drag-and-drop
	if (this.options['protection']) {
		document.addEventListener('contextmenu', function (/** @type {Event} */ event) {  // prevent right-click on image
			let mouseEvent = /** @type {MouseEvent} */ (event);
			if (viewport.contains(/** @type {Node} */ (mouseEvent.target))) {
				mouseEvent.preventDefault();
			}
		});
		document.addEventListener('dragstart', function (/** @type {Event} */  event) {  // prevent drag-and-drop of image
			let dragEvent = /** @type {DragEvent} */ (event);
			if (viewport.contains(/** @type {Node} */ (dragEvent.target))) {
				dragEvent.preventDefault();
			}
		});
	}

	/**
	* @param {SlidePlusPosition} position
	* @return {Element}
	*/
	function createNavigationBar(position) {
		let navigationBar = createDivElement();
		navigationBar.classList.add('slideplus-navigation');
		navigationBar.dir = writingSystem;

		let paging = createSpanElement();
		paging.classList.add('slideplus-paging');

		/**
		* @param {!Element} target
		* @param {string} cls
		* @param {string} content
		* @param {function():void} action
		* @return {Element}
		*/
		function createLink(target, cls, content, action) {
			let link = document.createElement('a');
			link.href = '#';
			link.classList.add(cls);
			link.innerHTML = '<span>' + content + '</span>';
			link.addEventListener('click', function (event) {
				event.preventDefault();
				action();
			});
			target.appendChild(link);
			target.appendChild(document.createTextNode(' '));
			return link;
		}

		/**
		* @param {string} type
		* @param {function():void} action
		*/
		function createNavigationLink(type, action) {
			createLink(navigationBar, 'slideplus-' + type, '', action);
		}

		/**
		* @param {number} index
		* @param {number} pageNumber
		* @return {Element}
		*/
		function createPagingLink(index, pageNumber) {
			return createLink(paging, 'slideplus-pager', '' + pageNumber, function () {
				if (index != self.current) {
					self._jump(index);
				}
			});
		}

		// populate navigation bar
		createNavigationLink('first', self.first.bind(self));
		createNavigationLink('previous', self.previous.bind(self));
		navigationBar.appendChild(paging);
		createNavigationLink('next', self.next.bind(self));
		createNavigationLink('last', self.last.bind(self));
		navigationBar.classList.add('slideplus-' + position);

		// populate paging area
		const len = self.items.length;
		const offset = self._getOffset();
		for (let i = 0, n = 1; i < len; i += offset, ++n) {
			createPagingLink(i, n);
		}

		return navigationBar;
	}

	let topNavigation = createNavigationBar(SlidePlusPosition.Top);
	let bottomNavigation = createNavigationBar(SlidePlusPosition.Bottom);

	/**
	* DOM Element that encapsules items, navigation controls, etc.
	* @type {!Element}
	*/
	let gallery = createDivElement();
	this.gallery = gallery;
	gallery.classList.add('slideplus-container');
	gallery.dir = writingSystem;

	const hasMultiplePages = items.length > rows * cols;
	if (hasMultiplePages) {
		gallery.appendChild(topNavigation);
	}
	gallery.appendChild(viewport);
	if (hasMultiplePages) {
		gallery.appendChild(bottomNavigation);
	}

	elem.parentNode.replaceChild(gallery, elem);

	this._updateNavigationControls();
	this._layout();

	const delay = /** @type {number} */ (this.options['delay']);
	if (delay > 0) {
		self._startTimer();
	}
}
/**
* @param {number} index A (possibly out-of-range) index.
* @return {boolean}
*/
SlidePlusSlider.prototype._inRange = function (index) {
	return index >= 0 && index < this.items.length;
}
/**
* The number of items the slider advances when navigating to the previous or next state.
* Returns (rows*cols) representing the entire viewport when the slide step is a full page.
* Returns rows or cols, whichever is appropriate, when the slider advances by a single column or row on each step.
* @return {number} An index offset.
*/
SlidePlusSlider.prototype._getOffset = function () {
	const rows = /** @type {number} */ (this.options['rows']);
	const cols = /** @type {number} */ (this.options['cols']);
	const orientation = /** @type {SlidePlusOrientation} */ (this.options['orientation']);
	const step = /** @type {SlidePlusStep} */ (this.options['step']);

	let offset = 0;
	if (SlidePlusOrientation.Horizontal === orientation) {  // moves from right to left, or left to right
		if (SlidePlusStep.Single === step) {  // advances by a single column
			offset = rows;
		} else {
			offset = rows * cols;
		}
	} else if (SlidePlusOrientation.Vertical === orientation) {  // moves upwards or downwards
		if (SlidePlusStep.Single === step) {  // advances by a single row
			offset = cols;
		} else {
			offset = rows * cols;
		}
	}
	return offset;
}
/**
* Applies an action to all control elements that match a selector.
* @param {string} selector
* @param {function(!HTMLElement):void} action
*/
SlidePlusSlider.prototype._applyAll = function (selector, action) {
	[].forEach.call(/** @type {!IArrayLike<!HTMLElement>} */ (this.gallery.querySelectorAll(selector)), function (/** @type {!HTMLElement} */ item) {
		action(item);
	});
};
/**
* Hides all control elements that match a selector.
* @param {string} selector
*/
SlidePlusSlider.prototype._hideAll = function (selector) {
	this._applyAll(selector, function (item) {
		item.classList.add('slideplus-hidden');
	});
};
/**
* Shows all control elements that match a selector.
* @param {string} selector
*/
SlidePlusSlider.prototype._showAll = function (selector) {
	this._applyAll(selector, function (item) {
		item.classList.remove('slideplus-hidden');
	});
};
/**
* Updates visibility for navigation control buttons.
*/
SlidePlusSlider.prototype._updateNavigationControls = function () {
	const len = this.items.length;
	const rows = /** @type {number} */ (this.options['rows']);
	const cols = /** @type {number} */ (this.options['cols']);
	const hasMultiplePages = len > rows * cols;
	const loop = /** @type {boolean} */ (this.options['loop']);
	const offset = this._getOffset();
	if (!loop || len < 2) {
		// cannot advance past first image or there are insufficient images
		if (hasMultiplePages && this.current > 0) {
			this._showAll('.slideplus-first');
			this._showAll('.slideplus-previous');
		} else {
			this._hideAll('.slideplus-first');
			this._hideAll('.slideplus-previous');
		}

		// cannot advance past last image or there are insufficient images
		if (hasMultiplePages && this._inRange(this.current + offset)) {
			this._showAll('.slideplus-next');
			this._showAll('.slideplus-last');
		} else {
			this._hideAll('.slideplus-next');
			this._hideAll('.slideplus-last');
		}
	}

	// highlight current item in pager control
	this._applyAll('.slideplus-pager', function (/** @type {!HTMLElement} */ pager) {
		pager.classList.remove('slideplus-current');
	});
	const pageIndex = Math.floor(this.current / offset);
	[].forEach.call(/** @type {!IArrayLike<!HTMLElement>} */ (this.gallery.querySelectorAll('.slideplus-paging')), function (/** @type {!HTMLElement} */ paging) {
		let pagers = paging.querySelectorAll('.slideplus-pager');
		pagers[pageIndex].classList.add('slideplus-current');
	});
};
/**
* Circular indexing.
* @param {number} index Index, possibly out of the range of indexable elements.
* @return {number} An index within the range of indexable elements.
*/
SlidePlusSlider.prototype._at = function (index) {
	const len = this.items.length;
	return (index % len + len) % len;
};
/**
* @param {!Array<!SlidePlusSliderItem>} target The container in which to arrange elements.
* @param {number} index An index with circular indexing semantics.
*/
SlidePlusSlider.prototype._arrange = function (target, index) {
	let layout = /** @type {SlidePlusLayout} */ (this.options['layout']);
	if (SlidePlusLayout.Natural === layout) {
		const orientation = /** @type {SlidePlusOrientation} */ (this.options['orientation']);
		if (SlidePlusOrientation.Horizontal === orientation) {
			layout = SlidePlusLayout.Column;
		} else if (SlidePlusOrientation.Vertical === orientation) {
			layout = SlidePlusLayout.Row;
		}
	}

	const rows = /** @type {number} */ (this.options['rows']);
	const cols = /** @type {number} */ (this.options['cols']);
	const loop = /** @type {boolean} */ (this.options['loop']);

	// set increments to advance with to support row-major and column-major traversal in same procedural loop
	let majorStride = 0, minorStride = 0;
	if (SlidePlusLayout.Row === layout) {
		majorStride = cols;
		minorStride = 1;
	} else if (SlidePlusLayout.Column === layout) {
		majorStride = 1;
		minorStride = rows;
	}

	// traverse items in row-major or column-major order
	// use i and j for checking limits, m and n for indexing
	for (let i = 0, m = index; i < rows; ++i, m += majorStride) {
		for (let j = 0, n = m; j < cols; ++j, n += minorStride) {
			const k = this._at(n);
			let item = this.items[k];

			// make sure we do not re-assign an item already in a designated slot
			/** @type {Element} */
			let assignable = null;
			if (item.parentNode) {  // already assigned to a slot
				// use a clone to fill slot if wrap-around is enabled (clone will be substituted with original when navigation ends)
				if (loop) {
					// iterate until we find an unassigned clone candidate
					for (let l = k; l < this.clones.length; l += this.items.length) {
						assignable = this.clones[l];

						// check if clone is already assigned (e.g. a 2x2 slider shows images #1, #2, #3 and #1)
						if (assignable && !assignable.parentNode) {
							break;  // a good candidate
						}
					}
				}
			} else {
				// leave slot empty unless wrap-around is enabled or slot in range of available item count
				if (loop || this._inRange(n)) {
					assignable = item;
				}
			}

			let targetItem = target[i*cols + j];

			// remove existing caption
			let captionHolder = targetItem.caption;
			if (captionHolder.parentNode) {
				captionHolder.parentNode.removeChild(captionHolder);
			}

			// assign new element to slot
			if (assignable) {
				let contentHolder = targetItem.holder;
				contentHolder.appendChild(assignable);

				// update caption
				let caption = this.captions[k];
				captionHolder.innerHTML = caption || '';
				if (caption) {
					let position = /** @type {SlidePlusPosition} */ (this.options['captions']);
					let host = SlidePlusPosition.Top === position || SlidePlusPosition.Bottom === position ? contentHolder.firstChild : contentHolder.parentNode;
					host.appendChild(captionHolder);
				}
			}
		}
	}
};
SlidePlusSlider.prototype._layout = function () {
	// stop any pending animations and reset animation state
	this.currentGrid.style.removeProperty('animation-name');
	this.successorGrid.style.removeProperty('animation-name');
	this.successorGrid.classList.add('slideplus-hidden');

	// remove all items from their current position
	removeElementsFromDOM(this.items);
	removeElementsFromDOM(this.clones);

	// arrange currently visible items in the viewport window (to be moved out on navigation)
	this._arrange(this.currentItems, this.current);

	const rows = /** @type {number} */ (this.options['rows']);
	const cols = /** @type {number} */ (this.options['cols']);
	const loop = /** @type {boolean} */ (this.options['loop']);
	const current = this.current;
	let start = current - rows*cols;
	let end = current + 2*rows*cols;
	if (!loop) {
		start = Math.max(0, start);  // cap at first image
		end = Math.min(this.items.length, end);  // cap at last image
	}
	if (this.preloaders) {
		for (let k = start; k < end; ++k) {
			this.preloaders[this._at(k)].load();
		}
	}

	this._restartTimer();
};
/**
* Moves the slider to the next set of elements.
* To be used when navigating to a neighboring set of elements.
* @param {number} direction 1 to more forward, -1 to move backward.
* @param {string} horizontalDirection Assuming horizontal orientation, the direction towards which the slider moves.
* @param {string} verticalDirection Assuming vertical orientation, the direction towards which the slider moves.
*/
SlidePlusSlider.prototype._advance = function (direction, horizontalDirection, verticalDirection) {
	if (!this.successorGrid.classList.contains('slideplus-hidden')) {
		return;  // animation is in progress, wait until finished
	}

	this._cancelTimer();

	const loop = /** @type {boolean} */ (this.options['loop']);
	const transition = /** @type {SlidePlusTransition} */ (this.options['transition']);

	const targetIndex = this.current + direction * this._getOffset();
	if (!loop && !this._inRange(targetIndex)) {
		return;
	}

	if (transition === SlidePlusTransition.Fade) {
		const len = this.items.length;
		this._jump((targetIndex + len) % len);
		return;
	}

	const rows = /** @type {number} */ (this.options['rows']);
	const cols = /** @type {number} */ (this.options['cols']);
	const orientation = /** @type {SlidePlusOrientation} */ (this.options['orientation']);
	const step = /** @type {SlidePlusStep} */ (this.options['step']);

	let moveDirection = '', stationaryDirection = '';
	/**
	* The reciprocal of the fraction by which the slider advances (1 for the entire viewport).
	* @type {number}
	*/
	let fraction = 0;
	if (SlidePlusOrientation.Horizontal === orientation) {  // moves from right to left, or left to right
		if (SlidePlusStep.Single === step) {  // advances by a single column
			fraction = cols;
		} else {
			fraction = 1;
		}
		moveDirection = horizontalDirection;
		stationaryDirection = verticalDirection;
	} else if (SlidePlusOrientation.Vertical === orientation) {  // moves upwards or downwards
		if (SlidePlusStep.Single === step) {  // advances by a single row
			fraction = rows;
		} else {
			fraction = 1;
		}
		moveDirection = verticalDirection;
		stationaryDirection = horizontalDirection;
	}

	// arrange items in the viewport that moves in
	this._arrange(this.successorItems, this.current + direction * rows * cols);

	// reset position
	resetPosition(this.successorGrid);

	// initiate animation sequence
	const timing = /** @type {SlidePlusTiming} */ (this.options['timing']);
	const animation = 'slideplus-push-' + getProgressionForTiming(timing) + '-' + moveDirection + '-' + fraction;
	this.currentGrid.style.setProperty('animation-name', animation);
	this.successorGrid.style.setProperty('animation-name', animation);
	this.successorGrid.style[moveDirection] = '100%';
	this.successorGrid.style[stationaryDirection] = '0';
	this.successorGrid.classList.remove('slideplus-hidden');

	// make sure arranging layout works with new starting offset
	this.current = this._at(targetIndex);

	// update visibility for navigation buttons
	this._updateNavigationControls();
};
/**
* Switches the slider to a different set of elements.
* To be used when navigating to an arbitrary (not necessarily neighboring) set of elements.
* @param {number} index The zero-based element index to jump to.
*/
SlidePlusSlider.prototype._jump = function (index) {
	if (index == this.current) {
		return;  // nowhere to jump, already at the desired index
	}

	if (!this.successorGrid.classList.contains('slideplus-hidden')) {
		return;  // animation is in progress, wait until finished
	}

	this._cancelTimer();

	this._arrange(this.successorItems, index);

	// reset position
	resetPosition(this.successorGrid);
	this.successorGrid.style.top = '0';
	this.successorGrid.style.left = '0';

	this.currentGrid.style['animationName'] = 'slideplus-fade-out';
	this.successorGrid.style['animationName'] = 'slideplus-fade-in';
	this.successorGrid.classList.remove('slideplus-hidden');

	this.current = index;

	// update visibility for navigation buttons
	this._updateNavigationControls();
};
SlidePlusSlider.prototype.first = function () {
	this._jump(0);
};
SlidePlusSlider.prototype.previous = function () {
	const ltr = /** @type {SlidePlusWritingSystem} */ (this.options['dir']) == SlidePlusWritingSystem.LeftToRight;
	this._advance(-1, ltr ? 'right' : 'left', 'bottom');
};
SlidePlusSlider.prototype.next = function () {
	const ltr = /** @type {SlidePlusWritingSystem} */ (this.options['dir']) == SlidePlusWritingSystem.LeftToRight;
	this._advance(1, ltr ? 'left' : 'right', 'top');
};
SlidePlusSlider.prototype.last = function () {
	const offset = this._getOffset();
	const len = this.items.length;
	const mod = len % offset;
	const index = len - (mod != 0 ? mod : offset);  // check for remainder to avoid a blank page (index to position past end)
	this._jump(index);
};

SlidePlusSlider.prototype['first'] = SlidePlusSlider.prototype.first;
SlidePlusSlider.prototype['previous'] = SlidePlusSlider.prototype.previous;
SlidePlusSlider.prototype['next'] = SlidePlusSlider.prototype.next;
SlidePlusSlider.prototype['last'] = SlidePlusSlider.prototype.last;

SlidePlusSlider.prototype._startTimer = function () {
	if (!this.running) {
		/** @type {boolean} */
		this.running = true;
		this._restartTimer();
	}
}
SlidePlusSlider.prototype._stopTimer = function () {
	if (this.running) {
		this.running = false;
		this._cancelTimer();
	}
}
SlidePlusSlider.prototype._restartTimer = function () {
	let self = this;

	if (this.running && !this.timeout) {  // do not restart timer unless slideshow mode is active
		const delay = /** @type {number} */ (this.options['delay']);
		if (delay > 0) {
			/** @type {?number} */
			this.timeout = window.setInterval(function () {
				let rect = self.currentGrid.getBoundingClientRect();
				for (let i = 0; i <= 2; ++i) {  // check horizontally leftmost, center and rightmost point
					for (let j = 0; j <= 2; ++j) {  // check vertically topmost, center and bottommost point
						// check if container is visible and not covered by another element (e.g. a pop-up window)
						let elem = document.elementFromPoint(rect.left + i * rect.width / 2, rect.top + j * rect.height / 2);
						if (self.gallery.contains(elem)) {  // check self and all descendants
							self.next();
						}
					}
				}
			}, delay);
		}
	}
}
SlidePlusSlider.prototype._cancelTimer = function () {
	if (this.timeout) {
		window.clearInterval(this.timeout);
		this.timeout = null;
	}
}

/**
* Automatically discovers static image sliders wrapped in an HTML <noscript> element and transforms them into a rotating gallery.
*
* Example HTML source code:
* <noscript class="slideplus">
* <ul>
* <li><a href="images/example1.jpg"><img width="150" height="100" alt="First sample image" src="thumbs/example1.jpg" /></a></li>
* <li><img width="150" height="100" alt="Second sample image" src="thumbs/example2.jpg" /></li>
* </ul>
* </noscript>
*
* @param {SlidePlusOptions=} options
* @param {function(!Element=):string=} titleFn
*/
SlidePlusSlider['discover'] = function (options, titleFn) {
	// lists, possibly wrapped in <noscript>
	[].forEach.call(/** @type {!IArrayLike<!HTMLElement>} */ (document.querySelectorAll('ul.slideplus, noscript.slideplus')), function (/** @type {!HTMLElement} */ item) {
		new SlidePlusSlider(item, options, titleFn);
	});
};

window['SlidePlusSlider'] = SlidePlusSlider;
window['Preloader'] = Preloader;
