/**@license
* @file
* @brief     sigplus Image Gallery Plus logging simple expand/collapse script
* @package   SIG-Plus (plg_content_sigplus)
* @version   1.62.3
* @author    Levente Hunyadi (original work)
* @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @copyright (C) 2009-2026 Levente Hunyadi (original work)
* @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see       https://hunyadi.info.hu/projects/sigplus (original project)
* @link      https://github.com/perlim-pinpin/SIG-Plus
* @link      https://www.perlimpinpin.fr/software/sig-plus
**/

// BEGIN sigplus logging
document.addEventListener('DOMContentLoaded', function () {
	[].forEach.call(document.querySelectorAll('pre.sigplus-log'), function (block) {
		var link_show = document.createElement('a');
		link_show.href = '#';
		link_show.classList.add('sigplus-log-show');
		link_show.innerHTML = 'Show';
		block.parentNode.insertBefore(link_show, block);

		var link_hide = document.createElement('a');
		link_hide.href= '#';
		link_hide.classList.add('sigplus-log-hide');
		link_hide.innerHTML = 'Hide';
		link_hide.style.setProperty('display', 'none');
		block.parentNode.insertBefore(link_hide, block);

		block.style.setProperty('display', 'none');

		link_show.addEventListener('click', function (event) {
			link_show.style.setProperty('display', 'none');
			link_hide.style.removeProperty('display');
			block.style.removeProperty('display');
			event.preventDefault();
		});
		link_hide.addEventListener('click', function (event) {
			link_hide.style.setProperty('display', 'none');
			link_show.style.removeProperty('display');
			block.style.setProperty('display', 'none');
			event.preventDefault();
		});
	});
});
// END sigplus logging
