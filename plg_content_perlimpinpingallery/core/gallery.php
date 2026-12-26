<?php
/**
* @file
* @brief     sigplus Image Gallery Plus gallery data structures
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

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/**
* Represents metadata for a single image in a gallery.
*/
final class PerlimpinpinGalleryGalleryImage
{
	/**
	* URL to the original image file.
	* @var string
	*/
	public $file_url;

	/**
	* Width of the original image in pixels.
	* @var int<1,max>
	*/
	public $width;

	/**
	* Height of the original image in pixels.
	* @var int<1,max>
	*/
	public $height;

	/**
	* File size in bytes.
	* @var int
	*/
	public $file_size;

	/**
	* Image title or caption.
	* @var ?string
	*/
	public $title;

	/**
	* Image summary or description.
	* @var ?string
	*/
	public $summary;

	/**
	* URL to the thumbnail image.
	* @var string
	*/
	public $thumb_url;

	/**
	* Width of the thumbnail image in pixels.
	* @var int<1,max>
	*/
	public $thumb_width;

	/**
	* Height of the thumbnail image in pixels.
	* @var int<1,max>
	*/
	public $thumb_height;

	/**
	* URL to the preview image.
	* @var string
	*/
	public $preview_url;

	/**
	* Width of the preview image in pixels.
	* @var int<1,max>
	*/
	public $preview_width;

	/**
	* Height of the preview image in pixels.
	* @var int<1,max>
	*/
	public $preview_height;

	/**
	* URL to the retina (high DPI) image.
	* @var string
	*/
	public $retina_url;

	/**
	* Width of the retina image in pixels.
	* @var int<1,max>
	*/
	public $retina_width;

	/**
	* Height of the retina image in pixels.
	* @var int<1,max>
	*/
	public $retina_height;

	/**
	* URL to the watermarked image, if available.
	* @var ?string
	*/
	public $watermark_url;

	/**
	* URL to the original image to download, if available.
	* @var ?string
	*/
	public $download_url;

	/**
	* Creates a new image data object with the given properties.
	*
	* @param string $file_url URL to original image.
	* @param int<1,max> $width Width of original image in pixels.
	* @param int<1,max> $height Height of original image in pixels.
	* @param int $file_size File size in bytes.
	* @param ?string $title Image title or caption.
	* @param ?string $summary Image summary or description.
	* @param string $thumb_url URL to thumbnail image.
	* @param int<1,max> $thumb_width Width of thumbnail in pixels.
	* @param int<1,max> $thumb_height Height of thumbnail in pixels.
	* @param string $preview_url URL to preview image.
	* @param int<1,max> $preview_width Width of preview in pixels.
	* @param int<1,max> $preview_height Height of preview in pixels.
	* @param string $retina_url URL to retina (high DPI) image.
	* @param int<1,max> $retina_width Width of retina image in pixels.
	* @param int<1,max> $retina_height Height of retina image in pixels.
	* @param ?string $watermark_url URL to watermarked image.
	* @param ?string $download_url URL to original image to download.
	*/
	public function __construct(
		string $file_url,
		int $width,
		int $height,
		int $file_size,
		?string $title,
		?string $summary,
		string $thumb_url,
		int $thumb_width,
		int $thumb_height,
		string $preview_url,
		int $preview_width,
		int $preview_height,
		string $retina_url,
		int $retina_width,
		int $retina_height,
		?string $watermark_url,
		?string $download_url
	) {
		$this->file_url = $file_url;
		$this->width = $width;
		$this->height = $height;
		$this->file_size = $file_size;
		$this->title = $title;
		$this->summary = $summary;
		$this->thumb_url = $thumb_url;
		$this->thumb_width = $thumb_width;
		$this->thumb_height = $thumb_height;
		$this->preview_url = $preview_url;
		$this->preview_width = $preview_width;
		$this->preview_height = $preview_height;
		$this->retina_url = $retina_url;
		$this->retina_width = $retina_width;
		$this->retina_height = $retina_height;
		$this->watermark_url = $watermark_url;
		$this->download_url = $download_url;
	}

	/**
	* Date and time the photo was taken ("Y-m-d H:i:s"), or last modified time when unknown; null when not needed.
	* @var ?string
	*/
	public $taken = null;

	/**
	* Heading of the group the image belongs to when the gallery is split by date (variable group_by).
	* @var ?string
	*/
	public $group_label = null;

	public function url(): string {
		return $this->watermark_url !== null ? $this->watermark_url : $this->file_url;
	}
}
