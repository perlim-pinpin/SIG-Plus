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

/** @var PerlimpinpinGalleryCore $this */
/** @var ?string $gallery_id */
/** @var string $gallery_style */
/** @var PerlimpinpinGalleryGalleryParameters $params */
/** @var array<PerlimpinpinGalleryGalleryImage> $images */
/** @var int $limit */
/** @var int $total */
/** @var array<string,string> $zip_links */

use Joomla\CMS\Language\Text;

// heading that opens a group of photos (gallery split by day, month or year)
$group_heading = function (string $label): string {
	return '<li class="sigplus-group" style="display:block !important;float:none !important;clear:both !important;width:100% !important;max-width:100% !important;height:auto !important;margin:1em 0 0.3em 0 !important;padding:0 !important;grid-column:1 / -1;list-style:none;text-align:left;"><h3 class="sigplus-group-title">'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'</h3></li>';
};

/** @var array<PerlimpinpinGalleryGalleryImage> $inline_videos */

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
	// the pop-up window of a gallery that offers sharing gets a share button, with its texts in these attributes
	$share_attr = '';
	if ($params->share && $params->target_media == 'display') {
		$share_attr = ' data-sigplus-share="1"'
			.' data-share-label="'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_SHARE_BUTTON'), ENT_QUOTES, 'UTF-8').'"'
			.' data-share-copied="'.htmlspecialchars(Text::_('PERLIMPINPINGALLERY_SHARE_COPIED'), ENT_QUOTES, 'UTF-8').'"';
		if ($params->share === 'file') {
			$share_attr .= ' data-share-mode="file"';
		}
	}
	print '<div'.(isset($gallery_id) ? ' id="'.$gallery_id.'"' : '').' class="'.$gallery_style.'"'.$share_attr.'>';

	// List of images shown directly on the page
	if ($params->target_media == 'display') {
		print '<noscript class="sigplus-gallery">';  // provide fall-back to a bare-bone gallery implementation when scripting is disabled in the browser
	}
	print '<ul>';
	$previous_group = null;
	for ($index = 0; $index < $limit; $index++) {
		// no maximum preview image count set or current image index is within maximum limit
		$group_label = $images[$index]->group_label;
		if ($group_label !== null && $group_label !== $previous_group && $params->target_media == 'display' && $params->layout !== 'hidden') {  // heading of a new day, month or year
			print $group_heading($group_label);
			$previous_group = $group_label;
		}
		print '<li>';
		$this->printImage($images[$index], $index, $total);  // @phpstan-ignore method.private
		print '</li>';
	}
	print '</ul>';
	if ($params->target_media == 'display') {
		print '</noscript>';
	}

	// List of images that appear only in the lightbox pop-up window
	if ($params->maxcount !== null && ($params->lightbox !== null || $params->load_more_active)) {  // spellchecker: disable-line
		// if lightbox is disabled, user cannot navigate to images beyond maximum image count (unless the page shows them on demand)
		for (; $index < $total; $index++) {
			if ($params->load_more_active) {
				// the heading of a new day, month or year is kept in an inert template until its first photo is shown
				$group_label = $images[$index]->group_label;
				if ($group_label !== null && $group_label !== $previous_group && $params->group_by !== 'none') {
					print '<template class="sigplus-group-template">'.$group_heading($group_label).'</template>';
					$previous_group = $group_label;
				}
			}
			$this->printImage($images[$index], $index, $total, 'display:none !important;');  // @phpstan-ignore method.private
		}
	}

	// Gallery wrapper epilogue
	print '</div>';

	// Links to download all the images of the gallery as ZIP archives
	if (!empty($zip_links) && $params->target_media == 'display') {
		$this->printZipLinks($zip_links);  // @phpstan-ignore method.private
	}

	// Map of the photos that have GPS coordinates, below the gallery
	if ($params->map === 'below') {
		$this->printMap($gallery_id, $images);  // @phpstan-ignore method.private
	}
} elseif (empty($inline_videos)) {
	print Text::_('PERLIMPINPINGALLERY_GALLERY_EMPTY');
}
