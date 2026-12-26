<?php
/**
* @file
* @brief     sigplus Image Gallery Plus image generation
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

require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'filesystem.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'librarian.php';

/**
* Rotates an image in-place.
* @param GdImage $image The image resource to rotate.
* @param float $angle The angle in degrees to rotate.
* @return bool True on success, false on failure.
*/
function image_rotate_in_place(&$image, float $angle): bool {
	if (($rotated = imagerotate($image, $angle, 0)) !== false) {
		// rotation successful, we no longer need the original image
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($image);
		}
		$image = $rotated;
		return true;
	} else {
		// rotation fails
		return false;
	}
}

/**
* Computes the scaled target image size when an input image does not match desired dimensions.
*
* @param int<0,max> $input_width
* @param int<0,max> $input_height
* @param ?int<0,max> $desired_width
* @param ?int<0,max> $desired_height
* @return array{int<1,max>,int<1,max>} An array containing the computed width and height.
*/
function image_scale_dimensions($input_width, $input_height, $desired_width, $desired_height): array {
	$scale_factor = 1;
	if ($input_width > 0 && $input_height > 0 && $desired_width > 0 && $desired_height > 0) {
		$scale_factor = min((float)$desired_width / (float)$input_width, (float)$desired_height / (float)$input_height);
	} elseif ($input_width > 0 && $desired_width > 0) {
		$scale_factor = (float)$desired_width / (float)$input_width;
	} elseif ($input_height > 0 && $desired_height > 0) {
		$scale_factor = (float)$desired_height / (float)$input_height;
	}
	/** @var int<1,max> */
	$computed_width = (int)round($scale_factor * $input_width);
	/** @var int<1,max> */
	$computed_height = (int)round($scale_factor * $input_height);
	return array($computed_width, $computed_height);
}

/**
* @param int<0,max> $input_width
* @param int<0,max> $input_height
* @param ?int<0,max> $desired_width
* @param ?int<0,max> $desired_height
* @param bool $crop
* @return array{int<1,max>,int<1,max>} An array containing the computed width and height.
*/
function image_fit_dimensions($input_width, $input_height, $desired_width, $desired_height, bool $crop = false): array {
	if ($crop || ($desired_width > 0 && $desired_height > 0)) {
		/** @var int<1,max> */
		$output_width = $desired_width;
		/** @var int<1,max> */
		$output_height = $desired_height;

		return array($output_width, $output_height);
	} else {
		return image_scale_dimensions($input_width, $input_height, $desired_width, $desired_height);
	}
}

class PerlimpinpinGalleryThumbnailProperties {
	/** @var string */
	public $path;
	/** @var int<1,max> */
	public $width;
	/** @var int<1,max> */
	public $height;
	/** @var bool */
	public $crop;
	/** @var int<0,100> */
	public $quality;

	/**
	* @param string $path
	* @param int<1,max> $width
	* @param int<1,max> $height
	* @param bool $crop
	* @param int<0,100> $quality
	*/
	public function __construct(string $path, int $width, int $height, bool $crop, int $quality) {
		$this->path = $path;
		$this->width = $width;
		$this->height = $height;
		$this->crop = $crop;
		$this->quality = $quality;
	}
}

class PerlimpinpinGalleryWatermarkProperties {
	/** @var string */
	public $position;
	/** @var int<0,max> */
	public $x;
	/** @var int<0,max> */
	public $y;
	/** @var int */
	public $quality;

	/**
	* @param string $position
	* @param int<0,max> $x
	* @param int<0,max> $y
	* @param int $quality
	*/
	public function __construct(string $position, int $x, int $y, int $quality) {
		$this->position = $position;
		$this->x = $x;
		$this->y = $y;
		$this->quality = $quality;
	}
}

/**
* Builds the image that is superimposed on a photo as a watermark: a text drawn with one of the bundled fonts, or a logo (PNG, JPEG, GIF
* or WebP), scaled to a share of the photo width and made translucent. The result is a temporary PNG with an alpha channel, so that both
* the GD and the Imagick image libraries can use it like an ordinary watermark file. Requires the GD extension.
*/
class PerlimpinpinGalleryWatermarkStamp {
	/**
	* Full path to the font file of a watermark font (it may be missing when the plug-in was not installed completely).
	*/
	public static function fontPath(string $font_key): string {
		$font_file = PerlimpinpinGalleryGalleryParameters::WATERMARK_FONTS[$font_key] ?? PerlimpinpinGalleryGalleryParameters::WATERMARK_FONTS['dejavu-sans-bold'];
		return dirname(__DIR__).DIRECTORY_SEPARATOR.'fonts'.DIRECTORY_SEPARATOR.$font_file;
	}

	/**
	* Full path to the small log file that records watermark attempts (shown in the Status tab).
	*/
	public static function logPath(): string {
		/** @var string */
		$cache_path = \Joomla\CMS\Factory::getApplication()->get('cache_path', JPATH_CACHE);
		return $cache_path.DIRECTORY_SEPARATOR.'perlimpinpingallery-watermark.log';
	}

	/**
	* Full path to the log of real errors (shown in the Status tab, section Errors).
	*/
	public static function errorLogPath(): string {
		/** @var string */
		$cache_path = \Joomla\CMS\Factory::getApplication()->get('cache_path', JPATH_CACHE);
		return $cache_path.DIRECTORY_SEPARATOR.'perlimpinpingallery-errors.log';
	}

	/**
	* Records an error (watermark, ZIP archive...) in the error log. Never throws; the file is kept small.
	*/
	public static function logError(string $message): void {
		try {
			$path = self::errorLogPath();
			if (is_file($path) && (int) @filesize($path) > 20000) {
				$lines = @file($path, FILE_IGNORE_NEW_LINES);
				@file_put_contents($path, implode(PHP_EOL, array_slice(is_array($lines) ? $lines : array(), -30)).PHP_EOL);
			}
			@file_put_contents($path, gmdate('Y-m-d H:i:s').' '.str_replace(array("\r", "\n"), ' ', $message).PHP_EOL, FILE_APPEND);
		} catch (\Throwable $e) {
			// logging must never break a gallery
		}
	}

	/**
	* Records a line in the watermark log. Never throws; the file is kept small.
	*/
	public static function log(string $message): void {
		/** @var string */
		static $last = '';
		/** @var bool */
		static $paused = false;
		if (strncmp($message, 'ERROR ', 6) === 0) {
			if (strpos($message, 'PERLIMPINPINGALLERY_EXCEPTION_TIMEOUT') !== false) {  // not an error: the gallery continues when the page is reloaded
				if ($paused) {
					return;  // a single line per request
				}
				$paused = true;
				$name = preg_match('/^ERROR (\S+)/', $message, $found) ? $found[1] : '';
				$message = 'PAUSE '.$name.' - server time limit reached, the other images are made when the page is loaded again.';
			} else {
				self::logError(substr($message, 6));
			}
		}
		if ($message === $last) {
			return;  // same line twice in one request
		}
		$last = $message;
		try {
			$path = self::logPath();
			if (is_file($path) && (int) @filesize($path) > 20000) {
				$lines = @file($path, FILE_IGNORE_NEW_LINES);
				@file_put_contents($path, implode(PHP_EOL, array_slice(is_array($lines) ? $lines : array(), -30)).PHP_EOL);
			}
			@file_put_contents($path, gmdate('Y-m-d H:i:s').' '.str_replace(array("\r", "\n"), ' ', $message).PHP_EOL, FILE_APPEND);
		} catch (\Throwable $e) {
			// logging must never break a gallery
		}
	}

	/**
	* Whether text watermarks can be drawn on this server.
	*/
	public static function isTextSupported(): bool {
		return extension_loaded('gd') && function_exists('imagettftext') && function_exists('imagettfbbox');
	}

	/**
	* Creates a temporary PNG file with the watermark.
	* @param PerlimpinpinGalleryGalleryParameters $params Gallery settings (text, font, color, size, opacity).
	* @param string|false $logo_path Full path to the logo image, or `false` when the watermark is text.
	* @param int $image_width Width of the photo the watermark is meant for, in pixels.
	* @param string $temp_dir A writable folder inside the site (e.g. the Joomla cache folder) for the temporary file; the system temporary folder is used when empty or unusable.
	* @return string|false The full path to a temporary PNG file (to be deleted by the caller), or `false` on failure.
	*/
	public static function render(PerlimpinpinGalleryGalleryParameters $params, $logo_path, int $image_width, string $temp_dir = '') {
		if (!extension_loaded('gd')) {
			return false;
		}

		if ($params->watermark_text !== null) {
			$stamp = self::drawText($params->watermark_text, $params->watermark_font, (string) $params->watermark_color);
			$percent = $params->watermark_size > 0 ? $params->watermark_size : 20;  // text has no natural size
		} elseif ($logo_path !== false) {
			$stamp = self::loadImage($logo_path);
			$percent = $params->watermark_size;  // 0 keeps the original size of the logo
		} else {
			return false;
		}
		if (!$stamp) {
			return false;
		}

		// scale to a share of the photo width
		$w = imagesx($stamp);
		$h = imagesy($stamp);
		if ($percent > 0 && $w > 0) {
			$target_w = max(8, (int) round($image_width * $percent / 100));
			if ($target_w !== $w) {
				$target_h = max(1, (int) round($h * $target_w / $w));
				$scaled = imagecreatetruecolor($target_w, $target_h);
				if ($scaled) {
					imagealphablending($scaled, false);
					imagesavealpha($scaled, true);
					imagefill($scaled, 0, 0, (int) imagecolorallocatealpha($scaled, 0, 0, 0, 127));
					imagecopyresampled($scaled, $stamp, 0, 0, 0, 0, $target_w, $target_h, $w, $h);
					$stamp = $scaled;
					$w = $target_w;
					$h = $target_h;
				}
			}
		}

		// opacity
		if ($params->watermark_opacity < 100) {
			imagealphablending($stamp, false);
			imagesavealpha($stamp, true);
			$factor = $params->watermark_opacity / 100;
			for ($y = 0; $y < $h; $y++) {
				for ($x = 0; $x < $w; $x++) {
					$rgba = imagecolorat($stamp, $x, $y);
					$alpha = ($rgba >> 24) & 0x7F;  // 0 is opaque, 127 is transparent
					if ($alpha < 127) {
						$new_alpha = 127 - (int) round((127 - $alpha) * $factor);
						imagesetpixel($stamp, $x, $y, ($new_alpha << 24) | ($rgba & 0xFFFFFF));
					}
				}
			}
		}

		imagesavealpha($stamp, true);
		$directory = ($temp_dir !== '' && is_dir($temp_dir) && is_writable($temp_dir)) ? $temp_dir : sys_get_temp_dir();
		$path = @tempnam($directory, 'sigwm');
		if ($path === false) {
			return false;
		}
		$png = $path.'.png';
		@unlink($path);
		$ok = imagepng($stamp, $png);
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($stamp);
		}
		return $ok ? $png : false;
	}

	/**
	* Draws a text on a transparent truecolor image.
	* @return \GdImage|resource|false
	*/
	private static function drawText(string $text, string $font_key, string $color) {
		if (!self::isTextSupported()) {
			return false;
		}
		$font = self::fontPath($font_key);
		if (!is_file($font)) {
			return false;
		}

		$size = 100.0;  // drawn large, then scaled down for quality
		$box = imagettfbbox($size, 0.0, $font, $text);
		if ($box === false) {
			return false;
		}
		$pad = 6;
		$left = min($box[0], $box[2], $box[4], $box[6]);
		$right = max($box[0], $box[2], $box[4], $box[6]);
		$top = min($box[1], $box[3], $box[5], $box[7]);
		$bottom = max($box[1], $box[3], $box[5], $box[7]);
		$w = (int) ($right - $left) + 2 * $pad;
		$h = (int) ($bottom - $top) + 2 * $pad;
		if ($w < 1 || $h < 1 || $w > 20000 || $h > 2000) {
			return false;
		}

		$img = imagecreatetruecolor($w, $h);
		if (!$img) {
			return false;
		}
		imagealphablending($img, false);
		imagesavealpha($img, true);
		imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
		imagealphablending($img, true);

		$hex = ltrim($color, '#');
		if (strlen($hex) === 3) {
			$hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
		}
		$ink = (int) imagecolorallocatealpha($img, (int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2)), 0);
		imagettftext($img, $size, 0.0, (int) ($pad - $left), (int) ($pad - $top), $ink, $font, $text);
		imagealphablending($img, false);
		return $img;
	}

	/**
	* Loads a logo from a PNG, JPEG, GIF or WebP file into a truecolor image with an alpha channel.
	* @return \GdImage|resource|false
	*/
	private static function loadImage(string $path) {
		switch (PerlimpinpinGalleryImageLibrary::detectFormat($path)) {
			case 'png': $src = @imagecreatefrompng($path); break;
			case 'jpg': $src = @imagecreatefromjpeg($path); break;
			case 'gif': $src = @imagecreatefromgif($path); break;
			case 'webp': $src = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false; break;
			default: $src = false;
		}
		if (!$src) {
			return false;
		}
		$w = imagesx($src);
		$h = imagesy($src);
		$img = imagecreatetruecolor($w, $h);
		if (!$img) {
			return false;
		}
		imagealphablending($img, false);
		imagesavealpha($img, true);
		imagefill($img, 0, 0, (int) imagecolorallocatealpha($img, 0, 0, 0, 127));
		imagecopy($img, $src, 0, 0, 0, 0, $w, $h);
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($src);
		}
		return $img;
	}
}

/** @template TImage of object */
class PerlimpinpinGalleryThumbnail extends PerlimpinpinGalleryThumbnailProperties {
	/** @var TImage */
	public $image;

	/** @param TImage $image */
	public function __construct(string $path, int $width, int $height, bool $crop, int $quality, object $image) {
		parent::__construct($path, $width, $height, $crop, $quality);
		$this->image = $image;
	}
}

/**
* Exposes an iterator interface to produce several thumbnail images from a single source.
* @template TImage of Imagick|Gmagick
* @implements Iterator<int,PerlimpinpinGalleryThumbnail<TImage>>
*/
class PerlimpinpinGalleryThumbnailIterator implements Iterator {
	/** @var TImage */
	private $image;
	/** @var TImage */
	private $thumbnail;
	/** @var list<PerlimpinpinGalleryThumbnailProperties> */
	private $params;
	/** @var int */
	private $position = 0;

	/**
	* @param TImage $image
	* @param list<PerlimpinpinGalleryThumbnailProperties> $params
	*/
	public function __construct(object $image, array $params) {
		$this->image = $image;
		$this->params = $params;
	}

	public function rewind(): void {
		// included for completeness but this iterator does not support rewinding
		$this->position = 0;
	}

	/** @return PerlimpinpinGalleryThumbnail<TImage> */
	public function current(): PerlimpinpinGalleryThumbnail {
		if ($this->position < count($this->params) - 1) {
			// make a copy because resampling in libraries ImageMagick and GraphicsMagick destroys the original image
			$this->thumbnail = clone $this->image;
		} else {
			// no need to make a copy because there will be no more operations
			$this->thumbnail = $this->image;
		}

		$source = $this->params[$this->position];
		return new PerlimpinpinGalleryThumbnail($source->path, $source->width, $source->height, $source->crop, $source->quality, $this->thumbnail);
	}

	public function key(): int {
		return $this->position;
	}

	public function next(): void {
		++$this->position;

		// depending on iteration position, destroys the original or a copy
		$this->thumbnail->destroy();
	}

	public function valid(): bool {
		return $this->position < count($this->params);
	}
}

class PerlimpinpinGalleryImageLibrary {
	/**
	* Determines the actual format of an image from its content rather than from its file name extension.
	* A PNG image saved with a *.jpg extension is thus read as PNG. Falls back to the extension if the content is not recognized.
	* @return string One of 'jpg', 'gif', 'png', 'webp', or the lowercase extension (with 'jpeg' normalized to 'jpg').
	*/
	public static function detectFormat(string $image_path): string {
		$size = @fsx::getimagesize($image_path);
		if ($size !== false && isset($size[2])) {
			switch ($size[2]) {
				case IMAGETYPE_JPEG: return 'jpg';
				case IMAGETYPE_GIF: return 'gif';
				case IMAGETYPE_PNG: return 'png';
				case IMAGETYPE_WEBP: return 'webp';
			}
		}
		$ext = strtolower(pathinfo($image_path, PATHINFO_EXTENSION));
		return $ext === 'jpeg' ? 'jpg' : $ext;
	}

	/**
	* Reads EXIF data from image data held in memory (no temporary file, no data URI).
	* @param string $blob Raw image data.
	* @return array<string,mixed>|false EXIF data, or false if none can be read.
	*/
	protected static function readExifFromBlob(string $blob) {
		$stream = fopen('php://memory', 'r+b');
		if ($stream === false) {
			return false;
		}
		fwrite($stream, $blob);
		rewind($stream);
		$exif = @exif_read_data($stream);
		fclose($stream);
		return $exif;
	}

	/**
	* Available memory computed from total memory and memory usage.
	* @return int|false Available memory in bytes or `false` if it cannot be determined.
	*/
	protected static function memory_get_available() {
		/** @var ?int */
		static $limit = null;  // value of php.ini configuration directive memory_limit in bytes
		if (!isset($limit)) {
			$ini_limit = trim(ini_get('memory_limit'));
			if (empty($ini_limit)) {  // no limit set
				$limit = false;
			} elseif (is_numeric($ini_limit)) {
				$limit = (int) $ini_limit;
			} else {
				$limit = (int) substr($ini_limit, 0, -1);
				switch (strtolower(substr($ini_limit, -1))) {
					case 'g':
						$limit *= 1024;
					case 'm':
						$limit *= 1024;
					case 'k':
						$limit *= 1024;
				}
			}
		}

		if ($limit !== false) {
			if ($limit < 0) {
				return false;  // no memory upper limit set in php.ini
			} else {
				return $limit - memory_get_usage(true);
			}
		} else {
			return false;
		}
	}

	/**
	* Generates a thumbnail image for an original image.
	* @param string $image_path The full path to the image file.
	* @param list<PerlimpinpinGalleryThumbnailProperties> $output_params
	* @return bool True on success, false on failure.
	*/
	public function createRealThumbnail(string $image_path, array $output_params): bool {
		throw new PerlimpinpinGalleryImageLibraryUnavailableException();
	}

	/**
	* Generates a watermarked image for an original image.
	* @param string $image_path The full path to the image to place a watermark into.
	* @param string $watermark_path The full path to the image to use as a watermark.
	* @param string $watermarked_image_path The full path where the watermarked image should be written.
	* @param PerlimpinpinGalleryWatermarkProperties $params Watermark configuration.
	*/
	public function createRealWatermarked(string $image_path, string $watermark_path, string $watermarked_image_path, PerlimpinpinGalleryWatermarkProperties $params): bool {
		throw new PerlimpinpinGalleryImageLibraryUnavailableException();
	}

	/**
	* Generates a thumbnail image for an original image.
	* @param string $image_path The full path to the image file.
	* @param list<PerlimpinpinGalleryThumbnailProperties> $output_params
	* @return bool True on success, false on failure.
	*/
	public function createThumbnail(string $image_path, array $output_params): bool {
		if ('svg' != strtolower(pathinfo($image_path, PATHINFO_EXTENSION))) {
			return $this->createRealThumbnail($image_path, $output_params);
		} else {
			foreach ($output_params as $item) {
				copy($image_path, $item->path);
			}
			return true;
		}
	}

	/**
	* Generates a watermarked image for an original image.
	* @param string $image_path The full path to the image to place a watermark into.
	* @param string $watermark_path The full path to the image to use as a watermark.
	* @param string $watermarked_image_path The full path where the watermarked image should be written.
	* @param PerlimpinpinGalleryWatermarkProperties $params Watermark configuration.
	*/
	public function createWatermarked(string $image_path, string $watermark_path, string $watermarked_image_path, PerlimpinpinGalleryWatermarkProperties $params): bool {
		if ('svg' != strtolower(pathinfo($image_path, PATHINFO_EXTENSION))) {
			return $this->createRealWatermarked($image_path, $watermark_path, $watermarked_image_path, $params);
		} else {
			copy($image_path, $watermarked_image_path);
			return true;
		}
	}

	public static function instantiate(string $library): PerlimpinpinGalleryImageLibrary {
		if ($library == 'default') {
			if (is_imagick_supported()) {
				$library = 'imagick';
			} elseif (is_gmagick_supported()) {
				$library = 'gmagick';
			} elseif (is_gd_supported()) {
				$library = 'gd';
			} else {
				$library = 'none';
			}
		}
		switch ($library) {
			case 'gd':
				if (is_gd_supported()) {
					return new PerlimpinpinGalleryImageLibraryGD();
				}
				break;
			case 'gmagick':
				if (is_gmagick_supported()) {
					return new PerlimpinpinGalleryImageLibraryGmagick();
				}
				break;
			case 'imagick':
				if (is_imagick_supported()) {
					return new PerlimpinpinGalleryImageLibraryImagick();
				}
				break;
		}
		return new PerlimpinpinGalleryImageLibrary();  // all operations will throw an image library unavailable exception
	}

	/**
	* Checks whether sufficient memory is available to load and process an image.
	*/
	protected function checkMemory(string $image_path): void {
		$memory_available = self::memory_get_available();
		if ($memory_available !== false) {
			$image_data = fsx::getimagesize($image_path);
			if ($image_data === false) {
				return;
			}
			if (!isset($image_data['channels'])) {  // assume RGB (i.e. 3 channels)
				$image_data['channels'] = 3;
			}
			if (!isset($image_data['bits'])) {  // assume 8 bits per channel
				$image_data['bits'] = 8;
			}

			$memory_required = (int)ceil($image_data[0] * $image_data[1] * $image_data['channels'] * $image_data['bits'] / 8);

			$safety_factor = 1.8;  // not all available memory can be consumed in order to ensure safe operations, safety factor is an empirical value
			if ($safety_factor * $memory_required >= $memory_available) {
				throw new PerlimpinpinGalleryOutOfMemoryException($memory_required, $memory_available, $image_path);
			}
		}
	}

	/**
	* Computes the coordinates where a watermark image is to be placed within a target image.
	* @param PerlimpinpinGalleryWatermarkProperties $params Watermark parameters.
	* @param int $width Width of the target image.
	* @param int $height Height of the target image.
	* @param int $w Width of the watermark image.
	* @param int $h Height of the watermark image.
	* @return array{int,int} The computed coordinates (x, y) for placing the watermark.
	*/
	protected function computeCoordinates(PerlimpinpinGalleryWatermarkProperties $params, int $width, int $height, int $w, int $h): array {
		$position = $params->position;
		$x = $params->x;
		$y = $params->y;
		$center_x = (int) floor(($width - $w) / 2);
		$center_y = (int) floor(($height - $h) / 2);
		switch ($position) {
			case 'nw': break;
			case 'n':  $x = $center_x; break;
			case 'ne': $x = $width - $w - $x; break;
			case 'w':  $y = $center_y; break;
			case 'c':  $x = $center_x; $y = $center_y; break;
			case 'e':  $y = $center_y; $x = $width - $w - $x; break;
			case 'sw': $y = $height - $h - $y; break;
			case 's':  $x = $center_x; $y = $height - $h - $y; break;
			case 'se': $x = $width - $w - $x; $y = $height - $h - $y; break;
			default:   $y = $height - $h - $y; break;
		}
		return array($x, $y);
	}
}

class PerlimpinpinGalleryImageLibraryGD extends PerlimpinpinGalleryImageLibrary {
	/**
	* Creates an in-memory image from a local or remote image.
	* @param string $image_path The absolute path to a local image or the URL to a remote image.
	* @return GdImage|false The image object in memory, or `false` on failure.
	*/
	private static function imageFromFile(string $image_path, ?int &$orientation = null) {
		$ext = PerlimpinpinGalleryImageLibrary::detectFormat($image_path);
		switch ($ext) {
			case 'jpg':
				$image = @fsx::imagecreatefromjpeg($image_path);
				break;
			case 'gif':
				$image = @fsx::imagecreatefromgif($image_path);
				break;
			case 'png':
				$image = @fsx::imagecreatefrompng($image_path);
				break;
			case 'webp':
				$image = @fsx::imagecreatefromwebp($image_path);
				break;
			default:
				$image = false;  // missing or unrecognized format
				break;
		}

		if ($image !== false && $ext === 'jpg' && function_exists('exif_read_data') && func_num_args() > 1) {
			$exif = @exif_read_data($image_path, 'IFD0');
			if (isset($exif['Orientation']) && is_int($exif['Orientation']) && $exif['Orientation'] !== 0) {
				$orientation = $exif['Orientation'];
			}
		}

		return $image;
	}

	/**
	* Exports an in-memory image to a local image file.
	* @param string $image_path The absolute path to a local image.
	* @param GdImage $image In-memory image to export.
	* @param int $quality Quality measure between 0 and 100 for JPEG and WEBP compression.
	*/
	private static function imageToFile(string $image_path, $image, int $quality): bool {
		$ext = strtolower(pathinfo($image_path, PATHINFO_EXTENSION));
		PerlimpinpinGalleryTimer::spendEncoding($ext);  // at most about 12 AVIF or 32 WebP images per page load
		switch ($ext) {
			case 'jpg': case 'jpeg':
				return fsx::imagejpeg($image, $image_path, $quality);
			case 'gif':
				return fsx::imagegif($image, $image_path);
			case 'png':
				return fsx::imagepng($image, $image_path, 9);
			case 'webp':
				return fsx::imagewebp($image, $image_path, $quality);
			case 'avif':
				if (!function_exists('imageavif')) {
					return false;
				}
				// AVIF encoding is slow: stop cleanly (the page can be reloaded to continue) rather than hit the PHP time limit
				PerlimpinpinGalleryTimer::checkpoint(6);
				return @imageavif($image, $image_path, $quality, 9);  // speed 9 (0 = slowest, 10 = fastest)
			default:
				return false;  // missing or unrecognized extension
		}
	}

	/**
	* Gets orientation-aware image dimensions.
	* @param ?int $orientation Orientation of the image resource with values 1 to 8 corresponding to the EXIF "Orientation tag"; 0 denotes unknown.
	* @param int<1,max> $image_w Image width, as per pixel data.
	* @param int<1,max> $image_h Image height, as per pixel data.
	* @return array{int<1,max>,int<1,max>} A two-element array of orientation-aware width and height.
	*/
	private static function getOrientationDimensions(?int $orientation, int $image_w, int $image_h): array {
		$orientation_w = $image_w;
		$orientation_h = $image_h;
		switch ($orientation) {
			case 5: case 6: case 7: case 8:  // image is transposed
				$orientation_w = $image_h;
				$orientation_h = $image_w;
				break;
			default:  // image is not transposed
		}
		return array($orientation_w, $orientation_h);
	}

	/**
	* Flips and/or rotates an image to match the original camera orientation.
	* @param GdImage $image A GD image handle.
	* @param ?int $orientation Orientation of the image resource with values 1 to 8 corresponding to the EXIF "Orientation tag"; 0 denotes unknown.
	* @return bool True on success.
	*/
	private static function normalizeOrientation(&$image, ?int $orientation): bool {
		$result = true;
		switch ($orientation) {
			case 1:  // do nothing
				break;
			case 2:  // flip horizontally
				imageflip($image, IMG_FLIP_HORIZONTAL);
				break;
			case 3:  // rotate by 180 degrees
				imageflip($image, IMG_FLIP_BOTH);
				break;
			case 4:  // flip vertically
				imageflip($image, IMG_FLIP_VERTICAL);
				break;
			case 5:  // transpose (flip vertically and rotate clockwise by 90 degrees)
				imageflip($image, IMG_FLIP_VERTICAL);
				$result = image_rotate_in_place($image, 270);
				break;
			case 6:  // rotate clockwise by 90 degrees
				$result = image_rotate_in_place($image, 270);
				break;
			case 7:  // transverse (flip vertically and rotate counter-clockwise by 90 degrees)
				imageflip($image, IMG_FLIP_VERTICAL);
				$result = image_rotate_in_place($image, 90);
				break;
			case 8:  // rotate counter-clockwise by 90 degrees
				$result = image_rotate_in_place($image, 90);
				break;
		}
		return $result;
	}

	/**
	* Determines whether an image is an animated GIF image.
	*/
	public static function isAnimated(string $image_path): bool {
		if ('gif' != strtolower(pathinfo($image_path, PATHINFO_EXTENSION))) {
			return false;  // only GIF format supports animation
		}
		$content = file_get_contents($image_path);
		if ($content === false) {
			return false;
		}
		// a Graphic Control Extension block (0x00 0x21 0xF9 0x04, 4 data bytes, 0x00 terminator)
		// followed by an Image Descriptor (0x2C) or another extension (0x21) indicates multiple frames
		$signature = chr(0).chr(0x21).chr(0xF9).chr(4);
		$offset = 0;
		while (($pos = strpos($content, $signature, $offset)) !== false) {
			if (strlen($content) > $pos + 9 && ord($content[$pos + 8]) === 0 && in_array(ord($content[$pos + 9]), [0x2C, 0x21], true)) {
				return true;
			}
			$offset = $pos + 1;
		}
		return false;
	}

	/**
	* Generates a thumbnail image for an original image.
	* @param string $image_path The full path to the image file.
	* @param list<PerlimpinpinGalleryThumbnailProperties> $output_params
	* @return bool True on success, false on failure.
	*/
	public function createRealThumbnail(string $image_path, array $output_params): bool {
		// check memory requirement for operation
		$this->checkMemory($image_path);

		if (self::isAnimated($image_path) && ($content = fsx::file_get_contents($image_path)) !== false) {
			// get GIF animation sequence
			$gifDecoder = new PerlimpinpinGalleryGifDecoder($content);
			$delays_between_frames = $gifDecoder->GIFGetDelays();
			$loop_count = $gifDecoder->GIFGetLoop();
			$disposal = 0;  // $gifDecoder->GIFGetDisposal()[0]
			$transparent_red = $gifDecoder->GIFGetTransparentR();
			$transparent_green = $gifDecoder->GIFGetTransparentG();
			$transparent_blue = $gifDecoder->GIFGetTransparentB();

			foreach ($output_params as $item) {
				// re-scale each frame of the animated image
				$target_frames = array();
				foreach ($gifDecoder->GIFGetFrames() as $source_frame) {
					// convert string data into an image resource
					$source_image = imagecreatefromstring($source_frame);
					if (!$source_image) {
						continue;
					}

					// re-scale a single frame
					$target_image = $this->getThumbnailFromResource($source_image, null, $item->width, $item->height, $item->crop, $item->quality);

					if ($target_image) {
						// convert image resource into a string
						ob_start();
						imagegif($target_image);
						$target_frames[] = ob_get_clean();

						// release image resource
						if (version_compare(PHP_VERSION, '8.0', '<')) {
							imagedestroy($target_image);
						}
					}

					// release image resource
					if (version_compare(PHP_VERSION, '8.0', '<')) {
						imagedestroy($source_image);
					}
				}

				// build an animated frames array from separate frames
				try {
					$gifEncoder = new PerlimpinpinGalleryGifEncoder(
						$target_frames,
						$delays_between_frames, $loop_count, $disposal,
						$transparent_red, $transparent_green, $transparent_blue
					);
				} catch (PerlimpinpinGalleryGifEncoderException $e) {
					throw new PerlimpinpinGalleryImageFormatException($image_path);
				}

				// save the animation in a single file
				fsx::file_put_contents($item->path, $gifEncoder->GetAnimation());
			}

			unset($gifDecoder);
			return true;
		} else {
			// load image from file
			$source_img = self::imageFromFile($image_path, $orientation);
			if (!$source_img) {
				return false;  // could not create image from file
			}

			$result = true;
			foreach ($output_params as $item) {
				$result = $result && $this->createThumbnailFromResource($source_img, $orientation, $item->path, $item->width, $item->height, $item->crop, $item->quality);
			}

			if (version_compare(PHP_VERSION, '8.0', '<')) {
				imagedestroy($source_img);
			}
			return $result;
		}
	}

	/**
	* @param GdImage $source_img
	* @param ?int $orientation Orientation tag; `null` denotes unknown.
	* @param string $thumb_path Path to save the generated thumbnail.
	* @param int<1,max> $thumb_w Desired thumbnail width.
	* @param int<1,max> $thumb_h Desired thumbnail height.
	* @param bool $crop Whether to crop the image to fit the dimensions.
	* @param int<0,100> $quality JPEG quality for the thumbnail.
	* @return bool `true` on success, `false` on failure.
	*/
	public function createThumbnailFromResource($source_img, ?int $orientation, string $thumb_path, int $thumb_w, int $thumb_h, bool $crop = true, int $quality = 85): bool {
		// process image
		$thumb_img = $this->getThumbnailFromResource($source_img, $orientation, $thumb_w, $thumb_h, $crop, $quality);
		if (!$thumb_img) {
			return false;
		}

		// save image to file
		$result = self::imageToFile($thumb_path, $thumb_img, $quality);
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($thumb_img);
		}
		return $result;
	}

	/**
	* Creates a thumbnail image from a source image.
	*
	* @param GdImage $source_img The image handle to serve as source.
	* @param ?int $orientation Orientation tag; null denotes unknown.
	* @param int<1,max> $expected_w The desired thumbnail width.
	* @param int<1,max> $expected_h The desired thumbnail height.
	* @return GdImage|false
	*/
	private function getThumbnailFromResource($source_img, ?int $orientation, int $expected_w, int $expected_h, bool $crop = true, int $quality = 85) {
		// set intermediate dimensions for target image, taking into account original image orientation
		list($thumb_w, $thumb_h) = self::getOrientationDimensions($orientation, $expected_w, $expected_h);

		// get dimensions for cropping and resizing
		$orig_w = imagesx($source_img);
		$orig_h = imagesy($source_img);

		if (false && $thumb_w >= $orig_w && $thumb_h >= $orig_h) {  // nothing to do  // @phpstan-ignore booleanAnd.alwaysFalse, booleanAnd.leftAlwaysFalse
			$thumb_img = $source_img;
		} else {
			$ratio_orig = $orig_w / $orig_h;  // width-to-height ratio of original image
			if ($crop) {  // resize with automatic centering, crop image if necessary
				$ratio_thumb = $thumb_w / $thumb_h;  // width-to-height ratio of thumbnail image
				if ($ratio_thumb > $ratio_orig) {  // crop top and bottom
					$zoom = $orig_w / $thumb_w;  // zoom factor of original image w.r.t. thumbnail
					$crop_h = (int) floor($zoom * $thumb_h);
					$crop_w = $orig_w;
					$crop_x = 0;
					$crop_y = (int) floor(0.5 * ($orig_h - $crop_h));
				} else {  // crop left and right
					$zoom = $orig_h / $thumb_h;  // zoom factor of original image w.r.t. thumbnail
					$crop_h = $orig_h;
					$crop_w = (int) floor($zoom * $thumb_w);
					$crop_x = (int) floor(0.5 * ($orig_w - $crop_w));
					$crop_y = 0;
				}
			} else {  // resize with fitting larger dimension, do not crop image
				$crop_w = $orig_w;
				$crop_h = $orig_h;
				$crop_x = 0;
				$crop_y = 0;
				if (!$thumb_w) {  // width unspecified  // @phpstan-ignore booleanNot.alwaysFalse (Unused but included for completeness)
					$zoom = $orig_h / $thumb_h;
					$thumb_w = (int) floor($orig_w / $zoom);
				} elseif (!$thumb_h) {  // height unspecified  // @phpstan-ignore booleanNot.alwaysFalse (Unused but included for completeness)
					$zoom = $orig_w / $thumb_w;
					$thumb_h = (int) floor($orig_h / $zoom);
				} elseif ($thumb_w / $thumb_h > $ratio_orig) {  // fit height
					$zoom = $orig_h / $thumb_h;
					$thumb_w = (int) floor($orig_w / $zoom);
				} else {  // fit width
					$zoom = $orig_w / $thumb_w;
					$thumb_h = (int) floor($orig_h / $zoom);
				}

				// formula above may produce zero width or height for extremely narrow and extremely elongated images
				if ($thumb_w < 1) {
					$thumb_w = 1;  // any image must be at least 1px wide
				}
				if ($thumb_h < 1) {
					$thumb_h = 1;  // any image must be at least 1px tall
				}
			}

			// create resource for thumbnail image
			$thumb_img = imagecreatetruecolor($thumb_w, $thumb_h);

			// set transparency for a palette image
			if (!imageistruecolor($source_img) && ($transparent_index = imagecolortransparent($source_img)) >= 0) {
				// convert index transparency to color (alpha channel) transparency
				if (imagecolorstotal($source_img) > $transparent_index) {  // transparent color is in palette
					$transparent_rgba = imagecolorsforindex($source_img, $transparent_index);
				} else {  // use white as transparent background color
					$transparent_rgba = array('red' => 255, 'green' => 255, 'blue' => 255);
				}

				// fill image with transparent color
				$transparent_color = imagecolorallocate($thumb_img, $transparent_rgba['red'], $transparent_rgba['green'], $transparent_rgba['blue']);
				if ($transparent_color !== false) {
					imagecolortransparent($thumb_img, $transparent_color);
					imagefilledrectangle($thumb_img, 0, 0, $thumb_w, $thumb_h, $transparent_color);
					imagecolordeallocate($thumb_img, $transparent_color);
				}
			}

			// set alpha blending mode
			$result = true;
			if (imageistruecolor($source_img)) {
				imagealphablending($thumb_img, false);
				imagesavealpha($thumb_img, true);
			}

			// re-sample image into thumbnail size
			if (imageistruecolor($source_img)) {
				// use re-sample for true color images (e.g. PNG, JPEG)
				imagecopyresampled($thumb_img, $source_img, 0, 0, $crop_x, $crop_y, $thumb_w, $thumb_h, $crop_w, $crop_h);
			} else {
				// use re-size for palette images (e.g. GIF)
				imagecopyresized($thumb_img, $source_img, 0, 0, $crop_x, $crop_y, $thumb_w, $thumb_h, $crop_w, $crop_h);

				// convert true color thumbnail image to match palette source image
				$result = imagetruecolortopalette($thumb_img, false, imagecolorstotal($source_img));
			}

			// flip and/or rotate target image to match original image orientation
			$result = $result && self::normalizeOrientation($thumb_img, $orientation);

			if ($result === false) {
				if (version_compare(PHP_VERSION, '8.0', '<')) {
					imagedestroy($thumb_img);
				}
				return false;
			}
		}

		return $thumb_img;
	}

	/** {@inheritdoc} */
	public function createRealWatermarked(string $image_path, string $watermark_path, string $watermarked_image_path, PerlimpinpinGalleryWatermarkProperties $params): bool {
		if (self::isAnimated($image_path)) {
			throw new PerlimpinpinGalleryImageProcessingException("A watermark cannot be applied to animated images.");
		}

		// check memory requirement for operation
		$this->checkMemory($image_path);

		// load watermark image
		$watermark_img = self::imageFromFile($watermark_path);
		if (!$watermark_img) {
			return false;  // could not create image from file
		}

		// load image
		$source_img = self::imageFromFile($image_path, $orientation);
		if (!$source_img) {
			return false;  // could not create image from file
		}

		// get image dimensions, taking into account camera orientation
		list($width, $height) = self::getOrientationDimensions($orientation, imagesx($source_img), imagesy($source_img));

		// flip and/or rotate target image to match original image orientation
		$result = self::normalizeOrientation($source_img, $orientation);

		// get target location for watermark image
		$w = imagesx($watermark_img);
		$h = imagesy($watermark_img);
		list($x, $y) = $this->computeCoordinates($params, $width, $height, $w, $h);

		// super-impose watermark
		imagecopy($source_img, $watermark_img, $x, $y, 0, 0, $w, $h);
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($watermark_img);
		}

		$result = $result && self::imageToFile($watermarked_image_path, $source_img, $params->quality);
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($source_img);
		}
		return $result;
	}
}

class PerlimpinpinGalleryImageLibraryImagick extends PerlimpinpinGalleryImageLibrary {
	private static function isAnimated(Imagick $image): bool {
		$frames = 0;
		foreach ($image as $i) {
			$frames++;
			if ($frames > 1) {
				return true;
			}
		}
		return false;
	}

	private static function getImageOrientation(Imagick $image): ?int {
		if (method_exists($image, 'getImageOrientation')) {  // @phpstan-ignore function.alreadyNarrowedType
			return $image->getImageOrientation();
		} elseif (function_exists('exif_read_data')) {
			$filepath = $image->getImageFilename();
			if (empty($filepath)) {
				$exif = self::readExifFromBlob($image->getImageBlob());
			} else {
				$exif = @exif_read_data($filepath);
			}
			return isset($exif['Orientation']) && is_int($exif['Orientation']) ? $exif['Orientation'] : null;
		} else {
			return 0;
		}
	}

	/**
	* Flips and/or rotates an image to match the original camera orientation.
	* @param Imagick $image An ImageMagick image object.
	* @param ?int $orientation Orientation of the image resource with values 1 to 8 corresponding to the EXIF "Orientation tag"; 0 denotes unknown.
	* @return bool True on success.
	*/
	private static function normalizeOrientation($image, ?int $orientation): bool {
		$result = true;
		if (!empty($orientation)) {
			switch ($orientation) {
				case 1:  // do nothing
					break;
				case 2:  // flip horizontally
					$result = $image->flopImage();
					break;
				case 3:  // rotate by 180 degrees
					$result = $image->flipImage() && $image->flopImage();
					break;
				case 4:  // flip vertically
					$result = $image->flipImage();
					break;
				case 5:  // transpose (flip vertically and rotate clockwise by 90 degrees)
					$result = $image->transposeImage();
					break;
				case 6:  // rotate clockwise by 90 degrees
					$result = $image->rotateImage(new ImagickPixel(), 90);
					break;
				case 7:  // transverse (flip vertically and rotate counter-clockwise by 90 degrees)
					$result = $image->transverseImage();
					break;
				case 8:  // rotate counter-clockwise by 90 degrees
					$result = $image->rotateImage(new ImagickPixel(), -90);
					break;
			}

			// @phpstan-ignore function.alreadyNarrowedType, function.alreadyNarrowedType
			if (method_exists($image, 'getImageOrientation') && method_exists($image, 'setImageOrientation')) {
				if ($image->getImageOrientation()) {
					$result = $result && $image->setImageOrientation(1);
				}
			}
		}
		return $result;
	}

	public function createRealThumbnail(string $image_path, array $output_params): bool {
		$result = true;
		try {
			$original_image = new Imagick($image_path);

			// remove all EXIF data but keep ICC profile (which causes richer colors)
			$profiles = $original_image->getImageProfiles('icc', true);
			$original_image->stripImage();
			if (isset($profiles['icc']) && is_string($profiles['icc'])) {
				$original_image->profileImage('icc', $profiles['icc']);
			}

			// get iterator over output parameters that clones source image on demand
			$iterator = new PerlimpinpinGalleryThumbnailIterator($original_image, $output_params);

			if (self::isAnimated($original_image)) {
				foreach ($iterator as $item) {
					// loop through the frames
					foreach ($item->image as $frame) {
						if ($item->crop) {  // resize with automatic centering, crop frame if necessary
							$frame->cropThumbnailImage($item->width, $item->height);
						} else {  // resize with fitting larger dimension, do not crop frame
							$frame->thumbnailImage($item->width, $item->height, true);
						}
						$frame->setImagePage($item->width, $item->height, 0, 0);
					}

					PerlimpinpinGalleryTimer::spendEncoding(pathinfo($item->path, PATHINFO_EXTENSION));
					// write animated image to disk
					$result = $result && $item->image->writeImages($item->path, true);
				}
			} else {
				// get image orientation
				$orientation = self::getImageOrientation($original_image);

				// set compression target
				foreach ($iterator as $item) {
					$item->image->setImageCompressionQuality($item->quality);

					// resize standard (non-animated) image
					if ($item->crop) {  // resize with automatic centering, crop image if necessary
						$result = $result && $item->image->cropThumbnailImage($item->width, $item->height);
					} else {  // resize with fitting larger dimension, do not crop image
						$result = $result && $item->image->thumbnailImage($item->width, $item->height, true);
					}

					// flip and/or rotate target image to match original image orientation
					$result = $result && self::normalizeOrientation($item->image, $orientation);

					PerlimpinpinGalleryTimer::spendEncoding(pathinfo($item->path, PATHINFO_EXTENSION));
					// write standard image to disk
					$result = $result && $item->image->writeImage($item->path);
				}
			}
		} catch (ImagickException $exception) {
			throw new PerlimpinpinGalleryImageProcessingException($exception->getMessage());
		}
		return $result;
	}

	/** {@inheritdoc} */
	public function createRealWatermarked(string $image_path, string $watermark_path, string $watermarked_image_path, PerlimpinpinGalleryWatermarkProperties $params): bool {
		$result = true;
		try {
			// load target image
			$image = new Imagick($image_path);

			// flip and/or rotate target image to match original image orientation
			$orientation = self::getImageOrientation($image);
			$result = self::normalizeOrientation($image, $orientation);

			// load watermark image
			$watermark = new Imagick($watermark_path);
			$geometry = $watermark->getImageGeometry();
			$w = $geometry['width'];
			$h = $geometry['height'];

			// calculate coordinates of watermark within target image bounds
			$geometry = $image->getImageGeometry();
			$width = $geometry['width'];
			$height = $geometry['height'];
			list($x, $y) = $this->computeCoordinates($params, $width, $height, $w, $h);

			// super-impose watermark on target image
			$result = $result && $image->compositeImage($watermark, Imagick::COMPOSITE_DEFAULT, $x, $y);
			$watermark->destroy();

			// apply the JPEG/WebP quality set by the user (other formats are lossless)
			if (in_array(strtolower(pathinfo($watermarked_image_path, PATHINFO_EXTENSION)), array('jpg', 'jpeg', 'webp', 'avif'), true)) {
				$image->setImageCompressionQuality($params->quality);
			}

			PerlimpinpinGalleryTimer::spendEncoding(pathinfo($watermarked_image_path, PATHINFO_EXTENSION));
			// write target image to disk
			$result = $result && $image->writeImage($watermarked_image_path);
			$image->destroy();
		} catch (ImagickException $exception) {
			throw new PerlimpinpinGalleryImageProcessingException($exception->getMessage());
		}
		return $result;
	}
}

class PerlimpinpinGalleryImageLibraryGmagick extends PerlimpinpinGalleryImageLibrary {
	/**
	* Returns image EXIF orientation.
	* @param Gmagick $image A Gmagick image object.
	* @return ?int Orientation of the image resource with values 1 to 8 corresponding to the EXIF "Orientation tag"; 0 denotes unknown.
	*/
	private static function getImageOrientation($image): ?int {
		if (function_exists('exif_read_data')) {
			$filepath = $image->getFilename();
			if (empty($filepath)) {
				/** @var string */
				$blob = $image->getImageBlob();  // @phpstan-ignore method.notFound (Method exists but is undocumented in PHP)
				$exif = PerlimpinpinGalleryImageLibrary::readExifFromBlob($blob);
			} else {
				$exif = @exif_read_data($filepath);
			}
			return isset($exif['Orientation']) && is_int($exif['Orientation']) ? $exif['Orientation'] : null;
		} else {
			return 0;
		}
	}

	/**
	* Flips and/or rotates an image to match the original camera orientation.
	* @param Gmagick $image A Gmagick image object.
	* @param ?int $orientation Orientation of the image resource with values 1 to 8 corresponding to the EXIF "Orientation tag"; 0 denotes unknown.
	*/
	private static function normalizeOrientation($image, ?int $orientation): void {
		if (!empty($orientation)) {
			switch ($orientation) {
				case 1:  // do nothing
					break;
				case 2:  // flip horizontally
					$image->flopImage();
					break;
				case 3:  // rotate by 180 degrees
					$image->flipImage();
					$image->flopImage();
					break;
				case 4:  // flip vertically
					$image->flipImage();
					break;
				case 5:  // transpose (flip vertically and rotate clockwise by 90 degrees)
					$image->flipImage();
					$image->rotateImage(new GmagickPixel(), -90);
					break;
				case 6:  // rotate clockwise by 90 degrees
					$image->rotateImage(new GmagickPixel(), 90);
					break;
				case 7:  // transverse (flip vertically and rotate counter-clockwise by 90 degrees)
					$image->flipImage();
					$image->rotateImage(new GmagickPixel(), 90);
					break;
				case 8:  // rotate counter-clockwise by 90 degrees
					$image->rotateImage(new GmagickPixel(), -90);
					break;
			}

			// reset orientation to default
			$image->stripImage();
		}
	}

	public function createRealThumbnail(string $image_path, array $output_params): bool {
		try {
			// read source image from disk
			$original_image = new Gmagick();
			$original_image->readImage($image_path);

			// get image orientation
			$orientation = self::getImageOrientation($original_image);

			// get iterator over output parameters that clones source image on demand
			$iterator = new PerlimpinpinGalleryThumbnailIterator($original_image, $output_params);

			foreach ($iterator as $item) {
				$image = $item->image;
				$image->setCompressionQuality($item->quality);

				if ($item->crop) {  // resize with automatic centering, crop image if necessary
					$image->cropThumbnailImage($item->width, $item->height);
				} else {  // resize with fitting larger dimension, do not crop image
					$image->thumbnailImage($item->width, $item->height, true);
				}

				// flip and/or rotate target image to match original image orientation
				self::normalizeOrientation($image, $orientation);

				PerlimpinpinGalleryTimer::spendEncoding(pathinfo($item->path, PATHINFO_EXTENSION));
				// write target image to disk
				$image->writeImage($item->path);
			}
		} catch (GmagickException $exception) {
			throw new PerlimpinpinGalleryImageProcessingException($exception->getMessage());
		}

		return true;
	}

	/** {@inheritdoc} */
	public function createRealWatermarked(string $image_path, string $watermark_path, string $watermarked_image_path, PerlimpinpinGalleryWatermarkProperties $params): bool {
		try {
			// load target image
			$image = new Gmagick();
			$image->readImage($image_path);

			// flip and/or rotate target image to match original image orientation
			$orientation = self::getImageOrientation($image);
			self::normalizeOrientation($image, $orientation);

			// load watermark image
			$watermark = new Gmagick();
			$watermark->readImage($watermark_path);
			$width = $watermark->getImageWidth();
			$height = $watermark->getImageHeight();

			// calculate coordinates of watermark within target image bounds
			list($x, $y) = $this->computeCoordinates($params, $image->getImageWidth(), $image->getImageHeight(), $width, $height);

			// super-impose watermark on target image
			$image->compositeImage($watermark, Gmagick::COMPOSITE_DEFAULT, $x, $y);
			$watermark->destroy();

			// apply the JPEG/WebP quality set by the user (other formats are lossless)
			if (in_array(strtolower(pathinfo($watermarked_image_path, PATHINFO_EXTENSION)), array('jpg', 'jpeg', 'webp', 'avif'), true)) {
				$image->setCompressionQuality($params->quality);
			}

			PerlimpinpinGalleryTimer::spendEncoding(pathinfo($watermarked_image_path, PATHINFO_EXTENSION));
			// write target image to disk
			$image->writeImage($watermarked_image_path);
			$image->destroy();
		} catch (GmagickException $exception) {
			throw new PerlimpinpinGalleryImageProcessingException($exception->getMessage());
		}

		return true;
	}
}

class PerlimpinpinGalleryGifDecoder {
	/** @var int */
	private $GIF_TransparentR = -1;
	/** @var int */
	private $GIF_TransparentG = -1;
	/** @var int */
	private $GIF_TransparentB = -1;
	/** @var int<0,255> */
	private $GIF_TransparentI = 0;
	/** @var array<int<0,255>> */
	private $GIF_buffer = array();
	/** @var array<string> */
	private $GIF_arrays = array();
	/** @var array<int<0,max>> */
	private $GIF_delays = array();
	/** @var array<int<0,max>> */
	private $GIF_dispos = array();  // spellchecker: disable-line
	/** @var string */
	private $GIF_stream = "";
	/** @var string */
	private $GIF_string = "";
	/** @var int */
	private $GIF_bfseek = 0;  // spellchecker: disable-line
	/** @var int */
	private $GIF_anloop = 0;  // spellchecker: disable-line
	/** @var array<int<0,255>> */
	private $GIF_screen = array();
	/** @var array<int<0,255>> */
	private $GIF_global = array();
	/** @var bool */
	private $GIF_sorted;
	/** @var int<0,255> */
	private $GIF_colorS;
	/** @var int<0,255> */
	private $GIF_colorC;
	/** @var int<0,255> */
	private $GIF_colorF;

	/**
	* Decodes an animated GIF image into a sequence of frames.
	*
	* @param string $GIF_pointer Binary data of an animated GIF image.
	*/
	public function __construct(string $GIF_pointer) {
		$this->GIF_stream = $GIF_pointer;
		self::GIFGetByte(6);
		self::GIFGetByte(7);
		$this->GIF_screen = $this->GIF_buffer;
		$this->GIF_colorF = ($this->GIF_buffer[4] & 0x80) ? 1 : 0;
		$this->GIF_sorted = ($this->GIF_buffer[4] & 0x08) !== 0;
		$this->GIF_colorC = $this->GIF_buffer[4] & 0x07;
		$this->GIF_colorS = 2 << $this->GIF_colorC;  // @phpstan-ignore assign.propertyType
		if ($this->GIF_colorF == 1) {
			self::GIFGetByte(3 * $this->GIF_colorS);
			$this->GIF_global = $this->GIF_buffer;
		}
		for ($cycle = 1; $cycle; ) {
			if (self::GIFGetByte(1)) {
				switch ($this->GIF_buffer[0]) {
				case 0x21:  // character "!" indicates an extension block
					self::GIFReadExtensions();
					break;
				case 0x2C:  // character "," indicates an image
					self::GIFReadDescriptor();
					break;
				case 0x3B:  // character ";" should be the last byte of file
					$cycle = 0;
					break;
				}
			} else {
				$cycle = 0;
			}
		}
	}

	private function GIFReadExtensions(): void {
		self::GIFGetByte(1);  // Graphic Control Label
		if ($this->GIF_buffer[0] == 0xff) {
			for (;;) {
				self::GIFGetByte(1);
				if (($u = $this->GIF_buffer[0]) == 0x00) {  // @phpstan-ignore equal.alwaysFalse
					break;
				}
				self::GIFGetByte($u);
				if ($u == 0x03) {  // @phpstan-ignore equal.alwaysFalse
					$this->GIF_anloop = ($this->GIF_buffer[1] | $this->GIF_buffer[2] << 8);  // spellchecker: disable-line
				}
			}
		} else {
			for (;;) {
				self::GIFGetByte(1);  // Block Size
				if (($u = $this->GIF_buffer[0]) == 0x00) {  // block size of zero marks the end of Graphic Control Extension
					break;
				}
				self::GIFGetByte($u);  // read as many bytes as size of block
				if ($u == 0x04) {
					//     +---------------+
					//  0  |               |       Block Size                    Byte
					//     +---------------+
					//  1  |     |     | | |       <Packed Fields>               See below
					//     +---------------+
					//  2  |               |       Delay Time                    Unsigned
					//     +-             -+
					//  3  |               |
					//     +---------------+
					//  4  |               |       Transparent Color Index       Byte
					//     +---------------+
					//
					//      <Packed Fields>  =     Reserved                      3 Bits
					//                             Disposal Method               3 Bits
					//                             User Input Flag               1 Bit
					//                             Transparent Color Flag        1 Bit
					$this->GIF_dispos[] = ($this->GIF_buffer[0] >> 2) & 0x07;  // spellchecker: disable-line
					$this->GIF_delays[] = ($this->GIF_buffer[1] | $this->GIF_buffer[2] << 8);
					if ($this->GIF_buffer[0] & 0x01) {
						$this->GIF_TransparentI = $this->GIF_buffer[3];
					}
				}
			}
		}
	}

	private function GIFReadDescriptor(): void {
		$GIF_screen = array();
		self::GIFGetByte(9);
		$GIF_screen = $this->GIF_buffer;
		$GIF_colorF = ($this->GIF_buffer[8] & 0x80) ? 1 : 0;
		if ($GIF_colorF) {
			$GIF_code = $this->GIF_buffer[8] & 0x07;
			$GIF_sort = ($this->GIF_buffer[8] & 0x20) ? 1 : 0;
		} else {
			$GIF_code = $this->GIF_colorC;
			$GIF_sort = $this->GIF_sorted;
		}
		$GIF_size = 2 << $GIF_code;
		$this->GIF_screen[4] &= 0x70;
		$this->GIF_screen[4] |= 0x80;
		$this->GIF_screen[4] |= $GIF_code;  // @phpstan-ignore assign.propertyType
		if ($GIF_sort) {
			$this->GIF_screen[4] |= 0x08;  // @phpstan-ignore assign.propertyType
		}
		if ($this->GIF_TransparentI) {
			$this->GIF_string = 'GIF89a';
		} else {
			$this->GIF_string = 'GIF87a';
		}
		self::GIFPutByte($this->GIF_screen);  // @phpstan-ignore argument.type
		if ($GIF_colorF == 1) {
			self::GIFGetByte(3 * $GIF_size);
			if($this->GIF_TransparentI) {
				$this->GIF_TransparentR = $this->GIF_buffer[3 * $this->GIF_TransparentI + 0];
				$this->GIF_TransparentG = $this->GIF_buffer[3 * $this->GIF_TransparentI + 1];
				$this->GIF_TransparentB = $this->GIF_buffer[3 * $this->GIF_TransparentI + 2];
			}
			self::GIFPutByte($this->GIF_buffer);
		} else {
			if ($this->GIF_TransparentI) {
				$this->GIF_TransparentR = $this->GIF_global[3 * $this->GIF_TransparentI + 0];
				$this->GIF_TransparentG = $this->GIF_global[3 * $this->GIF_TransparentI + 1];
				$this->GIF_TransparentB = $this->GIF_global[3 * $this->GIF_TransparentI + 2];
			}
			self::GIFPutByte($this->GIF_global);
		}
		if ($this->GIF_TransparentI) {
			$this->GIF_string .= "!".chr(0xF9).chr(4).chr(1).chr(0).chr(0).chr($this->GIF_TransparentI).chr(0);
		}
		$this->GIF_string .= chr(0x2C);
		$GIF_screen[8] &= 0x40;
		self::GIFPutByte($GIF_screen);
		self::GIFGetByte(1);
		self::GIFPutByte($this->GIF_buffer);
		for (;;) {
			self::GIFGetByte(1);
			self::GIFPutByte($this->GIF_buffer);
			if (($u = $this->GIF_buffer[0]) == 0x00) {
				break;
			}
			self::GIFGetByte($u);
			self::GIFPutByte($this->GIF_buffer);
		}
		$this->GIF_string .= chr(0x3B);
		$this->GIF_arrays[] = $this->GIF_string;
	}

	private function GIFGetByte(int $len): int {
		$this->GIF_buffer = array();
		for ($i = 0; $i < $len; $i++) {
			if ($this->GIF_bfseek > strlen($this->GIF_stream)) {  // spellchecker: disable-line
				return 0;
			}
			$this->GIF_buffer[] = ord($this->GIF_stream[$this->GIF_bfseek++]);  // string indexing in GIF_stream  // spellchecker: disable-line
		}
		return 1;
	}

	/** @param array<int<0,255>> $bytes */
	private function GIFPutByte(array $bytes): void {
		foreach ($bytes as $byte) {
			$this->GIF_string .= chr($byte);
		}
	}

	/** @return array<string> */
	public function GIFGetFrames(): array {
		return $this->GIF_arrays;
	}

	/** @return array<int<0,max>> */
	public function GIFGetDelays(): array {
		return $this->GIF_delays;
	}

	public function GIFGetLoop(): int {
		return $this->GIF_anloop;  // spellchecker: disable-line
	}

	/** @return array<int<0,max>> */
	public function GIFGetDisposal(): array {
		return $this->GIF_dispos;  // spellchecker: disable-line
	}

	public function GIFGetTransparentR(): int {
		return $this->GIF_TransparentR;
	}

	public function GIFGetTransparentG(): int {
		return $this->GIF_TransparentG;
	}

	public function GIFGetTransparentB(): int {
		return $this->GIF_TransparentB;
	}
}

class PerlimpinpinGalleryGifEncoderException extends Exception { }

class PerlimpinpinGalleryGifEncoder {
	/** @var string */
	private $GIF = 'GIF89a';
	/** @var array<string> */
	private $BUF = array();
	/**
	* The number of times the animation is to be repeated, or 0 to repeat indefinitely.
	* @var int
	*/
	private $LOP = 0;
	/**
	* Disposal.
	* @var int
	*/
	private $DIS = 2;
	/**
	* Transparent color, or -1 for no transparent color.
	* @var int
	*/
	private $COL = -1;
	/** @var int */
	private $IMG = -1;

	/**
	* Encodes a sequence of frames into an animated GIF image.
	*
	* @param array<string> $GIF_src Binary data of image frames, each array element corresponding to a frame.
	* @param array<int<0,max>> $GIF_dly Delay time array with one element per frame (in hundredths of a second).
	* @param int $GIF_lop The number of times the animation is to be repeated, or 0 to repeat indefinitely.
	* @param int $GIF_dis Disposal method for each frame (0-3).
	* @param int $GIF_red Red component of transparent color, or -1 for no transparent color.
	* @param int $GIF_grn Green component of transparent color, or -1 for no transparent color.
	* @param int $GIF_blu Blue component of transparent color, or -1 for no transparent color.
	* @return void
	*/
	public function __construct(array $GIF_src, array $GIF_dly, int $GIF_lop, int $GIF_dis, int $GIF_red, int $GIF_grn, int $GIF_blu) {
			$this->LOP = ($GIF_lop > -1) ? $GIF_lop : 0;
			$this->DIS = ($GIF_dis > -1) ? ($GIF_dis < 3 ? $GIF_dis : 3) : 2;
			$this->COL = ($GIF_red > -1 && $GIF_grn > -1 && $GIF_blu > -1) ? ($GIF_red | ($GIF_grn << 8) | ($GIF_blu << 16)) : -1;
			for ($i = 0; $i < count($GIF_src); $i++) {
				$this->BUF[] = $GIF_src[$i];
				if (substr($this->BUF[$i], 0, 6) != 'GIF87a' && substr($this->BUF[$i], 0, 6) != 'GIF89a') {
					// invalid image format (not a GIF image)
					throw new PerlimpinpinGalleryGifEncoderException();
				}
				for ($j = (13 + 3 * (2 << (ord($this->BUF[$i][10]) & 0x07))), $k = true; $k; $j++) {
					switch ($this->BUF[$i][$j]) {  // string indexing in BUF with $j
					case '!':
						if ((substr($this->BUF[$i], ($j + 3), 8)) == 'NETSCAPE') {
							// already an animated image
							throw new PerlimpinpinGalleryGifEncoderException();
						}
						break;
					case ';':
						$k = false;
						break;
					}
				}
			}
			self::GIFAddHeader();
			for ($i = 0; $i < count($this->BUF); $i++) {
				self::GIFAddFrames($i, $GIF_dly[$i]);
			}
			self::GIFAddFooter();
	}

	private function GIFAddHeader(): void {
		$cmap = 0;  // spellchecker: disable-line
		if (ord($this->BUF[0][10]) & 0x80) {
			$cmap = 3 * (2 << (ord($this->BUF[0][10]) & 0x07));  // string indexing in BUF with 10  // spellchecker: disable-line
			$this->GIF .= substr($this->BUF[0], 6, 7);
			$this->GIF .= substr($this->BUF[0], 13, $cmap);  // spellchecker: disable-line
			// application extension block "NETSCAPE2.0" (animation loop count)
			$this->GIF .= '!' . chr(0xFF) . chr(0x0B) . 'NETSCAPE2.0' . chr(3) . chr(1) . self::GIFWord($this->LOP) . chr(0);
		}
	}

	/**
	* @param int<0,max> $i Index of the frame to add.
	* @param int<0,max> $d Delay for the frame in hundredths of a second.
	*/
	private function GIFAddFrames(int $i, int $d): void {
		$Locals_str = 13 + 3 * (2 << (ord($this->BUF[$i][10]) & 0x07));
		$Locals_end = strlen($this->BUF[$i]) - $Locals_str - 1;
		$Locals_tmp = substr($this->BUF[$i], $Locals_str, $Locals_end);
		$Global_len = 2 << (ord($this->BUF[0][10]) & 0x07);
		$Locals_len = 2 << (ord($this->BUF[$i][10]) & 0x07);
		$Global_rgb = substr($this->BUF[0], 13, 3 * (2 << (ord($this->BUF[0][10]) & 0x07)));
		$Locals_rgb = substr($this->BUF[$i], 13, 3 * (2 << (ord($this->BUF[$i][10]) & 0x07)));
		$Locals_ext = "!".chr(0xF9).chr(4)."".chr(($this->DIS << 2) + 0).chr(($d >> 0) & 0xFF).chr(($d >> 8) & 0xFF).chr(0).chr(0);  // @phpstan-ignore argument.type
		if ($this->COL > -1 && (ord($this->BUF[$i][10]) & 0x80)) {
			for ($j = 0; $j < (2 << (ord($this->BUF[$i][10]) & 0x07)); $j++) {
				if (ord($Locals_rgb[3 * $j + 0]) == (($this->COL >> 16) & 0xFF) && ord($Locals_rgb[3 * $j + 1]) == (($this->COL >> 8) & 0xFF) && ord($Locals_rgb[3 * $j + 2]) == (($this->COL >> 0) & 0xFF)) {
					$Locals_ext = "!".chr(0xF9).chr(4)."".chr(($this->DIS << 2) + 1).chr(($d >> 0) & 0xFF).chr(($d >> 8) & 0xFF).chr($j).chr(0);  // @phpstan-ignore argument.type, argument.type
					break;
				}
			}
		}
		switch($Locals_tmp[0]) {
		case '!' :
			$Locals_img = substr($Locals_tmp, 8, 10);
			$Locals_tmp = substr($Locals_tmp, 18, strlen($Locals_tmp) - 18);
			break;
		case ',' :
			$Locals_img = substr($Locals_tmp, 0, 10);
			$Locals_tmp = substr($Locals_tmp, 10, strlen($Locals_tmp) - 10);
			break;
		default:
			throw new PerlimpinpinGalleryGifEncoderException();
		}
		if ((ord($this->BUF[$i][10]) & 0x80) && $this->IMG > -1) {
			if ($Global_len == $Locals_len) {
				if (self::GIFBlockCompare($Global_rgb, $Locals_rgb, $Global_len)) {
						$this->GIF .= $Locals_ext.$Locals_img.$Locals_tmp;
				} else {
					$byte = ord($Locals_img[9]);
					$byte |= 0x80;
					$byte &= 0xF8;
					$byte |= (ord($this->BUF[0][10]) & 0x07);
					$Locals_img[9] = chr($byte);
					$this->GIF .= $Locals_ext.$Locals_img.$Locals_rgb.$Locals_tmp;
				}
			} else {
				$byte = ord($Locals_img[9]);
				$byte |= 0x80;
				$byte &= 0xF8;
				$byte |= (ord($this->BUF[$i][10]) & 0x07);
				$Locals_img[9] = chr($byte);
				$this->GIF .= $Locals_ext.$Locals_img.$Locals_rgb.$Locals_tmp;
			}
		} else {
			$this->GIF .= $Locals_ext.$Locals_img.$Locals_tmp;
		}
		$this->IMG = 1;
	}

	private function GIFAddFooter(): void {
		$this->GIF .= ';';
	}

	private function GIFBlockCompare(string $GlobalBlock, string $LocalBlock, int $Len): int {
		for ($i = 0; $i < $Len; $i++) {
			if($GlobalBlock[3 * $i + 0] != $LocalBlock[3 * $i + 0] || $GlobalBlock[3 * $i + 1] != $LocalBlock[3 * $i + 1] || $GlobalBlock[3 * $i + 2] != $LocalBlock[3 * $i + 2]) {
				return 0;
			}
		}
		return 1;
	}

	private function GIFWord(int $int): string {
		return chr($int & 0xFF).chr(($int >> 8) & 0xFF);
	}

	public function GetAnimation(): string {
		return $this->GIF;
	}
}

/**
* Extracts a frame from an MPEG movie into an image file.
*/
class PerlimpinpinGalleryMPEGPosterExtractor {
	/**
	* The GD image processing library wrapper.
	* @var PerlimpinpinGalleryImageLibraryGD
	*/
	private $image_library;

	/** @return self|false */
	public static function instantiate() {
		if (is_gd_supported() && extension_loaded('ffmpeg')) {
			return new PerlimpinpinGalleryMPEGPosterExtractor(new PerlimpinpinGalleryImageLibraryGD());
		} else {
			return false;
		}
	}

	private function __construct(PerlimpinpinGalleryImageLibraryGD $image_library) {
		$this->image_library = $image_library;
	}

	/**
	* @param string $movie_path
	* @param string $thumb_path
	* @param int<1,max> $thumb_w
	* @param int<1,max> $thumb_h
	* @param bool $crop
	* @param int<0,100> $quality
	* @return bool
	*/
	public function createPosterImage(string $movie_path, string $thumb_path, int $thumb_w, int $thumb_h, bool $crop = true, int $quality = 85): bool {
		if (version_compare(PHP_VERSION, '7.0.0', '>=') && $this->hasModernFFmpeg()) {
			return $this->createPosterImageModern($movie_path, $thumb_path, $thumb_w, $thumb_h, $crop, $quality);
		} elseif ($this->hasLegacyFFmpeg()) {
			return $this->createPosterImageLegacy($movie_path, $thumb_path, $thumb_w, $thumb_h, $crop, $quality);
		} else {
			return false;
		}
	}

	/**
	* Check if modern php-ffmpeg library is available.
	*
	* @return bool
	*/
	private function hasModernFFmpeg(): bool {
		return class_exists('FFMpeg\FFMpeg') && class_exists('FFMpeg\Coordinate\TimeCode');
	}

	private function hasLegacyFFmpeg(): bool {
		return class_exists('ffmpeg_movie');
	}

	/**
	* Create poster image using modern php-ffmpeg library (PHP 7+).
	*
	* @param string $movie_path
	* @param string $thumb_path
	* @param int<1,max> $thumb_w
	* @param int<1,max> $thumb_h
	* @param bool $crop
	* @param int<0,100> $quality
	* @return bool
	*/
	private function createPosterImageModern(string $movie_path, string $thumb_path, int $thumb_w, int $thumb_h, bool $crop = true, int $quality = 85): bool {
		$ffmpeg = \FFMpeg\FFMpeg::create();
		$video = $ffmpeg->open($movie_path);

		// calculate frame position (at 40% of video duration)
		/** @var int|float Duration in seconds. */
		$duration = $video->getDuration();  // @phpstan-ignore method.notFound
		$frame_time = (int) ($duration * 0.4);
		$frame = $video->frame(\FFMpeg\Coordinate\TimeCode::fromSeconds($frame_time));  // @phpstan-ignore method.notFound
		if (!is_object($frame) || !method_exists($frame, 'getGDImage')) {
			return false;
		}

		// save temporary GD image resource
		/** @var GdImage */
		$poster_image = $frame->getGDImage();

		// process and save image
		$result = $this->image_library->createThumbnailFromResource($poster_image, null, $thumb_path, $thumb_w, $thumb_h, $crop, $quality);

		// clean up GD image resource
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($poster_image);
		}

		return $result;
	}

	/**
	* Create poster image using legacy FFmpeg-PHP extension (PHP < 7).
	*
	* @param string $movie_path
	* @param string $thumb_path
	* @param int<1,max> $thumb_w
	* @param int<1,max> $thumb_h
	* @param bool $crop
	* @param int<0,100> $quality
	* @return bool
	*/
	private function createPosterImageLegacy(string $movie_path, string $thumb_path, int $thumb_w, int $thumb_h, bool $crop = true, int $quality = 85): bool {
		$movie = new ffmpeg_movie($movie_path);  // @phpstan-ignore arguments.count

		// extract frame from the video
		$thumb_index = (int) round($movie->getFrameCount() / 2.5);
		$frame = $movie->getFrame($thumb_index);
		/** @var GdImage */
		$poster_image = $frame->toGDImage();

		// process and save image
		$result = $this->image_library->createThumbnailFromResource($poster_image, null, $thumb_path, $thumb_w, $thumb_h, $crop, $quality);

		// clean up GD image resource
		if (version_compare(PHP_VERSION, '8.0', '<')) {
			imagedestroy($poster_image);
		}

		return $result;
	}
}
