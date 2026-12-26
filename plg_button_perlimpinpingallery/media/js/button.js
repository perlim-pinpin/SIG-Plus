/**@license
* @file
* @brief     sigplus editor button
* @package   Perlimpinpin Gallery (plg_editors-xtd_perlimpinpingallery)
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

if (!Element.prototype.matches) {
	Element.prototype.matches =
		Element.prototype.msMatchesSelector ||
		Element.prototype.webkitMatchesSelector;
}

function getJoomlaEditorInstance(editor) {
	let joomla = window.parent['Joomla'];
	if (joomla) {
		let editors = joomla['editors'];
		if (editors) {
			let instances = editors['instances'];
			if (instances && instances.hasOwnProperty(editor)) {
				return instances[editor];
			}
		}
	}
}

/**
* Inserts a sigplus activation tag into the Joomla content editor.
* @param {string} editor The identifier of the Joomla editor.
* @param {string} tag The activation tag (as a string).
* @param {string} parameters The list of parameters as key/value pairs.
*/
function insertTag(editor, tag, parameters) {
	let text = '{' + tag + parameters + '}my-folder{/' + tag + '}';  // spellchecker: disable-line
	let parent = window.parent;

	// use new API if editor supports it
	let instance = getJoomlaEditorInstance(editor);
	if (instance) {
		instance['replaceSelection'](text);
	} else {
		let insertEditorText = /** @type {function(string,string)} */ (parent['jInsertEditorText']);
		insertEditorText(text, editor);
	}

	let closeModalDialog = /** @type {function()} */ (parent['jModalClose']);
	if (closeModalDialog) {  // Joomla 3.x
		closeModalDialog();
	} else {
		let frame = window.frameElement;
		let modal = frame && frame.closest('.modal');
		if (modal && typeof modal['close'] === 'function') {
			modal['close']();
		} else {
			throw new Error('Unable to close the sigplus editor dialog.');
		}
	}
};

/**
* Parses a query string into name/value pairs.
* @param {string} querystring A string of "name=value" pairs, separated by "&".
* @return {!Object<string>} An object where keys are parameter names, and value are parameter values.
*/
function fromQueryString(querystring) {
	let parameters = {};
	if (querystring.length > 1) {
		querystring.substr(1).split('&').forEach(function (keyvalue) {
			let index = keyvalue.indexOf('=');
			let key = index >= 0 ? keyvalue.substr(0, index) : keyvalue;
			let value = index >= 0 ? keyvalue.substr(index + 1) : '';
			parameters[decodeURIComponent(key)] = decodeURIComponent(value);
		});
	}
	return parameters;
}

document.addEventListener('DOMContentLoaded', function () {
	/**
	* Extracts the Joomla parameter name from a control.
	* @param {!HTMLInputElement|!HTMLSelectElement} ctrl
	* @return {string}
	*/
	function get_param_name(ctrl) {
		let name = ctrl.getAttribute('name');
		let matches = name.match(/^params\[(.*)\]$/);
		return matches ? matches[1] : name;
	}

	let form = document.getElementById('sigplus-settings-form');  // configuration settings form
	let listitems = [].slice.call(form.querySelectorAll('li'));

	// selectors to match all user controls (only controls with the "name" attribute correspond to real plug-in settings, others are auxiliary controls)
	let checkboxSelector = 'input[name][type=checkbox]';
	let radioSelector = 'input[name][type=radio]';
	let textSelector = 'input[name][type=text]';
	let numberSelector = 'input[name][type=number]';
	let listSelector = 'select[name]';
	let areaSelector = 'textarea';
	let ctrlSelector = [checkboxSelector, radioSelector, textSelector, numberSelector, listSelector, areaSelector].join();

	// initialize parameter values to those set on content plug-in configuration page
	let options = window.parent['sigplus'];
	if (options) {  // variable that holds configuration settings as JSON object with parameter names as keys
		[].forEach.call(form.querySelectorAll(ctrlSelector), function (elem) {  // enumerate form controls in order of appearance
			let ctrl = /** @type {!HTMLInputElement|!HTMLSelectElement} */ (elem);
			let name = get_param_name(ctrl);
			let value = options[name];
			if (value) {  // has a default value
				if (ctrl.matches(checkboxSelector)) {  // checkbox control
					ctrl.checked = !!value;
				} else if (ctrl.matches(radioSelector) && ctrl.value === '' + value) {  // related radio button (with value to assign matching button value)
					ctrl.checked = true;
				} else if (ctrl.matches([textSelector, numberSelector, listSelector, areaSelector].join())) {  // text and list controls
					ctrl.value = value;
				}
			}
		});
	}

	// bind event to make parameter value appear in generated activation code
	[].forEach.call(listitems, function (item) {
		// create marker control
		let updateBox = document.createElement('input');
		updateBox.setAttribute('type', 'checkbox');

		// check marker control when parameter value is to be edited
		[].forEach.call(item.querySelectorAll(ctrlSelector), function (elem) {
			elem.addEventListener('focus', function () {
				updateBox.checked = true;
			});
		});

		// insert marker control before parameter name label
		item.insertBefore(updateBox, item.firstChild);  // inject as first element

		// collapse the choices of the parameter: a click on the parameter name opens or closes them
		let isChoice = function (child) {
			return child.matches(ctrlSelector) || !!child.querySelector(ctrlSelector);
		};
		let choices = [].slice.call(item.children).filter(function (child) {
			return child !== updateBox && isChoice(child);
		});
		// the title is the parameter name: the first element that is neither the marker box nor a control (label, legend or any other tag)
		let title = [].slice.call(item.children).filter(function (child) {
			return child !== updateBox && !isChoice(child);
		})[0];
		if (title && choices.length > 0) {
			choices.forEach(function (child) {
				child.classList.add('sigplus-choice');
			});
			item.classList.add('sigplus-item', 'sigplus-closed');
			title.classList.add('sigplus-title');
			title.setAttribute('role', 'button');
			title.setAttribute('tabindex', '0');
			let toggle = function (event) {
				event.preventDefault();  // do not move focus to the control, which would tick the marker box
				item.classList.toggle('sigplus-closed');
			};
			title.addEventListener('click', toggle);
			title.addEventListener('keydown', function (event) {
				if (event.key === 'Enter' || event.key === ' ') {
					toggle(event);
				}
			});
			// show a tick next to the name of a parameter that will be inserted
			let mark = function () {
				item.classList.toggle('sigplus-set', updateBox.checked);
			};
			updateBox.addEventListener('change', mark);
			[].forEach.call(item.querySelectorAll(ctrlSelector), function (elem) {
				elem.addEventListener('focus', mark);
			});
		}
	});

	// selects all user controls but omits checkboxes and radio buttons that are not checked
	let checkedSelector = ':checked';
	let activeCtrlSelector = [checkboxSelector + checkedSelector, radioSelector + checkedSelector, textSelector, numberSelector, listSelector, areaSelector].join();

	// process parameters when form is submitted
	document.getElementById('sigplus-settings-submit').addEventListener('click', function () {
		let params = [];  // activation code to insert
		[].forEach.call(listitems, function (item) {
			let updateBox = /** @type {HTMLInputElement} */ (item.querySelector('input[type=checkbox]'));  // retrieve as first element
			let ctrl = /** @type {!HTMLInputElement|!HTMLSelectElement} */ (item.querySelector(activeCtrlSelector));  // first element with a form name (i.e. a control that corresponds to a real setting)
			if (ctrl && updateBox && updateBox.checked) {  // verify whether parameter value has changed
				let name = get_param_name(ctrl);
				let value = ctrl.value;
				if (value) {  // omit missing values
					if (/color$/.test(name) || !/^(0|[1-9]\d*)$/.test(value)) {  // quote color codes but not integer values
						value = '"' + value + '"';
					}
					params.push(name + '=' + value);
				}
			}
		});

		let paramText = params.length > 0 ? ' ' + params.join(' ') : '';

		// trigger event to request the activation tag to be inserted
		insertTag(fromQueryString(window.location.search)['editor'], options['tag_gallery'], paramText);
	});
});
