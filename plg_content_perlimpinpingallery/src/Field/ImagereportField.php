<?php
/**
* @file
* @brief     sigplus Image Gallery Plus image report control (finds unreadable, misnamed, heavy or oversized images)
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

require_once dirname(__DIR__, 2).'/core/imagereport.php';

/**
* Form with a button that scans an image folder (through com_ajax) and shows the problematic images. Nothing is modified.
*/
class ImagereportField extends FormField {
	protected $type = 'Imagereport';

	protected function getInput(): string {
		// Report request: answered here, while the plug-in settings page is being built (same address, same session,
		// so no separate com_ajax address is needed), then the page is stopped.
		$app = Factory::getApplication();
		$get = $app->getInput()->get;
		if ($get->getString('sigplus_report', '') === '1') {
			$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_REPORT_ERR_RIGHTS')];
			$user = $app->getIdentity();
			if ($user !== null && $user->authorise('core.admin') && Session::checkToken('get')) {
				$plugin = PluginHelper::getPlugin('content', 'perlimpinpingallery');
				try {
					ob_start();
					$data = \PerlimpinpinGalleryImageReport::request(new Registry($plugin && isset($plugin->params) ? (string) $plugin->params : '{}'), $get);
					ob_end_clean();
				} catch (\Throwable $e) {
					$data = ['ok' => false, 'message' => Text::_('PERLIMPINPINGALLERY_REPORT_ERR_FOLDER')];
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

		$id = 'sigplus-rep-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $this->id);
				$keys = ['PROGRESS', 'STOP', 'STOPPED', 'NONE_PARTIAL', 'WORKING', 'NET', 'NONE', 'SCANNED', 'TRUNC', 'UNREADABLE', 'MISNAMED', 'HEAVY', 'LARGE', 'BOTH', 'EXPL_BOTH', 'WEIGHT', 'DIMENSIONS', 'ROOT', 'WHY_FORMAT', 'WHY_EMPTY', 'WHY_INCOMPLETE', 'WHY_SIZE', 'WHY_MEMORY', 'REAL', 'MORE', 'FILE', 'DETAIL', 'EXPL_UNREADABLE', 'EXPL_MISNAMED', 'EXPL_HEAVY', 'EXPL_LARGE', 'UNITS'];
		$t = [];
		foreach ($keys as $k) {
			$t[$k] = Text::_('PERLIMPINPINGALLERY_REPORT_'.$k);
		}

		$script = '(function(){var id='.json_encode($id).',T='.json_encode($t, JSON_UNESCAPED_UNICODE).',TOK='.json_encode(Session::getFormToken()).';function init(){'
		.<<<'JS'
var b=document.getElementById(id+"-go");if(!b){return;}
var out=document.getElementById(id+"-out"),stopB=document.getElementById(id+"-stop"),stop=false;
function el(n,c,t){var e=document.createElement(n);if(c){e.className=c;}if(t!==undefined){e.textContent=t;}return e;}
var U=T.UNITS.split("|");function size(n){return n>=1048576?(n/1048576).toFixed(1).replace(".",",")+" "+U[0]:(n<1024?"<1":Math.round(n/1024))+" "+U[1];}
function td(c,t,st){var e=el("td",c,t);if(st){e.style.cssText=st;}return e;}
function dirOf(p){var i=p.lastIndexOf("/");return i<0?"":p.slice(0,i);}
function baseOf(p){return p.slice(p.lastIndexOf("/")+1);}
function section(kind,title,expl,rows,total,cols,fill,partial){
 var bad=total>0,col=bad?(kind==="unreadable"?"danger":"warning"):"success";
 var d=el("div","border border-start border-4 border-"+col+" rounded p-3 mt-3 bg-body");
 d.appendChild(el("h4","h5 mb-1 text-"+(bad?col:"success"),(bad?"\u26A0 ":"\u2714 ")+title+" ("+total+")"));d.appendChild(el("p","small text-muted mb-2",expl));
 if(!rows.length){d.appendChild(el("p","mb-0 "+(partial?"text-muted":"text-success"),partial?T.NONE_PARTIAL:T.NONE));return d;}
 var groups={},order=[];rows.forEach(function(r){var k=dirOf(r.path);if(!groups[k]){groups[k]=[];order.push(k);}groups[k].push(r);});
 order.sort(function(x,y){return x.localeCompare(y,undefined,{numeric:true,sensitivity:"base"});});
 var depth=function(k){return k===""?0:k.split("/").length;},min=Math.min.apply(null,order.map(depth));
 var wrap=el("div","table-responsive");wrap.style.cssText="max-height:32rem;overflow:auto";
 var tb=el("table","table table-sm table-striped mb-1 align-middle"),th=el("thead"),tr=el("tr");
 cols.forEach(function(c,i){var h=el("th","",c);h.style.cssText="position:sticky;top:0;z-index:1;background:var(--bs-body-bg,#fff)"+(i>0?";white-space:nowrap;width:"+(cols.length===3?(i===1?"7rem":"17rem"):"22rem"):"");tr.appendChild(h);});th.appendChild(tr);tb.appendChild(th);
 var bd=el("tbody");
 order.forEach(function(k){
  var gh=el("tr","table-secondary"),c0=el("td","fw-semibold","\uD83D\uDCC1 "+(k===""?T.ROOT:k)+" \u2014 "+groups[k].length);c0.colSpan=cols.length;c0.style.paddingLeft=(0.5+1.25*(depth(k)-min))+"rem";gh.appendChild(c0);bd.appendChild(gh);
  groups[k].forEach(function(r){var x=el("tr");fill(r).forEach(function(c,i){if(typeof c==="string"){c=td("",c);}if(i===0){c.style.paddingLeft=(1.5+1.25*(depth(k)-min))+"rem";c.style.wordBreak="break-all";}x.appendChild(c);});bd.appendChild(x);});
 });
 tb.appendChild(bd);wrap.appendChild(tb);d.appendChild(wrap);
 if(total>rows.length){d.appendChild(el("p","small mb-0",T.MORE.replace("%d",rows.length)));}
 return d;}
function link(r,base){var a=el("a","",baseOf(r.path));a.href=base+r.path.split("/").map(encodeURIComponent).join("/");a.title=r.path;a.target="_blank";a.rel="noopener";var td0=el("td");td0.appendChild(a);return td0;}
function mpx(r){return (r.w*r.h/1e6).toFixed(1).replace(".",",")+" Mpx";}
function dims(r,mem){var c=td("text-nowrap",r.w+" \u00D7 "+r.h+" px ("+mpx(r)+")");if(mem&&r.why==="memory"){c.appendChild(el("div","small text-muted text-wrap",T.WHY_MEMORY));}return c;}
function warn(txt){return el("div","alert alert-danger fw-bold mt-3","\u26A0 "+txt);}
function show(d,partial){
 out.textContent="";out.className="mt-3";
 out.appendChild(el("p","fw-bold mb-0",T.SCANNED.replace("%d",d.scanned).replace("%s",d.seconds)));
 if(d.truncated){out.appendChild(warn(T.TRUNC));}
 if(partial){out.appendChild(warn(T.STOPPED));}
 var base=d.url,p=partial||d.truncated;
 out.appendChild(section("unreadable",T.UNREADABLE,T.EXPL_UNREADABLE,d.unreadable,d.count.unreadable,[T.FILE,T.DETAIL],function(r){return [link(r,base),T["WHY_"+r.why.toUpperCase()]+" ("+size(r.bytes)+")"];},p));
 out.appendChild(section("misnamed",T.MISNAMED,T.EXPL_MISNAMED,d.misnamed,d.count.misnamed,[T.FILE,T.DETAIL],function(r){return [link(r,base),"."+r.ext+" \u2192 "+T.REAL+" "+r.real.toUpperCase()];},p));
 out.appendChild(section("both",T.BOTH,T.EXPL_BOTH,d.both,d.count.both,[T.FILE,T.WEIGHT,T.DIMENSIONS],function(r){return [link(r,base),td("text-nowrap text-end",size(r.bytes)),dims(r,true)];},p));
 out.appendChild(section("heavy",T.HEAVY,T.EXPL_HEAVY,d.heavy,d.count.heavy,[T.FILE,T.WEIGHT,T.DIMENSIONS],function(r){return [link(r,base),td("text-nowrap text-end",size(r.bytes)),dims(r,false)];},p));
 out.appendChild(section("large",T.LARGE,T.EXPL_LARGE,d.large,d.count.large,[T.FILE,T.WEIGHT,T.DIMENSIONS],function(r){return [link(r,base),td("text-nowrap text-end",size(r.bytes)),dims(r,true)];},p));
}
function call(params){
 var q=new URLSearchParams(window.location.search);q.set("sigplus_report","1");q.set(TOK,"1");
 Object.keys(params).forEach(function(k){q.set(k,params[k]);});
 return fetch(window.location.pathname+"?"+q.toString(),{method:"GET",credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest","Accept":"application/json"}})
 .then(function(x){var st=x.status,fu=x.url+(x.redirected?" (redirect)":"");return x.text().then(function(tx){var j;try{j=JSON.parse(tx);}catch(e){var er=new Error("json");er.http=st;er.body=fu+"\n"+tx.slice(0,40000).replace(/^[\s\S]*?<title>([^<]*)<\/title>[\s\S]*$/,"<title>$1</title>");throw er;}if(!x.ok){var e2=new Error("http");e2.http=st;e2.body=tx;throw e2;}
  var d=j&&j.data!==undefined?j.data:j;if(Array.isArray(d)){d=d[0];}if(!d||typeof d!=="object"){var e3=new Error("data");e3.body=JSON.stringify(j).slice(0,400);throw e3;}
  if(!d.ok){var e4=new Error("msg");e4.msg=d.message||T.NET;throw e4;}return d;});});}
function merge(a,d){
 a.scanned+=d.scanned;["unreadable","misnamed","heavy","large","both"].forEach(function(k){a.count[k]+=d.count[k];a[k]=a[k].concat(d[k]);});
 a.heavy.sort(function(x,y){return y.bytes-x.bytes;});a.both.sort(function(x,y){return y.bytes-x.bytes;});a.large.sort(function(x,y){return y.w*y.h-x.w*x.h;});
 ["unreadable","misnamed","heavy","large","both"].forEach(function(k){if(a[k].length>300){a[k]=a[k].slice(0,300);}});a.url=d.url||a.url;}
function failure(e){
 out.className="mt-3 text-danger";
 out.appendChild(el("p","fw-bold mt-3","\u26A0 "+(e&&e.msg?e.msg:T.NET)));
 if(e&&!e.msg){var dt=el("details","mt-2 small text-body"),sm=el("summary","","HTTP "+(e.http||"?")+" \u2014 "+(e.message||""));dt.appendChild(sm);dt.appendChild(el("pre","small",String(e.body||e.stack||"").slice(0,600)));out.appendChild(dt);}}
b.addEventListener("click",function(){
 b.disabled=true;stop=false;stopB.style.display="";out.className="mt-3";out.textContent=T.WORKING;
 var base={folder:document.getElementById(id+"-folder").value,maxmb:document.getElementById(id+"-mb").value,maxpx:document.getElementById(id+"-px").value};
 var agg={scanned:0,truncated:false,count:{unreadable:0,misnamed:0,heavy:0,large:0,both:0},unreadable:[],misnamed:[],heavy:[],large:[],both:[],url:""},t0=Date.now(),dirs=[],i=0;
 function secs(){return ((Date.now()-t0)/1000).toFixed(0);}
 function progress(){out.textContent=T.PROGRESS.replace("%d",Math.min(i+1,dirs.length)).replace("%d",dirs.length).replace("%d",agg.scanned);}
 function step(off){
  if(stop||i>=dirs.length){agg.seconds=secs();show(agg,stop&&i<dirs.length);return Promise.resolve();}
  progress();
  var pr={mode:"dir",folder:dirs[i],maxmb:base.maxmb,maxpx:base.maxpx,offset:off};
  return call(pr).then(function(d){merge(agg,d);if(d.next!==null&&d.next!==undefined){return step(d.next);}i++;return step(0);});
 }
 call({mode:"dirs",folder:base.folder,maxmb:base.maxmb,maxpx:base.maxpx}).then(function(d){dirs=d.dirs;agg.truncated=!!d.truncated;return step(0);})
 .catch(function(e){if(agg.scanned>0){agg.seconds=secs();show(agg,true);}else{out.textContent="";}failure(e);})
 .then(function(){b.disabled=false;stopB.style.display="none";});});
stopB.addEventListener("click",function(){stop=true;});
}
if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}
})();
JS;
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($script);

		return '<div class="sigplus-report w-100">'
			.'<div class="row g-2 align-items-end">'
			.'<div class="col-md-5"><label class="form-label" for="'.$id.'-folder">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_REPORT_FOLDER'), ENT_QUOTES, 'UTF-8').'</label><input type="text" class="form-control" id="'.$id.'-folder" placeholder="2026/vacances"></div>'
			.'<div class="col-md-2"><label class="form-label" for="'.$id.'-mb">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_REPORT_MAXMB'), ENT_QUOTES, 'UTF-8').'</label><input type="number" class="form-control" id="'.$id.'-mb" value="5" min="0.1" max="200" step="0.5"></div>'
			.'<div class="col-md-2"><label class="form-label" for="'.$id.'-px">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_REPORT_MAXPX'), ENT_QUOTES, 'UTF-8').'</label><input type="number" class="form-control" id="'.$id.'-px" value="4000" min="100" max="20000" step="100"></div>'
			.'<div class="col-md-3"><button type="button" id="'.$id.'-go" class="btn btn-primary w-100">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_REPORT_BUTTON'), ENT_QUOTES, 'UTF-8').'</button><button type="button" id="'.$id.'-stop" class="btn btn-outline-danger w-100 mt-1" style="display:none">'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_REPORT_STOP'), ENT_QUOTES, 'UTF-8').'</button></div>'
			.'</div>'
			.'<div id="'.$id.'-out" class="mt-3" role="status" aria-live="polite"></div>'
			.'</div>';
	}
}
