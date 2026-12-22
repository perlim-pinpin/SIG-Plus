<?php
/**
* @file
* @brief    sigplus Image Gallery Plus button that downloads Fancybox 3 onto the site
* @author   Levente Hunyadi
* @version  1.41.6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

namespace Hunyadi\Plugin\Content\Sigplus\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

require_once dirname(__DIR__, 2).'/core/fancybox.php';

/**
* Shows whether the local copy of Fancybox 3 is present and a button that downloads it (through com_ajax).
*/
class FancyboxinstallField extends FormField {
	protected $type = 'Fancyboxinstall';

	protected function getInput(): string {
		$id = 'sigplus-fb3-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->id);
		$installed = \SigPlusNovoFancyboxInstaller::isInstalled();
		$url = Uri::base(true).'/index.php?option=com_ajax&plugin=sigplus&group=content&format=json';
		$state = Text::_($installed ? 'SIGPLUS_FANCYBOX3_STATE_PRESENT' : 'SIGPLUS_FANCYBOX3_STATE_MISSING');
		$label = Text::_($installed ? 'SIGPLUS_FANCYBOX3_BUTTON_AGAIN' : 'SIGPLUS_FANCYBOX3_BUTTON_GET');

		$script = '(function(){function init(){var b=document.getElementById('.json_encode($id.'-button').');if(!b){return;}'
			.'var r=document.getElementById('.json_encode($id.'-result').'),s=document.getElementById('.json_encode($id.'-state').');'
			.'b.addEventListener("click",function(){b.disabled=true;r.className="ms-2";r.textContent='.json_encode(Text::_('SIGPLUS_FANCYBOX3_WORKING')).';'
			.'var f=new FormData();f.append('.json_encode(Session::getFormToken()).',"1");'
			.'fetch('.json_encode($url).',{method:"POST",body:f,credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest"}})'
			.'.then(function(x){return x.json();})'
			.'.then(function(j){var d=j&&j.data;if(Array.isArray(d)){d=d[0];}if(!d||typeof d!=="object"){throw new Error("x");}'
			.'var c=document.querySelector(\'[name="jform[params][fancybox3_source]"]:checked\');'
			.'r.textContent=(d.ok&&c&&c.value==="local")?'.json_encode(Text::_('SIGPLUS_FANCYBOX3_OK_LOCAL')).':(d.message||"");r.className="ms-2 "+(d.ok?"text-success":"text-danger");'
			.'if(d.ok){s.innerHTML='.json_encode(Text::_('SIGPLUS_FANCYBOX3_STATE_PRESENT')).';b.textContent='.json_encode(Text::_('SIGPLUS_FANCYBOX3_BUTTON_AGAIN')).';}})'
			.'.catch(function(){r.textContent='.json_encode(Text::_('SIGPLUS_FANCYBOX3_ERR_NET')).';r.className="ms-2 text-danger";})'
			.'.then(function(){b.disabled=false;});});}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}})();';
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($script);

		return '<div class="sigplus-fancybox-install w-100">'
			.'<p id="'.$id.'-state" class="mb-2">'.$state.'</p>'
			.'<button type="button" id="'.$id.'-button" class="btn btn-primary">'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</button>'
			.'<span id="'.$id.'-result" class="ms-2" role="status" aria-live="polite"></span>'
			.'</div>';
	}
}
