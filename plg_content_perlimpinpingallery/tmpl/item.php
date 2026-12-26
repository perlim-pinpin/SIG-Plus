<?php
/**
* @file
* @brief     sigplus Image Gallery Plus plug-in for Joomla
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

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/** @var PerlimpinpinGalleryGalleryParameters $params */
/** @var PerlimpinpinGalleryGalleryImage $image */
/** @var array<object{key:string,value:string}> $properties */
/** @var ?string $style */
/** @var ?string $alt_text */

if ($params->target_media == 'indexing') {
	print '<div class="sigplus-title">'.$image->title.'</div>';
	print '<div class="sigplus-summary">'.$image->summary.'</div>';
	return;
}

// HTML attribute for CSS style override
$style_attr = $style ? ' style="'.$style.'"' : '';

// HTML data attributes
$data_attr = '';
foreach ($properties as $property) {
	$data_attr .= ' data-'.$property->key.'="'.htmlspecialchars($property->value).'"';
}

// the title of the photo travels in its own attribute when the preview has a separate description ("alt=" in "labels.txt"): the alternative text is not a caption
if (isset($alt_text)) {
	$data_attr .= ' data-title-alt="1" data-title="'.htmlspecialchars((string) $image->title, ENT_QUOTES, 'UTF-8').'"';
}

// HTML for a single image in the gallery
if ($image->watermark_url !== null && $params->metadata !== null) {  // the displayed copy has no EXIF: tell the pop-up where the original is, to read metadata from it
	$data_attr .= ' data-original="'.htmlspecialchars($image->file_url).'"';
}
print '<a class="sigplus-image"'.$style_attr.' href="'.htmlspecialchars($image->url(), ENT_QUOTES, 'UTF-8').'"'.$data_attr.'>';
$title_text = isset($image->title) ? strip_tags($image->title) : null;
print '<img class="sigplus-preview"';
print ' src="'.htmlspecialchars($image->preview_url).'"';
print ' width="'.$image->preview_width.'" height="'.$image->preview_height.'"';
print ' decoding="async"';
if (($params->lazy_after > 0 && $index >= $params->lazy_after) || ($params->load_more_active && $index >= $params->maxcount)) {  // long gallery: previews far from the first screen load on demand; previews waiting behind "show more" load only when shown
	print ' loading="lazy"';
}
if (isset($alt_text)) {  // description written for people who cannot see the photo ("alt=" in "labels.txt")
	print ' alt="'.htmlspecialchars($alt_text).'"';
} elseif (isset($title_text)) {
	print ' alt="'.htmlspecialchars($title_text).'"';
}
$srcset = array();
$srcset[] = htmlspecialchars($image->retina_url).' '.$image->retina_width.'w';
$srcset[] = htmlspecialchars($image->preview_url).' '.$image->preview_width.'w';
$srcset[] = htmlspecialchars($image->thumb_url).' '.$image->thumb_width.'w';
$sizes = $params->getColumnsSizes();  // fluid grid: the preview takes the width of its column
print ' srcset="'.implode(', ', $srcset).'" sizes="'.($sizes !== null ? $sizes : $image->preview_width.'px').'"';
print ' />';
print '</a>';
print '<div class="sigplus-summary">'.$image->summary.'</div>';
if ($image->download_url) {
	print '<a class="sigplus-download"'.$style_attr.' aria-hidden="true" href="'.htmlspecialchars($image->download_url).'"></a>';
}
if ($image->title != $title_text) {
	print '<div class="sigplus-title">'.$image->title.'</div>';
}
