<?php
/**
* @file
* @brief     sigplus Image Gallery Plus library dependencies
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
* Whether server has GD library enabled with JPEG, PNG and GIF read support.
*/
function is_gd_supported(): bool {
	/** @var ?bool */
	static $supported = null;
	if (isset($supported)) {
		return $supported;
	}

	$supported = extension_loaded('gd');
	if (!$supported) {
		return false;
	}

	$supported = function_exists('gd_info');  // might fail in rare cases even if GD is available
	if (!$supported) {
		return false;
	}
	$gd = gd_info();
	$supported = isset($gd['GIF Read Support']) && $gd['GIF Read Support']
			&& isset($gd['GIF Create Support']) && $gd['GIF Create Support']
			&& (isset($gd['JPG Support']) && $gd['JPG Support'] || isset($gd['JPEG Support']) && $gd['JPEG Support'])
			&& isset($gd['PNG Support']) && $gd['PNG Support'];
	return $supported;
}

/**
* Whether server has ImageMagick library support enabled.
*/
function is_imagick_supported(): bool {
	/** @var ?bool */
	static $supported = null;
	if (isset($supported)) {
		return $supported;
	}

	$supported = extension_loaded('imagick');
	if (!$supported) {
		return false;
	}

	$supported = class_exists('Imagick');
	if (!$supported) {
		return false;
	}

	// see: https://www.imagemagick.org/script/formats.php
	$formats = Imagick::queryformats();
	$supported = in_array('GIF', $formats, true) && in_array('JPEG', $formats, true) && in_array('PNG', $formats, true);
	return $supported;
}

/**
* Whether server has GraphicsMagick library support enabled.
*/
function is_gmagick_supported(): bool {
	/** @var ?bool */
	static $supported = null;
	if (isset($supported)) {
		return $supported;
	}

	$supported = extension_loaded('gmagick');
	if (!$supported) {
		return false;
	}

	$supported = class_exists('Gmagick');
	if (!$supported) {
		return false;
	}

	$image = new Gmagick();
	$formats = $image->queryformats();
	$supported = in_array('GIF', $formats, true) && in_array('JPEG', $formats, true) && in_array('PNG', $formats, true);
	return $supported;
}

/**
* Whether the given image library can write previews in the given format (webp or avif).
* @param string $format 'webp' or 'avif'.
* @param string $library 'gd', 'imagick' or 'gmagick' (as resolved by the service parameters).
*/
function is_image_format_supported(string $format, string $library): bool {
	$format = strtolower($format);
	if ($format !== 'webp' && $format !== 'avif') {
		return false;
	}
	if ($library === 'default') {  // same order as the image library selection
		$library = is_imagick_supported() ? 'imagick' : (is_gmagick_supported() ? 'gmagick' : 'gd');
	}
	switch ($library) {
		case 'gd':
			if (!is_gd_supported() || !function_exists('gd_info') || !function_exists('image'.$format)) {
				return false;
			}
			$gd = gd_info();
			return !empty($gd[$format === 'webp' ? 'WebP Support' : 'AVIF Support']);
		case 'imagick':
			// the format list also names formats that can only be read: really encode a tiny image
			if (!is_imagick_supported() || !in_array(strtoupper($format), \Imagick::queryFormats(strtoupper($format)), true)) {
				return false;
			}
			try {
				$image = new \Imagick();
				$image->newImage(8, 8, new \ImagickPixel('white'));
				$image->setImageFormat($format);
				return strlen((string) $image->getImageBlob()) > 0;
			} catch (\Throwable $e) {
				return false;
			}
		case 'gmagick':
			if (!is_gmagick_supported() || !class_exists('Gmagick') || !in_array(strtoupper($format), (new \Gmagick())->queryformats(strtoupper($format)), true)) {
				return false;
			}
			try {
				$image = new \Gmagick();
				$image->newImage(8, 8, 'white');
				$image->setImageFormat($format);
				return strlen((string) $image->getImageBlob()) > 0;
			} catch (\Throwable $e) {
				return false;
			}
	}
	return false;
}
