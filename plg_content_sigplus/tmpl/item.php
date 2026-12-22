<?php
/**
* @file
* @brief    sigplus Image Gallery Plus plug-in for Joomla
* @author   Levente Hunyadi
* @version  1.41.5
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
*/

/*
* sigplus Image Gallery Plus plug-in for Joomla
* Copyright 2009-2026 Levente Hunyadi
*
* sigplus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* sigplus is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with this program.  If not, see <https://www.gnu.org/licenses/>.
*/

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/** @var SigPlusNovoGalleryParameters $params */
/** @var SigPlusNovoGalleryImage $image */
/** @var array<object{key:string,value:string}> $properties */
/** @var ?string $style */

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

// HTML for a single image in the gallery
print '<a class="sigplus-image"'.$style_attr.' href="'.$image->url().'"'.$data_attr.'>';
$title_text = isset($image->title) ? strip_tags($image->title) : null;
print '<img class="sigplus-preview"';
print ' src="'.htmlspecialchars($image->preview_url).'"';
print ' width="'.$image->preview_width.'" height="'.$image->preview_height.'"';
print ' decoding="async"';
if ($params->lazy_after > 0 && $index >= $params->lazy_after) {  // long gallery: previews far from the first screen load on demand
	print ' loading="lazy"';
}
if (isset($title_text)) {
	print ' alt="'.htmlspecialchars($title_text).'"';
}
$srcset = array();
$srcset[] = htmlspecialchars($image->retina_url).' '.$image->retina_width.'w';
$srcset[] = htmlspecialchars($image->preview_url).' '.$image->preview_width.'w';
$srcset[] = htmlspecialchars($image->thumb_url).' '.$image->thumb_width.'w';
print ' srcset="'.implode(', ', $srcset).'" sizes="'.$image->preview_width.'px"';
print ' />';
print '</a>';
print '<div class="sigplus-summary">'.$image->summary.'</div>';
if ($image->download_url) {
	print '<a class="sigplus-download"'.$style_attr.' aria-hidden="true" href="'.htmlspecialchars($image->download_url).'"></a>';
}
if ($image->title != $title_text) {
	print '<div class="sigplus-title">'.$image->title.'</div>';
}
