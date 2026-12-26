<?php
/**
* @file
* @brief     sigplus Image Gallery Plus caption editor screen (administration)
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
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

require_once dirname(__DIR__, 2).'/core/captionseditor.php';

/**
* Screen to write the titles, texts, alternative texts and video addresses of the photos of a folder
* without editing "labels.txt" by hand. The photos themselves are never modified.
*/
class CaptionseditorField extends FormField {
	protected $type = 'Captionseditor';

	protected function getInput(): string {
		// Requests are answered here, while the settings page is being built (same address and session, no com_ajax needed).
		// They write a file, so they are accepted as POST requests only, with the session token in the request body.
		$app = Factory::getApplication();
		$post = $app->getInput()->post;
		if ($post->getString('sigplus_captions', '') === '1') {
			$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_CAPTIONS_ERR_RIGHTS')];
			$user = $app->getIdentity();
			if ($user !== null && $user->authorise('core.admin') && Session::checkToken('post')) {
				$plugin = PluginHelper::getPlugin('content', 'perlimpinpingallery');
				try {
					ob_start();
					$data = \PerlimpinpinGalleryCaptionsEditor::request(new Registry($plugin && isset($plugin->params) ? (string) $plugin->params : '{}'), $post);
					ob_end_clean();
				} catch (\Throwable $e) {
					$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_CAPTIONS_ERR_FAILED')];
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

		$id = 'sigplus-captions-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->id);
		$keys = ['LOADED', 'NOCHANGES', 'SAVED', 'LANGS', 'KEPT', 'LEAVE', 'NET', 'WORKING', 'DIRTY', 'ALT_COUNT', 'ONLY_NO_ALT', 'OPEN', 'COL_PHOTO', 'COL_TITLE', 'COL_TEXT', 'COL_ALT', 'COL_VIDEO', 'EMPTY', 'ALT_HINT', 'MISSING', 'COL_TAGS', 'TAGS_HINT'];
		$t = [];
		foreach ($keys as $k) {
			$t[$k] = Text::_('PERLIMPINPINGALLERY_CAPTIONS_'.$k);
		}

		$script = <<<'JS'
var out=document.getElementById(id+"-out"),box=document.getElementById(id+"-rows"),info=document.getElementById(id+"-info"),
 folder=document.getElementById(id+"-folder"),list=document.getElementById(id+"-dirs"),bl=document.getElementById(id+"-load"),bs=document.getElementById(id+"-save"),
 only=document.getElementById(id+"-only"),count=document.getElementById(id+"-count"),state={stamp:"",path:"",rows:[],dirty:false};
function el(n,c,t){var e=document.createElement(n);if(c){e.className=c;}if(t!==undefined){e.textContent=t;}return e;}
function msg(cls,txt){out.textContent="";out.className="alert alert-"+cls+" mt-3";out.appendChild(document.createTextNode(txt));}
function call(params){
 var b=new URLSearchParams();b.set("sigplus_captions","1");b.set(TOK,"1");
 Object.keys(params).forEach(function(k){b.set(k,params[k]);});
 return fetch(window.location.pathname+window.location.search,{method:"POST",body:b,credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"}})
 .then(function(x){return x.text().then(function(tx){var j;try{j=JSON.parse(tx);}catch(e){var er=new Error("json");er.http=x.status;throw er;}
  var d=j&&j.data!==undefined?j.data:j;if(Array.isArray(d)){d=d[0];}if(!d||typeof d!=="object"||!d.ok){var e2=new Error("msg");e2.msg=(d&&d.message)||T.NET;throw e2;}return d;});});}
function fail(e){msg("danger","\u26A0 "+(e&&e.msg?e.msg:T.NET+(e&&e.http?" (HTTP "+e.http+")":"")));}
function clean(v){return v.replace(/^\/+|\/+$/g,"");}
function fmt(s){var a=Array.prototype.slice.call(arguments,1),i=0;return s.replace(/%[ds]/g,function(){return String(a[i++]);});}
function setDirty(on){state.dirty=on;bs.disabled=!on;if(on){info.textContent=T.DIRTY;}}
function altCount(){var n=0,tot=state.rows.length;state.rows.forEach(function(r){if(r.alt.value.trim()!==""){n++;}});count.textContent=tot>0?fmt(T.ALT_COUNT,n,tot):"";applyFilter();}
function applyFilter(){state.rows.forEach(function(r){r.tr.style.display=(only.checked&&r.alt.value.trim()!=="")?"none":"";});}
function field(tag,val,ph,label){var f=el(tag,"form-control form-control-sm");if(tag==="textarea"){f.rows=2;}f.value=val;if(ph){f.placeholder=ph;}f.setAttribute("aria-label",label);f.addEventListener("input",function(){setDirty(true);if(f.dataset.alt==="1"){altCount();}});return f;}
function render(d){
 state.stamp=d.stamp;state.path=d.path;state.rows=[];box.textContent="";
 if(d.rows.length===0){box.appendChild(el("p","text-muted",T.EMPTY));count.textContent="";return;}
 var table=el("table","table table-sm table-striped align-top"),head=el("thead"),hr=el("tr");
 [T.COL_PHOTO,T.COL_TITLE,T.COL_TEXT,T.COL_ALT,T.COL_TAGS,T.COL_VIDEO].forEach(function(h){var th=el("th",null,h);th.scope="col";hr.appendChild(th);});
 head.appendChild(hr);table.appendChild(head);var body=el("tbody");
 var base=ROOT+"/"+d.path.split("/").map(encodeURIComponent).join("/")+"/";
 d.rows.forEach(function(r){
  var tr=el("tr"),c0=el("td"),a=el("a",null,r.file);a.href=base+encodeURIComponent(r.file);a.target="_blank";a.rel="noopener";a.title=T.OPEN;c0.appendChild(a);
  var row={file:r.file,tr:tr};
  row.title=field("input",r.title,"",T.COL_TITLE+" — "+r.file);
  row.text=field("textarea",r.text,"",T.COL_TEXT+" — "+r.file);
  row.alt=field("input",r.alt,T.ALT_HINT,T.COL_ALT+" — "+r.file);row.alt.dataset.alt="1";
  row.tags=field("input",r.tags||"",T.TAGS_HINT,T.COL_TAGS+" — "+r.file);
  row.video=field("input",r.video,"https://youtu.be/…",T.COL_VIDEO+" — "+r.file);row.video.type="url";
  [c0,row.title,row.text,row.alt,row.tags,row.video].forEach(function(n){if(n===c0){tr.appendChild(n);}else{var td=el("td");td.appendChild(n);tr.appendChild(td);}});
  body.appendChild(tr);state.rows.push(row);
 });
 table.appendChild(body);box.appendChild(table);altCount();
}
function load(){
 var fo=clean(folder.value);
 if(state.dirty&&!window.confirm(T.LEAVE)){return;}
 bl.disabled=true;bs.disabled=true;msg("info",T.WORKING);
 call({mode:"load",folder:fo}).then(function(d){
  render(d);setDirty(false);info.textContent="";
  var txt=fmt(T.LOADED,d.rows.length,d.file||d.labels);
  if(d.exists===false){txt+=" "+T.MISSING;}
  if(d.kept>0){txt+=" "+fmt(T.KEPT,d.kept);}
  if(d.languages.length>0){txt+=" "+fmt(T.LANGS,d.languages.join(", "));}
  msg(d.languages.length>0?"warning":"success",txt);
 }).catch(function(e){state.rows=[];box.textContent="";count.textContent="";fail(e);}).then(function(){bl.disabled=false;});
}
function save(){
 var rows=state.rows.map(function(r){return {file:r.file,title:r.title.value,text:r.text.value,alt:r.alt.value,tags:r.tags.value,video:r.video.value};});
 bl.disabled=true;bs.disabled=true;msg("info",T.WORKING);
 call({mode:"save",folder:clean(folder.value),stamp:state.stamp,rows:JSON.stringify(rows)}).then(function(d){
  state.stamp=d.stamp;setDirty(false);info.textContent="";
  msg("success",d.changed>0?fmt(T.SAVED,d.changed,d.file||d.labels):T.NOCHANGES);
 }).catch(function(e){fail(e);bs.disabled=false;}).then(function(){bl.disabled=false;});
}
bl.addEventListener("click",load);bs.addEventListener("click",save);only.addEventListener("change",applyFilter);
folder.addEventListener("keydown",function(e){if(e.key==="Enter"){e.preventDefault();load();}});
bs.disabled=true;
call({mode:"dirs"}).then(function(d){d.dirs.forEach(function(p){var o=document.createElement("option");o.value=p;list.appendChild(o);});}).catch(function(){});
JS;

		$h = static fn (string $key): string => htmlspecialchars(Text::_($key), ENT_QUOTES, 'UTF-8');
		$html = '<div class="sigplus-captions w-100">'
			.'<div class="row g-2 align-items-end">'
			.'<div class="col-md-8"><label class="form-label" for="'.$id.'-folder">'.$h('PERLIMPINPINGALLERY_CAPTIONS_FOLDER').'</label>'
			.'<input type="text" class="form-control" id="'.$id.'-folder" list="'.$id.'-dirs" placeholder="2026/vacances" autocomplete="off"><datalist id="'.$id.'-dirs"></datalist></div>'
			.'<div class="col-md-2"><button type="button" id="'.$id.'-load" class="btn btn-primary w-100">'.$h('PERLIMPINPINGALLERY_CAPTIONS_LOAD').'</button></div>'
			.'<div class="col-md-2"><button type="button" id="'.$id.'-save" class="btn btn-success w-100">'.$h('PERLIMPINPINGALLERY_CAPTIONS_SAVE').'</button></div>'
			.'</div>'
			.'<div class="d-flex flex-wrap gap-3 align-items-center mt-2">'
			.'<span id="'.$id.'-count" class="fw-bold"></span>'
			.'<div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="'.$id.'-only"><label class="form-check-label" for="'.$id.'-only">'.$h('PERLIMPINPINGALLERY_CAPTIONS_ONLY_NO_ALT').'</label></div>'
			.'<span id="'.$id.'-info" class="text-warning-emphasis"></span>'
			.'</div>'
			.'<div id="'.$id.'-out" role="status" aria-live="polite"></div>'
			.'<div id="'.$id.'-rows" class="mt-3 table-responsive"></div>'
			.'</div>';

		$js = '(function(){var id='.json_encode($id, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
			.',T='.json_encode($t, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
			.',TOK='.json_encode(Session::getFormToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
			.',ROOT='.json_encode(rtrim(Uri::root(true), '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
			.';function init(){if(!document.getElementById(id+"-out")){return;}'.$script
			."\n}\nif(document.readyState===\"loading\"){document.addEventListener(\"DOMContentLoaded\",init);}else{init();}\n})();";
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($js);

		return $html;
	}
}
