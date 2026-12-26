<?php
/**
* @file
* @brief     Notice shown to administrators: SIG-Plus is now Perlimpinpin Gallery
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
*/

/*
* SIG-Plus (sigplus Image Gallery Plus) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* SIG-Plus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* SIG-Plus is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

declare(strict_types=1);

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
* Notice that every administrator has to acknowledge: SIG-Plus is now called Perlimpinpin Gallery and no longer receives updates under this name.
* It is shown as a full-page dialog on the settings page of the plug-in and in the article editor (back-end, users who may configure the site).
* "I have read this" is enabled after a few seconds and hides the dialog for seven days (browser storage). Nothing is changed on the site.
*/
abstract class SigPlusNovoRenameNotice {
	public const DOWNLOAD_URL = 'https://www.perlimpinpin.fr/media/perlimpinpingallery/telechargements/pkg_perlimpinpingallery_v2.0.0_J6.zip';
	public const INFO_URL = 'https://www.perlimpinpin.fr/media/perlimpinpingallery/changelog.html';

	/** @var bool Whether the dialog has already been added to this page. */
	private static $added = false;

	public static function show(): void {
		if (self::$added) {
			return;
		}
		try {
			$app = Factory::getApplication();
			if (!$app->isClient('administrator')) {
				return;
			}
			$user = $app->getIdentity();
			if ($user === null || !$user->authorise('core.admin')) {
				return;
			}
			$document = $app->getDocument();
			if (!($document instanceof HtmlDocument)) {
				return;
			}
			self::$added = true;

			$app->getLanguage()->load('plg_content_sigplus', JPATH_ADMINISTRATOR);
			$config = [
				'title' => Text::_('SIGPLUS_RENAME_TITLE'),
				'body' => Text::_('SIGPLUS_RENAME_BODY'),
				'download' => Text::_('SIGPLUS_RENAME_DOWNLOAD'),
				'info' => Text::_('SIGPLUS_RENAME_INFO'),
				'ack' => Text::_('SIGPLUS_RENAME_ACK'),
				'downloadUrl' => self::DOWNLOAD_URL,
				'infoUrl' => self::INFO_URL,
				'wait' => 6,
				'days' => 7,
			];
			$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
			$json = json_encode($config, $flags);
			if ($json === false) {
				return;
			}

			$wa = $document->getWebAssetManager();
			$wa->addInlineStyle(
				'#sigplus-rename{position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;padding:1em;overflow:auto}'
				.'#sigplus-rename .sigplus-rename-box{background:#fff;color:#212529;max-width:42em;width:100%;border-radius:8px;border-top:8px solid #c0392b;padding:1.5em 1.8em;box-shadow:0 10px 40px rgba(0,0,0,.5)}'
				.'#sigplus-rename h2{margin:0 0 .6em;font-size:1.4em;color:#c0392b}'
				.'#sigplus-rename p{margin:0 0 1em;line-height:1.5;font-size:1.05em}'
				.'#sigplus-rename .sigplus-rename-actions{display:flex;flex-wrap:wrap;gap:.6em;align-items:center}'
				.'#sigplus-rename a.btn,#sigplus-rename button.btn{font-size:1em}'
			);
			$wa->addInlineScript(
				'(function(){var C='.$json.',K="sigplus-rename-ack";'
				.'try{var t=parseInt(window.localStorage.getItem(K)||"0",10);if(t&&Date.now()-t<C.days*86400000){return;}}catch(e){}'
				.'function build(){if(document.getElementById("sigplus-rename")){return;}'
				.'var o=document.createElement("div");o.id="sigplus-rename";o.setAttribute("role","dialog");o.setAttribute("aria-modal","true");o.setAttribute("aria-labelledby","sigplus-rename-title");'
				.'var b=document.createElement("div");b.className="sigplus-rename-box";'
				.'var h=document.createElement("h2");h.id="sigplus-rename-title";h.textContent=C.title;b.appendChild(h);'
				.'var p=document.createElement("p");p.textContent=C.body;b.appendChild(p);'
				.'var a=document.createElement("div");a.className="sigplus-rename-actions";'
				.'var d=document.createElement("a");d.className="btn btn-danger";d.href=C.downloadUrl;d.target="_blank";d.rel="noopener";d.textContent=C.download;a.appendChild(d);'
				.'var i=document.createElement("a");i.className="btn btn-outline-secondary";i.href=C.infoUrl;i.target="_blank";i.rel="noopener";i.textContent=C.info;a.appendChild(i);'
				.'var k=document.createElement("button");k.type="button";k.className="btn btn-primary";k.disabled=true;a.appendChild(k);'
				.'b.appendChild(a);o.appendChild(b);document.body.appendChild(o);'
				.'var n=C.wait;k.textContent=C.ack+" ("+n+")";'
				.'var tm=setInterval(function(){n--;if(n>0){k.textContent=C.ack+" ("+n+")";}else{clearInterval(tm);k.textContent=C.ack;k.disabled=false;k.focus();}},1000);'
				.'k.addEventListener("click",function(){try{window.localStorage.setItem(K,String(Date.now()));}catch(e){}o.remove();});'
				.'d.focus();}'
				.'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",build);}else{build();}})();'
			);
		} catch (\Throwable $e) {
			// the notice must never break the page
		}
	}
}
