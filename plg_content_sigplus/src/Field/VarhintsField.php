<?php
/**
* @file
* @brief    SIG-Plus: shows the activation-tag variable name below each setting
* @author   Levente Hunyadi (original), modernised for Joomla 5/6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

namespace Hunyadi\Plugin\Content\Sigplus\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;

/**
* Invisible field: adds, below every setting that can be overridden in the activation tag,
* the name of the corresponding tag variable (displayed in red), e.g. <code>rows</code> for {gallery rows=2}.
*/
class VarhintsField extends FormField {
	protected $type = 'Varhints';

	/** Settings that may be given as variables in the activation tag. */
	public const TAG_VARIABLES = [
		'layout', 'rows', 'cols', 'maxcount', 'alignment', 'preview_width', 'preview_height', 'preview_crop',
		'lightbox', 'lightbox_autocenter', 'lightbox_autofit', 'lightbox_thumbs', 'lightbox_slideshow', 'lightbox_autostart',
		'rotator_orientation', 'rotator_buttons', 'rotator_navigation', 'rotator_links', 'rotator_trigger', 'rotator_step',
		'rotator_duration', 'rotator_delay', 'loop', 'caption_visibility', 'caption_position', 'caption_title', 'caption_summary',
		'access', 'access_message', 'map', 'map_height', 'download', 'metadata', 'protection', 'preview_margin', 'preview_border_style', 'preview_border_width',
		'preview_border_color', 'preview_border_radius', 'preview_padding', 'sort_criterion', 'sort_order', 'depth', 'watermark_position',
		'watermark_x', 'watermark_y', 'watermark_text', 'watermark_font', 'watermark_color', 'watermark_size', 'watermark_opacity', 'watermark_logo', 'watermark_preview', 'thumb_width', 'thumb_height', 'thumb_crop',
		'lightbox_transition', 'rotator_alignment', 'rotator_transition', 'caption_title_template',
		'caption_summary_template', 'quality', 'caption_source', 'image_format', 'convert_full', 'lazy_after',
		'engine', 'showplus_width', 'showplus_height', 'showplus_navigation', 'showplus_buttons', 'showplus_captions',
		'showplus_background', 'showplus_delay', 'showplus_duration', 'showplus_effects', 'showplus_easing', 'showplus_timing',
		'showplus_order', 'showplus_click', 'showplus_target',
		'video_inline', 'video_autoplay', 'video_controls', 'video_loop', 'video_muted',
		'trigger_text', 'trigger_count', 'folders', 'folders_label',
	];

	protected function getLabel(): string {
		return '';
	}

	protected function getInput(): string {
		$flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
		$js = 'document.addEventListener("DOMContentLoaded",function(){var H='.json_encode(self::TAG_VARIABLES, $flags).';'
			.'var me=document.getElementById("sigplus_varhints");if(me){var g=me.closest(".control-group");if(g){g.style.display="none";}}'
			.'H.forEach(function(n){'
			.'var el=document.querySelector(\'[name="jform[params][\'+n+\']"],[name="jform[params][\'+n+\'][]"]\')||document.getElementById("jform_params_"+n);'
			.'if(!el){return;}var grp=el.closest(".control-group");if(!grp||grp.querySelector(".sigplus-varhint")){return;}'
			.'var box=grp.querySelector(".controls")||grp;var d=document.createElement("div");d.className="sigplus-varhint mt-1";'
			.'var c=document.createElement("code");c.style.color="#c00";c.textContent=n;d.appendChild(c);box.appendChild(d);});});';

		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($js);
		// many tabs: let the tab bar wrap on several lines instead of hiding the tabs that do not fit
		Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle('joomla-tab > div[role="tablist"], joomla-tab > [role="tablist"]{flex-wrap:wrap !important;overflow:visible !important;height:auto !important;white-space:normal !important;} joomla-tab [role="tab"]{flex:0 0 auto;}');

		return '<span id="sigplus_varhints"></span>';
	}
}
