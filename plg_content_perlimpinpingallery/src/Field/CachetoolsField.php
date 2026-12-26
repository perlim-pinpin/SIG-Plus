<?php
/**
* @file
* @brief     sigplus Image Gallery Plus cache control (empties the generated previews and thumbnails, then rebuilds them)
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
*/

/*
* Perlimpinpin Gallery (derived from sigplus Image Gallery Plus by Levente Hunyadi) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* Perlimpinpin Gallery is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Perlimpinpin Gallery is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

declare(strict_types=1);

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Session\Session;
use Joomla\Registry\Registry;

require_once dirname(__DIR__, 2).'/core/cachetools.php';

/**
* Two buttons: empty the generated previews and thumbnails, and rebuild them folder by folder, without FTP.
* The original images are never modified.
*/
class CachetoolsField extends FormField {
	protected $type = 'Cachetools';

	protected function getInput(): string {
		// Requests are answered here, while the settings page is being built (same address and session, no com_ajax needed).
		// They change files (empty or rebuild the generated images), so they are accepted as POST requests only,
		// with the session token in the request body, not in the address.
		$app = Factory::getApplication();
		$post = $app->getInput()->post;
		if ($post->getString('sigplus_cache', '') === '1') {
			$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_CACHE_ERR_RIGHTS')];
			$user = $app->getIdentity();
			if ($user !== null && $user->authorise('core.admin') && Session::checkToken('post')) {
				$plugin = PluginHelper::getPlugin('content', 'perlimpinpingallery');
				try {
					ob_start();
					$data = \PerlimpinpinGalleryCacheTools::request(new Registry($plugin && isset($plugin->params) ? (string) $plugin->params : '{}'), $post);
					ob_end_clean();
				} catch (\Throwable $e) {
					$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_CACHE_ERR_FAILED')];
				}
			}
			while (ob_get_level() > 0) {
				ob_end_clean();
			}
			if (!headers_sent()) {
				header('Content-Type: application/json; charset=utf-8');
				header('Cache-Control: no-store');
			}
			echo json_encode($data);
			$app->close();
		}

		$id = 'sigplus-cache-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->id);
		$keys = ['CONFIRM', 'CONFIRM_FOLDER', 'WORKING', 'CLEARED', 'NOTHING', 'REGEN_PROGRESS', 'REGEN_DONE', 'REGEN_STOPPED', 'REGEN_FAILED', 'STOP', 'NET', 'UNITS'];
		$t = [];
		foreach ($keys as $k) {
			$t[$k] = Text::_('PERLIMPINPINGALLERY_CACHE_'.$k);
		}

		$common = <<<'JS'
var out=document.getElementById(id+"-out"),stop=false;
function el(n,c,t){var e=document.createElement(n);if(c){e.className=c;}if(t!==undefined){e.textContent=t;}return e;}
var U=T.UNITS.split("|");function size(n){return n>=1048576?(n/1048576).toFixed(1).replace(".",",")+" "+U[0]:Math.round(n/1024)+" "+U[1];}
function msg(cls,txt){out.textContent="";out.className="alert alert-"+cls+" mt-3";out.appendChild(document.createTextNode(txt));}
function call(params){
 var b=new URLSearchParams();b.set("sigplus_cache","1");b.set(TOK,"1");
 Object.keys(params).forEach(function(k){b.set(k,params[k]);});
 return fetch(window.location.pathname+window.location.search,{method:"POST",body:b,credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"}})
 .then(function(x){return x.text().then(function(tx){var j;try{j=JSON.parse(tx);}catch(e){var er=new Error("json");er.http=x.status;throw er;}
  var d=j&&j.data!==undefined?j.data:j;if(Array.isArray(d)){d=d[0];}if(!d||typeof d!=="object"||!d.ok){var e2=new Error("msg");e2.msg=(d&&d.message)||T.NET;throw e2;}return d;});});}
function fail(e){msg("danger","\u26A0 "+(e&&e.msg?e.msg:T.NET+(e&&e.http?" (HTTP "+e.http+")":"")));}
function dur(n){var h=Math.floor(n/3600),m=Math.floor((n%3600)/60),r=n%60;return h>0?h+" h "+m+" min "+r+" s":(m>0?m+" min "+r+" s":r+" s");}
function regen(sub,btns,after){
 var t0=Date.now(),dirs=[],i=0,done=0,bad=0,imgs=0,all=0;
 function step(){
  if(stop||i>=dirs.length){var s=dur(Math.round((Date.now()-t0)/1000)),txt=(stop&&i<dirs.length?T.REGEN_STOPPED:T.REGEN_DONE).replace("%d",done).replace("%d",imgs).replace("%s",s);if(bad>0){txt+=" "+T.REGEN_FAILED.replace("%d",bad);}msg(bad>0?"warning":"success",txt);return Promise.resolve();}
  msg("info",T.REGEN_PROGRESS.replace("%d",i+1).replace("%d",dirs.length).replace("%d",imgs).replace("%d",all));
  var cur=dirs[i];i++;
  return call({mode:"regen",folder:cur}).then(function(d){done++;imgs+=d.images;}).catch(function(){bad++;}).then(step);
 }
 return call({mode:"dirs"}).then(function(d){dirs=d.dirs.filter(function(p){return sub===""||p===sub||p.indexOf(sub+"/")===0;});all=sub===""?d.images:0;return step();});
}
function clean(v){return v.replace(/^\/+|\/+$/g,"");}
JS;
			$specific = <<<'JS'
var bc=document.getElementById(id+"-clear"),br=document.getElementById(id+"-regen"),bs=document.getElementById(id+"-stop");
function busy(on){bc.disabled=on;br.disabled=on;bs.style.display=on?"":"none";}
bc.addEventListener("click",function(){
 var fo=clean(document.getElementById(id+"-folder").value);if(!window.confirm(fo===""?T.CONFIRM:T.CONFIRM_FOLDER.replace("%s",fo))){return;}
 busy(true);msg("info",T.WORKING);
 call({mode:"clear",folder:fo}).then(function(d){msg(d.files>0?"success":"info",d.files>0?T.CLEARED.replace("%d",d.files).replace("%s",size(d.bytes)):T.NOTHING);})
 .catch(fail).then(function(){busy(false);});});
br.addEventListener("click",function(){
 busy(true);stop=false;msg("info",T.WORKING);
 regen(clean(document.getElementById(id+"-folder").value)).catch(fail).then(function(){busy(false);});});
bs.addEventListener("click",function(){stop=true;});
var fmt=document.getElementById("jform_params_image_format");
function toggle(){
 var on=!fmt||fmt.value!=="original";
 [].forEach.call(document.querySelectorAll('[name="jform[params][convert_full]"]'),function(r){r.disabled=!on;});
 var grp=document.querySelector('[name="jform[params][convert_full]"]');grp=grp&&grp.closest(".control-group");if(grp){grp.style.opacity=on?"":"0.55";}
}
if(fmt){fmt.addEventListener("change",toggle);}toggle();
JS;
			$h = static fn (string $key): string => htmlspecialchars(Text::_($key), ENT_QUOTES, 'UTF-8');
			$html = '<div class="sigplus-cache w-100">'
				.'<div class="row g-2 align-items-end">'
				.'<div class="col-12"><label class="form-label" for="'.$id.'-folder">'.$h('PERLIMPINPINGALLERY_CACHE_FOLDER').'</label><input type="text" class="form-control" id="'.$id.'-folder" placeholder="2026/vacances"></div>'
				.'<div class="col-md-4"><button type="button" id="'.$id.'-clear" class="btn btn-danger w-100">'.$h('PERLIMPINPINGALLERY_CACHE_BUTTON_CLEAR').'</button></div>'
				.'<div class="col-md-4"><button type="button" id="'.$id.'-regen" class="btn btn-primary w-100">'.$h('PERLIMPINPINGALLERY_CACHE_BUTTON_REGEN').'</button></div>'
				.'<div class="col-md-4"><button type="button" id="'.$id.'-stop" class="btn btn-outline-danger w-100" style="display:none">'.$h('PERLIMPINPINGALLERY_CACHE_STOP').'</button></div>'
				.'</div>'
				.'<div id="'.$id.'-out" role="status" aria-live="polite"></div>'
				.'</div>';

		$script = '(function(){var id='.json_encode($id).',T='.json_encode($t, JSON_UNESCAPED_UNICODE).',TOK='.json_encode(Session::getFormToken()).';function init(){'
			.'if(!document.getElementById(id+"-out")){return;}'.$common."\n".$specific
			."\n}\nif(document.readyState===\"loading\"){document.addEventListener(\"DOMContentLoaded\",init);}else{init();}\n})();";
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($script);

		return $html;
	}
}
