/**@license
* @file
* @brief     sigplus Image Gallery Plus settings export/import control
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

if (!Element.prototype.matches) {
	Element.prototype.matches = Element.prototype.msMatchesSelector || Element.prototype.webkitMatchesSelector;
}

if (!Element.prototype.closest) {
	Element.prototype.closest = function (s) {
		var el = this;
		var ancestor = this;
		if (!document.documentElement.contains(el)) {
			return null;
		}
		do {
			if (ancestor.matches(s)) {
				return ancestor;
			}
			ancestor = ancestor.parentElement;
		} while (ancestor !== null);
		return null;
	};
}

/**
* Exports the settings of the page as JSON text and restores them from such text.
* The import only fills in the fields of the page; the administrator still has to save them.
* No library is needed (it used to rely on jQuery, which Joomla 5 and 6 do not always load).
*/
function SettingsExporter(textarea, exportButton, importButton) {
	// get parent HTML form
	var form = textarea.closest('form');
	if (!form) {
		return;
	}

	// the text area is one line high and grows with its content, up to the maximum height set in its style
	function _fit() {
		textarea.style.height = 'auto';
		textarea.style.height = textarea.scrollHeight + 'px';
		textarea.style.overflowY = textarea.scrollHeight > textarea.clientHeight + 1 ? 'auto' : 'hidden';
	}
	textarea.addEventListener('input', _fit);
	_fit();

	// message area and localized texts, provided by the server in data attributes
	var status = document.getElementById(textarea.id + '-status');
	function _say(key, count, ok) {
		if (!status) {
			return;
		}
		var text = textarea.getAttribute('data-msg-' + key) || '';
		status.textContent = text.replace('%d', String(count));
		status.className = 'mt-2 alert ' + (ok ? 'alert-success' : 'alert-danger');
		status.style.display = text ? '' : 'none';
	}

	// settings have attribute "name" set to "jform[params][...]"  // spellchecker: disable-line
	function _getUserControlKey(elem) {
		var match = elem.name.match(/^jform\[params\]\[(\w+)\](\[\])?$/);  // spellchecker: disable-line
		return match ? match[1] : null;
	}

	// all fields that hold a setting; buttons, files, passwords, checkboxes and hidden fields are left out
	function _getUserControls() {
		var skip = ['button', 'submit', 'reset', 'file', 'image', 'password', 'checkbox', 'hidden'];
		return [].filter.call(form.querySelectorAll('input[name^="jform[params]"],select[name^="jform[params]"],textarea[name^="jform[params]"]'), function (elem) {  // spellchecker: disable-line
			return !elem.disabled && skip.indexOf(elem.type) < 0 && _getUserControlKey(elem) !== null;
		});
	}

	// lets Joomla (for instance the show/hide of dependent fields) notice a value change
	function _notify(elem) {
		elem.dispatchEvent(new Event('change', {bubbles: true}));
	}

	// register click event for export (save) function
	exportButton.addEventListener('click', function () {
		var settings = {};
		_getUserControls().forEach(function (elem) {
			var key = _getUserControlKey(elem);
			if (elem.type == 'radio') {
				if (elem.checked) {  // omit radio buttons that are not checked
					settings[key] = elem.value;
				}
			} else if (elem.tagName == 'SELECT' && elem.multiple) {
				settings[key] = [].filter.call(elem.options, function (option) {
					return option.selected;
				}).map(function (option) {
					return option.value;
				});
			} else {
				settings[key] = elem.value;
			}
		});

		// show generated JSON object string in text area, ready to be copied
		textarea.value = JSON.stringify(settings, null, 1);  // use line breaks for pretty output
		_fit();
		textarea.focus();
		textarea.select();
		_say('exported', Object.keys(settings).length, true);
	});

	// register click event for import (restore) function
	importButton.addEventListener('click', function () {
		if (textarea.value.replace(/\s+/g, '') === '') {
			_say('empty', 0, false);
			return;
		}

		// decode JSON object string into parameter object
		var params = null;
		try {
			params = JSON.parse(textarea.value);
		} catch (e) { }
		if (params === null || typeof params !== 'object' || Array.isArray(params)) {
			_say('invalid', 0, false);
			return;
		}

		var applied = {};
		_getUserControls().forEach(function (elem) {
			var key = _getUserControlKey(elem);
			if (!Object.prototype.hasOwnProperty.call(params, key)) {
				return;
			}
			var value = params[key];

			if (elem.type == 'radio') {
				// check radio button if its value matches the value stored in the parameter object
				if (String(elem.value) === String(value)) {
					if (!elem.checked) {
						elem.checked = true;
						_notify(elem);
					}
					applied[key] = true;
				}
			} else if (elem.tagName == 'SELECT' && elem.multiple) {
				var values = Array.isArray(value) ? value.map(String) : [String(value)];
				[].forEach.call(elem.options, function (option) {
					option.selected = values.indexOf(option.value) >= 0;
				});
				_notify(elem);
				applied[key] = true;
			} else if (elem.tagName == 'SELECT') {
				// skip a value that this list does not offer (for example a library missing on this server)
				var text = value === null ? '' : String(value);
				var offered = [].some.call(elem.options, function (option) {
					return option.value === text;
				});
				if (offered) {
					if (elem.value !== text) {
						elem.value = text;
						_notify(elem);
					}
					applied[key] = true;
				}
			} else {
				var text = value === null ? '' : String(value);
				if (elem.value !== text) {
					elem.value = text;
					_notify(elem);
				}
				applied[key] = true;
			}
		});

		_say('imported', Object.keys(applied).length, true);
	});
}
