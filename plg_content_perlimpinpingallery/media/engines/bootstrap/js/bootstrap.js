/**@license
* @file
* @brief     Bootstrap integration for sigplus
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

'use strict';

window.sigplus = window.sigplus || {};
window.sigplus.bootstrap = window.sigplus.bootstrap || {};
window.sigplus.bootstrap.initialize = function (labels) {
	labels = labels || {};
	var $ = jQuery;

	// append Bootstrap dialog box HTML
	var dialog = $(''
		+   '<div id="sigplus-bootstrap" class="modal fade hide" tabindex="-1" role="dialog" aria-hidden="true">'
		+     '<div class="modal-dialog modal-dialog-centered modal-fullscreen-xl-down">'
		+       '<div class="modal-content">'
		+         '<div class="modal-header">'
		+           '<h5 class="modal-title">sigplus</h5>'
		+           '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-hidden="true"></button>'
		+         '</div>'
		+         '<div class="modal-body" style="max-height:none;"><img /></div>'
		+         '<div class="modal-footer">'
		+           '<button class="btn previous" aria-hidden="true">'+ (labels.previous || 'Previous') +'</button>'
		+           '<button class="btn next" aria-hidden="true">'+ (labels.next || 'Next') +'</button>'
		+           '<button class="btn btn-primary" data-bs-dismiss="modal" aria-hidden="true">'+ (labels.close || 'Close') +'</button>'
		+         '</div>'
		+       '</div>'
		+     '</div>'
		+   '</div>'
	).appendTo('body');
	var image = $('.modal-body > img', dialog);
	var title = $('.modal-title', dialog);
	var btnPrevious = $('.btn.previous', dialog);
	var btnNext = $('.btn.next', dialog);
	var activeSet;  // the set of elements that can be navigated in the dialog
	var activeItem;  // the image currently displayed in the dialog, always a member of the element set

	function update(item) {
		activeItem = item;
		image.attr('src', activeItem.attr('href'));  // set image
		title.html($('img', activeItem).attr('alt') || '&nbsp;');  // set image caption
	}

	function navigate(offset) {
		var index = activeSet.index(activeItem) + offset;
		var size = activeSet.length;
		index = (index + size) % size;  // normalize to interval [0;size)
		update(activeSet.eq(index));
	}

	btnPrevious.click(function () {
		navigate(-1);
	});
	btnNext.click(function () {
		navigate(1);
	});

	window.sigplus.bootstrap.show = function (set, item) {
		activeSet = set;
		update(item);
		btnPrevious.toggleClass('sigplus-hidden', set.length < 2);
		btnNext.toggleClass('sigplus-hidden', set.length < 2);
		dialog.modal('show');  // initialize and show modal box
	}
};
