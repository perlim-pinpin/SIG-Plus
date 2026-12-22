<?php
/**
* @file
* @brief    sigplus Image Gallery Plus plug-in for Joomla
* @author   Levente Hunyadi
* @version  1.41.6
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

/** @var SigPlusNovoCore $this */
/** @var ?string $gallery_id */
/** @var string $gallery_style */
/** @var SigPlusNovoGalleryParameters $params */
/** @var array<SigPlusNovoGalleryImage> $images */
/** @var int $limit */
/** @var int $total */

use Joomla\CMS\Language\Text;

/** @var array<SigPlusNovoGalleryImage> $inline_videos */

// Videos played directly on the page (video_inline): each one is a player of its own, the other images keep the usual gallery
if (!empty($inline_videos)) {
	if ($params->maxcount > 0) {
		$inline_videos = array_slice($inline_videos, 0, $params->maxcount);
	}
	$video_classes = trim($this->getAlignmentClasses());  // @phpstan-ignore method.private
	print '<div class="sigplus-videos'.($video_classes !== '' ? ' '.$video_classes : '').'">';
	foreach ($inline_videos as $video) {
		$video_label = trim(strip_tags((string) ($video->title ? $video->title : $video->summary)));
		$video_attr = ' controls';
		if ($params->video_autoplay && !$params->video_controls) {
			$video_attr = '';  // a video that starts by itself is shown without the player bar unless asked for
		}
		if ($params->video_autoplay) {
			$video_attr .= ' autoplay';
		}
		if ($params->video_loop) {
			$video_attr .= ' loop';
		}
		if ($params->video_muted || $params->video_autoplay) {
			$video_attr .= ' muted';  // browsers refuse to start a video with sound on its own
		}
		print '<figure class="sigplus-video">';
		print '<video src="'.htmlspecialchars($video->file_url).'" poster="'.htmlspecialchars($video->preview_url).'"';
		print ' width="'.$video->preview_width.'" height="'.$video->preview_height.'"'.$video_attr.' playsinline preload="metadata"';
		if ($video_label !== '') {
			print ' title="'.htmlspecialchars($video_label).'"';
		}
		print '></video>';
		if ($video_label !== '') {
			print '<figcaption>'.htmlspecialchars($video_label).'</figcaption>';
		}
		print '</figure>';
	}
	print '</div>';
}

if (!empty($images)) {
	// Text link that opens the whole gallery in the pop-up window
	if (!empty($params->trigger_text) && isset($gallery_id) && $params->target_media == 'display') {
		$trigger_label = htmlspecialchars($params->trigger_text, ENT_QUOTES, 'UTF-8');
		if ($params->trigger_count) {
			$trigger_label .= ' ('.$total.')';
		}
		$trigger_link = '<a href="#'.$gallery_id.'" id="'.$gallery_id.'_trigger" class="sigplus-trigger" role="button">'.$trigger_label.'</a>';
		$trigger_classes = $params->alignment_given ? trim($this->getAlignmentClasses()) : '';  // @phpstan-ignore method.private
		if ($trigger_classes !== '') {  // alignment set in the tag: the link has a line of its own and is aligned like a gallery
			print '<div class="sigplus-trigger-block '.$trigger_classes.'">'.$trigger_link.'</div>';
		} else {
			print $trigger_link;
		}
	}

	// Map of the photos that have GPS coordinates, above the gallery
	if ($params->map === 'above') {
		$this->printMap($gallery_id, $images);  // @phpstan-ignore method.private
	}

	// Gallery wrapper prologue
	print '<div'.(isset($gallery_id) ? ' id="'.$gallery_id.'"' : '').' class="'.$gallery_style.'">';

	// List of images shown directly on the page
	if ($params->target_media == 'display') {
		print '<noscript class="sigplus-gallery">';  // provide fall-back to a bare-bone gallery implementation when scripting is disabled in the browser
	}
	print '<ul>';
	for ($index = 0; $index < $limit; $index++) {
		// no maximum preview image count set or current image index is within maximum limit
		print '<li>';
		$this->printImage($images[$index], $index, $total);  // @phpstan-ignore method.private
		print '</li>';
	}
	print '</ul>';
	if ($params->target_media == 'display') {
		print '</noscript>';
	}

	// List of images that appear only in the lightbox pop-up window
	if ($params->maxcount !== null && $params->lightbox !== null) {  // spellchecker: disable-line
		// if lightbox is disabled, user cannot navigate to images beyond maximum image count
		for (; $index < $total; $index++) {
			$this->printImage($images[$index], $index, $total, 'display:none !important;');  // @phpstan-ignore method.private
		}
	}

	// Gallery wrapper epilogue
	print '</div>';

	// Map of the photos that have GPS coordinates, below the gallery
	if ($params->map === 'below') {
		$this->printMap($gallery_id, $images);  // @phpstan-ignore method.private
	}
} elseif (empty($inline_videos)) {
	print Text::_('SIGPLUS_GALLERY_EMPTY');
}
