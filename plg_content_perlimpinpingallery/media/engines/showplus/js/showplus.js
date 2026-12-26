/**@license
* @file
* @brief     showplusx: a performance-optimized slideshow engine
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
* showplusx: a performance-optimized slideshow engine
* Copyright 2009-2017 Levente Hunyadi
*
* showplusx is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* showplusx is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with showplusx.  If not, see <https://www.gnu.org/licenses/>.
*/

'use strict';

/** @enum {string} */
const ShowPlusXOrder = {
    /** The same order as specified. */
    NORMAL: 'normal',
    /** The opposite order than specified. */
    REVERSE: 'reverse',
    /** The next item is always chosen randomly. */
    RANDOM: 'random'
};

/** @enum {string} */
const ShowPlusXPosition = {
    /** Not visible. */
    NONE: 'hidden',
    /** Position at the top of the container. */
    TOP: 'top',
    /** Position at the bottom of the container. */
    BOTTOM: 'bottom',
    /** Position at the start of the reading order (i.e. left for LTR, right for RTL languages). */
    START: 'start',
    /** Position at the end of the reading order (i.e. right for LTR, left for RTL languages). */
    END: 'end'
};

/**
* Attributes for an item.
* The object has the following properties:
* + src: URL pointing to the image to display (either relative or absolute).
* + caption: Caption position within slideshow view-port ('top'|'bottom').
* + title: Caption text associated with the image. May contain HTML tags.
* + href: URL or URL fragment that the item points to.
* + target: Specifies where to display the linked URL (e.g. '_self' or '_blank').
*
* @typedef {{
*     src: string,
*     thumbsrc: string,
*     caption: !ShowPlusXPosition,
*     title: string,
*     href: string,
*     target: string
* }}
*/
const ShowPlusXItemProperties = {
    'src': '',
    'thumbsrc': '',
    'caption': ShowPlusXPosition.NONE,
    'title': '',
    'href': '',
    'target': '_blank'
};

/**
* @param {!Object<string,!Array<string>>} styles
* @return {!Array<string>}
*/
function getAnimationStyleArray(styles) {
    let styleArray = [];
    Object.keys(styles).forEach(function (style) {
        let variants = styles[style];
        variants.forEach(function (variant) {
            styleArray.push(style + '-' + variant);
        });
    });
    return styleArray;
}

/**
* @const
* @type {!Object<string,!Array<string>>}
*/
const animationStyles = {
    'fade':['fade'],
    'fold':['left','right'],
    'push':['left','right','top','bottom'],
    'scan':['left','right','up','down'],
    'circle':['circle'],
    'kenburns':['topleft','topright','bottomright','bottomleft'],
};
/**
* @const
* @type {!Array<string>}
*/
const animationStyleArray = getAnimationStyleArray(animationStyles);

/**
* Options for the slideshow.
* The object has the following properties:
* + items: The list of items that comprise the slideshow.
* + effects: The list of transition animation effects to choose from.
* + defaults: Default attributes for items.
* + dir: Text directionality (ltr|rtl).
*
* @typedef {{
*     items: !Array<!ShowPlusXItemProperties>,
*     order: !ShowPlusXOrder,
*     effects: !Array<string>,
*     defaults: !ShowPlusXItemProperties,
*     dir: string
* }}
*/
const ShowPlusXOptions = {
    'items': [],
    'order': ShowPlusXOrder.NORMAL,
    'effects': animationStyleArray,
    'defaults': ShowPlusXItemProperties,
    'navigation': ShowPlusXPosition.NONE,
    'dir': 'ltr'
};

/**
* Returns a random integer between min (inclusive) and max (inclusive).
* The integers returned are uniformly distributed.
*
* @param {number} min The smallest possible integer value returned (inclusive).
* @param {number} max The greatest possible integer value returned (inclusive).
* @return {number}
*/
function getRandomInt(min, max) {
    // use Math.floor(), not Math.round(), the latter would give a non-uniform distribution
    return Math.floor(Math.random() * (max - min + 1)) + min;
}

/**
* Returns a random integer in a range not including a specified integer.
* The integers returned are uniformly distributed.
*
* @param {number} min The smallest possible integer value returned (inclusive).
* @param {number} max The greatest possible integer value returned (inclusive).
* @param {number} excl The integer value never to be returned.
* @return {number}
*/
function getRandomIntExcluding(min, max, excl) {
    const r = getRandomInt(min, max - 1);
    return (r >= excl) ? r + 1 : r;
}

/**
* Sets all undefined properties on an object using a reference object.
* @param {Object|null|undefined} obj
* @param {!Object} ref
* @return {!Object}
*/
function applyDefaults(obj, ref) {
    /** @type {!Object} */
    let extended = obj || {};
    for (const prop in JSON.parse(JSON.stringify(ref))) {  // use JSON functions to clone object
        extended[prop] = /** @type {*} */ (extended[prop]) || /** @type {*} */ (ref[prop]);
    }
    return extended;
}

/**
* Returns the index of the specified node in the collection of its sibling nodes.
* @param {Element} node
* @return {number}
*/
function getElementIndex(node) {
    return Array.prototype.indexOf.call(node.parentNode.childNodes, node);
}

/**
* @param {!Element} elem
* @param {boolean} visible
*/
function toggleVisibility(elem, visible) {
    let classList = elem.classList;
    if (visible) {
        classList.remove('showplusx-hidden');
    } else {
        classList.add('showplusx-hidden');
    }
}

/**
* @param {!Element} elem
* @param {!Array<string>} enableAnimationClasses
* @param {!Array<string>} disableAnimationClasses
*/
function toggleAnimation(elem, enableAnimationClasses, disableAnimationClasses) {
    let classList = elem.classList;
    disableAnimationClasses.forEach(function (item) {
        classList.remove('showplusx-animation-' + item);
    });
    enableAnimationClasses.forEach(function (item) {
        classList.add('showplusx-animation-' + item);
    });
}

/** @constructor */
function ShowPlusXCacheEntry() { }
/** @type {?string} */
ShowPlusXCacheEntry.prototype.url = null;
/** @type {number} */
ShowPlusXCacheEntry.prototype.width = 0;
/** @type {number} */
ShowPlusXCacheEntry.prototype.height = 0;

/**
* @constructor
* @param {Element} parent The container element in which to inject the slideshow.
* @param {ShowPlusXOptions=} options Settings that customize the appearance and behavior of the slideshow.
*/
function ShowPlusXSlideshow(parent, options) {
    this.options = /** @type {!ShowPlusXOptions} */ (applyDefaults(options, ShowPlusXOptions));
    this.options['defaults'] = /** @type {!ShowPlusXItemProperties} */ (applyDefaults(this.options['defaults'], ShowPlusXItemProperties));

    let self = this;
    /**
    * @dict
    * @type {!Object<string,ShowPlusXCacheEntry>}
    */
    this.cache = {};
    /** @type {number} */
    this.current = 0;

    let container = document.createElement('div');
    container.classList.add('showplusx-slideshow');
    container.dir = this.options['dir'];
    /** @type {Element} */
    this.container = container;

    let viewport = document.createElement('div');
    viewport.classList.add('showplusx-viewport');
    this.viewport = viewport;

    // captions
    let caption = document.createElement('div');
    caption.classList.add('showplusx-caption');
    caption.addEventListener('animationend', function (event) {
        toggleAnimation(caption, [], ['in']);
    });
    /** @type {Element} */
    this.caption = caption;

    // quick-access navigation
    /** @type {Element} */
    let navigation = document.createElement('div');
    navigation.classList.add('showplusx-navigation');
    navigation.classList.add('showplusx-' + /** @type {string} */ (this.options['navigation']));

    let items = /** @type {!Array<!ShowPlusXItemProperties>} */ (this.options['items']);
    const itemcount = items.length;
    if (itemcount > 0) {
        items.forEach(function (item, index) {
            let elem = document.createElement('a');
            let classList = elem.classList;
            classList.add('showplusx-item');
            classList.add('showplusx-hidden');
            elem.addEventListener('animationend', function (event) {
                elem.style.removeProperty('background-position');
                if (classList.contains('showplusx-animation-in')) {
                    toggleAnimation(elem, ['show'], ['in']);
                } else if (classList.contains('showplusx-animation-show')) {
                    toggleAnimation(elem, ['out'], ['show']);
                    elem.style.setProperty('background-position', window.getComputedStyle(elem).getPropertyValue('background-position'));
                    toggleVisibility(caption, false);

                    // check if the item for which the display animation has ended is the current item;
                    // if so, advance to the next item
                    if (classList.contains('showplusx-current')) {
                        switch (self.options['order']) {
                            case ShowPlusXOrder.NORMAL:
                                self.next();
                                break;
                            case ShowPlusXOrder.REVERSE:
                                self.previous();
                                break;
                            case ShowPlusXOrder.RANDOM:
                                self.display(getRandomIntExcluding(0, itemcount - 1, index));
                                break;
                        }
                    }
                } else if (classList.contains('showplusx-animation-out')) {
                    toggleAnimation(elem, [], ['out']);
                    toggleVisibility(elem, false);
                }
            }, false);
            viewport.appendChild(elem);

            let navelem = document.createElement('span');
            let url = item['thumbsrc'] || item['src'];
            navelem.style.backgroundImage = 'url("' + url.replace(/[\n\r\f]/g, '').replace(/(["\\])/g, '\\$1') + '")';
            navelem.addEventListener('click', function (event) {
                self.display(index);
            }, false);
            navigation.appendChild(navelem);
        });
        this.first();
    }
    container.appendChild(viewport);

    // previous and next navigation arrows
    let previous = document.createElement('div');
    previous.classList.add('showplusx-previous');
    previous.addEventListener('click', function (event) {
        self.previous();
    }, false);

    let next = document.createElement('div');
    next.classList.add('showplusx-next');
    next.addEventListener('click', function (event) {
        self.next();
    }, false);

    container.appendChild(previous);
    container.appendChild(next);

    container.appendChild(caption);
    container.appendChild(navigation);

    parent.appendChild(container);
}
window['ShowPlusXSlideshow'] = ShowPlusXSlideshow;
ShowPlusXSlideshow.prototype.destroy = function () {
    let container = this.container;
    container.parentNode.removeChild(container);
    this.container = null;
}
ShowPlusXSlideshow.prototype['destroy'] = ShowPlusXSlideshow.prototype.destroy;
/**
* @return {number}
*/
ShowPlusXSlideshow.prototype.getPrevious = function () {
    let items = /** @type {!Array<!ShowPlusXItemProperties>} */ (this.options['items']);
    let upcoming = this.current - 1;
    if (upcoming < 0) {
        upcoming = items.length - 1;
    }
    return upcoming;
};
/**
* @return {number}
*/
ShowPlusXSlideshow.prototype.getNext = function () {
    let items = /** @type {!Array<!ShowPlusXItemProperties>} */ (this.options['items']);
    let upcoming = this.current + 1;
    if (upcoming >= items.length) {
        upcoming = 0;
    }
    return upcoming;
};
ShowPlusXSlideshow.prototype.first = function () {
    this.display(0);
};
ShowPlusXSlideshow.prototype['first'] = ShowPlusXSlideshow.prototype.first;
ShowPlusXSlideshow.prototype.previous = function () {
    this.display(this.getPrevious());
};
ShowPlusXSlideshow.prototype['previous'] = ShowPlusXSlideshow.prototype.previous;
ShowPlusXSlideshow.prototype.next = function () {
    this.display(this.getNext());
};
ShowPlusXSlideshow.prototype['next'] = ShowPlusXSlideshow.prototype.next;
/**
* @param {number} index
*/
ShowPlusXSlideshow.prototype.display = function (index) {
    // prevent the slideshow from automatically advancing at the end of the animation sequence
    this.viewport.children[this.current].classList.remove('showplusx-current');

    // make sure the image has been loaded before we attempt to display it
    this.load(index, this.show.bind(this, index));
};
ShowPlusXSlideshow.prototype['display'] = ShowPlusXSlideshow.prototype.display;
/**
* @param {number} index
*/
ShowPlusXSlideshow.prototype.show = function (index) {
    // pre-fetch neighboring images
    this.load(this.getPrevious());  // pre-fetch next image
    this.load(this.getNext());  // pre-fetch next image

    let classList = this.viewport.classList;

    /**
    * @param {string} effect
    * @param {boolean} toggle
    */
    function toggleEffect(effect, toggle) {
        const category = effect.substr(0, effect.indexOf('-'));
        if (toggle) {
            if (category) {
                classList.add('showplusx-' + category);  // general animation theme, e.g. "kenburns"
            }
            classList.add('showplusx-' + effect);  // specific animation style, e.g. "kenburns-topleft"
        } else {
            if (category) {
                classList.remove('showplusx-' + category);  // general animation theme, e.g. "kenburns"
            }
            classList.remove('showplusx-' + effect);  // specific animation style, e.g. "kenburns-topleft"
        }
    }

    // remove all animation effect styles and variants previously applied to the element
    const effects = /** @type {!Array<string>} */ (this.options['effects']);
    effects.forEach(function (effect) {
        toggleEffect(effect, false);
    });

    // add desired animation style and variant
    const effect = effects[getRandomInt(0, effects.length - 1)];
    if (effect) {
        toggleEffect(effect, true);
    }

    // update image
    let children = this.viewport.children;
    let active = /** @type {!HTMLAnchorElement} */ (children[index]);
    let item = /** @type {!ShowPlusXItemProperties} */ (applyDefaults(this.options['items'][index], this.options['defaults']));
    const url = this.cache[item['src']].url;
    if (item['href']) {
        active.href = item['href'];
    } else {
        active.removeAttribute('href');
    }
    if (item['target']) {
        active.target = item['target'];
    } else {
        active.removeAttribute('target');
    }
    active.style.setProperty('background-image', 'url("' + url + '")');

    let caption = this.caption;
    caption.innerHTML = item['title'];
    caption.classList.remove('showplusx-caption-' + ShowPlusXPosition.TOP);
    caption.classList.remove('showplusx-caption-' + ShowPlusXPosition.BOTTOM);
    caption.classList.add('showplusx-caption-' + /** @type {string} */ (item['caption']));

    // interrupt previously unfinished animations
    for (let k = 0; k < children.length; ++k) {
        if (k != index && k != this.current) {
            let inactive = /** @type {!HTMLAnchorElement} */ (children[k]);
            toggleVisibility(inactive, false);
        }
    }

    // activate automatic advancing when slideshow animation sequence ends
    this.current = index;
    active.classList.add('showplusx-current');

    // kick off animation
    toggleAnimation(active, ['in'], ['out','show']);
    toggleAnimation(caption, ['in'], []);
    toggleVisibility(active, true);
    toggleVisibility(caption, true);
};
/**
* @param {number} index
* @param {function(ShowPlusXCacheEntry)=} callback
*/
ShowPlusXSlideshow.prototype.load = function (index, callback) {
    let handler = callback || new Function();
    const src = /** @type {string} */ (this.options['items'][index]['src']);
    if (this.cache.hasOwnProperty(src)) {  // look up using possibly relative URL
        handler(this.cache[src]);
    } else {
        let self = this;
        let data = new ShowPlusXCacheEntry();

        let image = /** @type {!HTMLImageElement} */ (document.createElement('img'));
        image.addEventListener('load', function (event) {
            // window.setTimeout(function () {
            data.url = image.src;  // fully expanded URL
            data.width = image.width;  // natural width
            data.height = image.height;  // natural height
            self.cache[src] = data;  // save using possibly relative URL
            handler(data);
            // }, 3000);
        }, false);
        image.addEventListener('error', function (event) {
            self.cache[src] = data;  // save on error to avoid fetching missing images repeatedly
            handler(data);
        }, false);
        image.src = src;
    }
};

/* Perlimpinpin Gallery 1.55.0: keyboard and swipe control, and accessible names for the slideshow controls. */
(function () {
    'use strict';
    var Original = window['ShowPlusXSlideshow'];
    if (!Original || Original.sigplusAccessible) { return; }

    /** Minimal horizontal distance [px] of a swipe. */
    var SWIPE_DISTANCE = 50;

    function makeButton(elem, label, action) {
        elem.setAttribute('role', 'button');
        elem.setAttribute('tabindex', '0');
        if (label) { elem.setAttribute('aria-label', label); }
        elem.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
                event.preventDefault();
                event.stopPropagation();
                action();
            }
        }, false);
    }

    function enhance(slideshow, parent, options) {
        // only public members of the slideshow are used: the minified file renames the others
        var container = parent && parent.lastElementChild;
        if (!container || !container.classList || !container.classList.contains('showplusx-slideshow')) { return; }
        var viewport = container.querySelector('.showplusx-viewport');
        if (!viewport) { return; }
        var labels = (options && options['labels']) || {};
        var rtl = container.dir === 'rtl';
        var count = (options && options['items'] && options['items'].length) || 0;

        container.setAttribute('tabindex', '0');
        container.setAttribute('role', 'region');
        container.setAttribute('aria-roledescription', 'carousel');

        // pause (WCAG 2.2.2): the slideshow stops while the pointer is over it or the keyboard focus is in it, and does not advance by itself
        // when the system asks for reduced motion (the visitor then browses with the arrows, the thumbnails, the keyboard or a swipe)
        var hoverPause = false, focusPause = false;
        function updatePause() {
            container.classList.toggle('showplusx-paused', hoverPause || focusPause || (reduced !== null && reduced.matches));
        }
        var reduced = (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)')) || null;
        container.classList.toggle('showplusx-reduced', reduced !== null && reduced.matches);
        if (reduced !== null) {
            var onReducedChange = function () {
                container.classList.toggle('showplusx-reduced', reduced.matches);
                updatePause();
            };
            if (reduced.addEventListener) { reduced.addEventListener('change', onReducedChange); }
            else if (reduced.addListener) { reduced.addListener(onReducedChange); }
        }
        // the pointer of a mouse or a pen pauses; a finger does not ("hover" would stay after a tap). The type of the pointer is read from the
        // event itself: the "(hover: hover)" media query is false on many laptops with a touch screen, where the mouse then paused nothing.
        if (window.PointerEvent) {
            container.addEventListener('pointerenter', function (event) {
                if (event.pointerType === 'mouse' || event.pointerType === 'pen') { hoverPause = true; updatePause(); }
            }, false);
            container.addEventListener('pointerleave', function () { hoverPause = false; updatePause(); }, false);
            container.addEventListener('pointercancel', function () { hoverPause = false; updatePause(); }, false);
        } else {
            container.addEventListener('mouseenter', function () { hoverPause = true; updatePause(); }, false);
            container.addEventListener('mouseleave', function () { hoverPause = false; updatePause(); }, false);
        }
        container.addEventListener('focusin', function (event) {
            var visible = true;  // a click gives the focus too: only the focus reached with the keyboard pauses
            try { visible = event.target.matches(':focus-visible'); } catch (e) { visible = true; }
            if (visible) { focusPause = true; updatePause(); }
        }, false);
        container.addEventListener('focusout', function (event) {
            if (!event.relatedTarget || !container.contains(event.relatedTarget)) { focusPause = false; updatePause(); }
        }, false);
        updatePause();

        // arrows
        var previous = container.querySelector('.showplusx-previous');
        var next = container.querySelector('.showplusx-next');
        if (previous) { makeButton(previous, labels['previous'] || 'Previous', function () { slideshow.previous(); }); }
        if (next) { makeButton(next, labels['next'] || 'Next', function () { slideshow.next(); }); }

        // quick-access thumbnails
        var thumbs = container.querySelectorAll('.showplusx-navigation > span');
        Array.prototype.forEach.call(thumbs, function (thumb, index) {
            makeButton(thumb, (index + 1) + ' / ' + count, function () { slideshow.display(index); });
        });

        // keyboard, while the slideshow (or one of its controls) has the focus
        function onKey(event, fromPage) {
            if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) { return; }
            var key = event.key;
            if (key === 'ArrowLeft' || key === 'Left') {
                rtl ? slideshow.next() : slideshow.previous();
            } else if (key === 'ArrowRight' || key === 'Right') {
                rtl ? slideshow.previous() : slideshow.next();
            } else if (key === 'Home') {
                slideshow.display(0);
            } else if (key === 'End') {
                if (count > 0) { slideshow.display(count - 1); }
            } else if ((key === 'Enter' || key === ' ' || key === 'Spacebar') && (event.target === container || (fromPage && key === 'Enter'))) {
                var current = viewport.querySelector('.showplusx-current') || viewport.querySelector('.showplusx-item:not(.showplusx-hidden)');  // same action as a click on the image
                if (current) { current.click(); }
            } else {
                return;
            }
            event.preventDefault();
        }
        container.addEventListener('keydown', function (event) { onKey(event, false); }, false);

        // keyboard from the page itself, without having to reach the slideshow with Tab: the keys act on the first slideshow that is mostly on
        // screen, as long as the focus is on the page and not in a field, a link, a button or a pop-up
        window.__sigplusShowplusKeys = window.__sigplusShowplusKeys || [];
        window.__sigplusShowplusKeys.push({container: container, handler: onKey});
        if (!window.__sigplusShowplusKeysBound) {
            window.__sigplusShowplusKeysBound = true;
            document.addEventListener('keydown', function (event) {
                var t = event.target;
                if (t !== document.body && t !== document.documentElement) { return; }
                var list = window.__sigplusShowplusKeys, i, rect, h, seen;
                for (i = 0; i < list.length; i++) {
                    if (!document.body.contains(list[i].container)) { continue; }
                    rect = list[i].container.getBoundingClientRect();
                    h = window.innerHeight || document.documentElement.clientHeight;
                    seen = Math.min(rect.bottom, h) - Math.max(rect.top, 0);
                    if (rect.height > 0 && seen >= rect.height / 2) { list[i].handler(event, true); return; }
                }
            }, false);
        }

        // swipe
        var startX = 0, startY = 0, tracking = false;
        viewport.style.touchAction = 'pan-y pinch-zoom';
        viewport.addEventListener('touchstart', function (event) {
            if (event.touches.length !== 1) { tracking = false; return; }
            startX = event.touches[0].clientX;
            startY = event.touches[0].clientY;
            tracking = true;
        }, { passive: true });
        viewport.addEventListener('touchend', function (event) {
            if (!tracking || !event.changedTouches.length) { return; }
            tracking = false;
            var dx = event.changedTouches[0].clientX - startX;
            var dy = event.changedTouches[0].clientY - startY;
            if (Math.abs(dx) >= SWIPE_DISTANCE && Math.abs(dx) > 2 * Math.abs(dy)) {
                if (dx < 0) { rtl ? slideshow.previous() : slideshow.next(); }  // finger moves to the left: next
                else { rtl ? slideshow.next() : slideshow.previous(); }
                if (event.cancelable) { event.preventDefault(); }  // no click on the image after a swipe
            }
        }, { passive: false });
        viewport.addEventListener('touchcancel', function () { tracking = false; }, { passive: true });
    }

    function ShowPlusXSlideshowAccessible(parent, options) {
        if (options && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            options['effects'] = [];  // reduced motion: no sliding, folding or zooming effect
        }
        var slideshow = new Original(parent, options);
        enhance(slideshow, parent, options);
        return slideshow;
    }
    ShowPlusXSlideshowAccessible.prototype = Original.prototype;
    ShowPlusXSlideshowAccessible.sigplusAccessible = true;
    window['ShowPlusXSlideshow'] = ShowPlusXSlideshowAccessible;
})();
