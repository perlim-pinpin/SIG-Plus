<?php
/**
* @file
* @brief    sigplus Image Gallery Plus plug-in for Joomla
* @author   Levente Hunyadi
* @version  1.20.6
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
} else {
	print Text::_('SIGPLUS_GALLERY_EMPTY');
}
