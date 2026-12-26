<?php
/**
* @file
* @brief     sigplus Image Gallery Plus global and local parameters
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
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'useragent.php';
require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'database.php';

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

define('PERLIMPINPINGALLERY_RETINA_SCALE', 2);  // default scale factor for preview images targeting retina displays

define('PERLIMPINPINGALLERY_SORT_LABELS', 1);

// sort criterion override modes
define('PERLIMPINPINGALLERY_SORT_FILENAME', 2);            // sort based on file name ignoring order in labels file
define('PERLIMPINPINGALLERY_SORT_MTIME', 4);               // sort based on last modified time ignoring order in labels file
define('PERLIMPINPINGALLERY_SORT_TAKEN', 16);              // sort based on date the photo was taken (EXIF), falling back to last modified time
define('PERLIMPINPINGALLERY_SORT_FILESIZE', 8);            // sort based on file size ignoring order in labels file
define('PERLIMPINPINGALLERY_SORT_RANDOM', 128);            // random order

define('PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME', PERLIMPINPINGALLERY_SORT_LABELS | PERLIMPINPINGALLERY_SORT_FILENAME);  // sort based on labels file with fallback to file name
define('PERLIMPINPINGALLERY_SORT_LABELS_OR_MTIME', PERLIMPINPINGALLERY_SORT_LABELS | PERLIMPINPINGALLERY_SORT_MTIME);        // sort based on labels file with fallback to last modified time
define('PERLIMPINPINGALLERY_SORT_LABELS_OR_FILESIZE', PERLIMPINPINGALLERY_SORT_LABELS | PERLIMPINPINGALLERY_SORT_FILESIZE);  // sort based on labels file with fallback to file size
define('PERLIMPINPINGALLERY_SORT_LABELS_OR_RANDOM', PERLIMPINPINGALLERY_SORT_LABELS | PERLIMPINPINGALLERY_SORT_RANDOM);      // sort based on labels file with fallback to random order

// sort order
define('PERLIMPINPINGALLERY_SORT_ASCENDING', 0);
define('PERLIMPINPINGALLERY_SORT_DESCENDING', 1);

class PerlimpinpinGalleryColors {
	/**
	* Maps color names to color codes.
	* @var ?array<string,int>
	*/
	private static $colors;

	public static function translate(string $value): ?string {
		if (!isset(self::$colors)) {
			$colors = array(
				'AliceBlue'=>0xF0F8FF,
				'AntiqueWhite'=>0xFAEBD7,
				'Aqua'=>0x00FFFF,
				'Aquamarine'=>0x7FFFD4,
				'Azure'=>0xF0FFFF,
				'Beige'=>0xF5F5DC,
				'Bisque'=>0xFFE4C4,
				'Black'=>0x000000,
				'BlanchedAlmond'=>0xFFEBCD,
				'Blue'=>0x0000FF,
				'BlueViolet'=>0x8A2BE2,
				'Brown'=>0xA52A2A,
				'BurlyWood'=>0xDEB887,
				'CadetBlue'=>0x5F9EA0,
				'Chartreuse'=>0x7FFF00,
				'Chocolate'=>0xD2691E,
				'Coral'=>0xFF7F50,
				'CornflowerBlue'=>0x6495ED,
				'Cornsilk'=>0xFFF8DC,
				'Crimson'=>0xDC143C,
				'Cyan'=>0x00FFFF,
				'DarkBlue'=>0x00008B,
				'DarkCyan'=>0x008B8B,
				'DarkGoldenRod'=>0xB8860B,
				'DarkGray'=>0xA9A9A9,
				'DarkGrey'=>0xA9A9A9,
				'DarkGreen'=>0x006400,
				'DarkKhaki'=>0xBDB76B,
				'DarkMagenta'=>0x8B008B,
				'DarkOliveGreen'=>0x556B2F,
				'Darkorange'=>0xFF8C00,
				'DarkOrchid'=>0x9932CC,
				'DarkRed'=>0x8B0000,
				'DarkSalmon'=>0xE9967A,
				'DarkSeaGreen'=>0x8FBC8F,
				'DarkSlateBlue'=>0x483D8B,
				'DarkSlateGray'=>0x2F4F4F,
				'DarkSlateGrey'=>0x2F4F4F,
				'DarkTurquoise'=>0x00CED1,
				'DarkViolet'=>0x9400D3,
				'DeepPink'=>0xFF1493,
				'DeepSkyBlue'=>0x00BFFF,
				'DimGray'=>0x696969,
				'DimGrey'=>0x696969,
				'DodgerBlue'=>0x1E90FF,
				'FireBrick'=>0xB22222,
				'FloralWhite'=>0xFFFAF0,
				'ForestGreen'=>0x228B22,
				'Fuchsia'=>0xFF00FF,
				'Gainsboro'=>0xDCDCDC,
				'GhostWhite'=>0xF8F8FF,
				'Gold'=>0xFFD700,
				'GoldenRod'=>0xDAA520,
				'Gray'=>0x808080,
				'Grey'=>0x808080,
				'Green'=>0x008000,
				'GreenYellow'=>0xADFF2F,
				'HoneyDew'=>0xF0FFF0,
				'HotPink'=>0xFF69B4,
				'IndianRed'=>0xCD5C5C,
				'Indigo'=>0x4B0082,
				'Ivory'=>0xFFFFF0,
				'Khaki'=>0xF0E68C,
				'Lavender'=>0xE6E6FA,
				'LavenderBlush'=>0xFFF0F5,
				'LawnGreen'=>0x7CFC00,
				'LemonChiffon'=>0xFFFACD,
				'LightBlue'=>0xADD8E6,
				'LightCoral'=>0xF08080,
				'LightCyan'=>0xE0FFFF,
				'LightGoldenRodYellow'=>0xFAFAD2,
				'LightGray'=>0xD3D3D3,
				'LightGrey'=>0xD3D3D3,
				'LightGreen'=>0x90EE90,
				'LightPink'=>0xFFB6C1,
				'LightSalmon'=>0xFFA07A,
				'LightSeaGreen'=>0x20B2AA,
				'LightSkyBlue'=>0x87CEFA,
				'LightSlateGray'=>0x778899,
				'LightSlateGrey'=>0x778899,
				'LightSteelBlue'=>0xB0C4DE,
				'LightYellow'=>0xFFFFE0,
				'Lime'=>0x00FF00,
				'LimeGreen'=>0x32CD32,
				'Linen'=>0xFAF0E6,
				'Magenta'=>0xFF00FF,
				'Maroon'=>0x800000,
				'MediumAquaMarine'=>0x66CDAA,
				'MediumBlue'=>0x0000CD,
				'MediumOrchid'=>0xBA55D3,
				'MediumPurple'=>0x9370D8,
				'MediumSeaGreen'=>0x3CB371,
				'MediumSlateBlue'=>0x7B68EE,
				'MediumSpringGreen'=>0x00FA9A,
				'MediumTurquoise'=>0x48D1CC,
				'MediumVioletRed'=>0xC71585,
				'MidnightBlue'=>0x191970,
				'MintCream'=>0xF5FFFA,
				'MistyRose'=>0xFFE4E1,
				'Moccasin'=>0xFFE4B5,
				'NavajoWhite'=>0xFFDEAD,
				'Navy'=>0x000080,
				'OldLace'=>0xFDF5E6,
				'Olive'=>0x808000,
				'OliveDrab'=>0x6B8E23,
				'Orange'=>0xFFA500,
				'OrangeRed'=>0xFF4500,
				'Orchid'=>0xDA70D6,
				'PaleGoldenRod'=>0xEEE8AA,
				'PaleGreen'=>0x98FB98,
				'PaleTurquoise'=>0xAFEEEE,
				'PaleVioletRed'=>0xD87093,
				'PapayaWhip'=>0xFFEFD5,
				'PeachPuff'=>0xFFDAB9,
				'Peru'=>0xCD853F,
				'Pink'=>0xFFC0CB,
				'Plum'=>0xDDA0DD,
				'PowderBlue'=>0xB0E0E6,
				'Purple'=>0x800080,
				'Red'=>0xFF0000,
				'RosyBrown'=>0xBC8F8F,
				'RoyalBlue'=>0x4169E1,
				'SaddleBrown'=>0x8B4513,
				'Salmon'=>0xFA8072,
				'SandyBrown'=>0xF4A460,
				'SeaGreen'=>0x2E8B57,
				'SeaShell'=>0xFFF5EE,
				'Sienna'=>0xA0522D,
				'Silver'=>0xC0C0C0,
				'SkyBlue'=>0x87CEEB,
				'SlateBlue'=>0x6A5ACD,
				'SlateGray'=>0x708090,
				'SlateGrey'=>0x708090,
				'Snow'=>0xFFFAFA,
				'SpringGreen'=>0x00FF7F,
				'SteelBlue'=>0x4682B4,
				'Tan'=>0xD2B48C,
				'Teal'=>0x008080,
				'Thistle'=>0xD8BFD8,
				'Tomato'=>0xFF6347,
				'Turquoise'=>0x40E0D0,
				'Violet'=>0xEE82EE,
				'Wheat'=>0xF5DEB3,
				'White'=>0xFFFFFF,
				'WhiteSmoke'=>0xF5F5F5,
				'Yellow'=>0xFFFF00,
				'YellowGreen'=>0x9ACD32
			);
			self::$colors = array_merge($colors, array_combine(array_map('strtolower', array_keys($colors)), array_values($colors)));
		}

		if (isset(self::$colors[$value])) {
			return sprintf('#%06x', self::$colors[$value]);  // translate color name to color code
		} else {
			return null;
		}
	}
}

class PerlimpinpinGalleryFilter {
	/**
	* Relationship between items.
	*  @var string
	*/
	public $rel;
	/**
	* An array of items to combine.
	* @var array<int,string|PerlimpinpinGalleryFilter>
	*/
	public $items;

	public function __construct(string $rel = 'and') {
		$this->rel = $rel;
		$this->items = array();
	}

	public function is_empty(): bool {
		return empty($this->items);
	}
}

class PerlimpinpinGalleryFolderParameters {
	/** @var int */
	public $id = 0;
	/** @var ?string */
	public $time;
	/** @var ?string */
	public $entity_tag;
}

abstract class PerlimpinpinGalleryCachingParameters {
	/**
	* The name prefix for generated images.
	* @return string A string that looks like "120x60" or "90s90".
	*/
	public abstract function getNamingPrefix(): ?string;

	/**
	* A unique filename for a generated image avoiding name conflicts.
	* Absolute paths are converted into relative paths so that a site backup restored on another system preserves hashes.
	* @param string $image_ref Absolute path or URL to an image file.
	* @param string $base A base directory w.r.t. which absolute paths are converted to a relative path.
	*/
	public abstract function getHash(string $image_ref, string $base): string;

	/** @return array{string,string} */
	protected function getImageHashBase(string $image_ref, string $base): array {
		if (is_url_http($image_ref)) {
			$url_path = parse_url($image_ref, PHP_URL_PATH);
			$image_path = is_string($url_path) ? $url_path : $image_ref;
			$image_hash_base = $image_ref;
		} elseif (strpos($image_ref, JPATH_ROOT.DIRECTORY_SEPARATOR) === 0) {  // file is inside Joomla root folder
			$image_path = $image_ref;
			$image_hash_base = '@root/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($image_ref, strlen(JPATH_ROOT.DIRECTORY_SEPARATOR)));
		} elseif (is_absolute_path($base) && strpos($image_ref, $base.DIRECTORY_SEPARATOR) === 0) {
			$image_path = $image_ref;
			$image_hash_base = '@base/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($image_ref, strlen($base.DIRECTORY_SEPARATOR)));
		} else {
			$image_path = $image_ref;
			$image_hash_base = str_replace(DIRECTORY_SEPARATOR, '/', $image_ref);
		}
		return array($image_path, $image_hash_base);
	}
}


class PerlimpinpinGalleryImageParameters extends PerlimpinpinGalleryCachingParameters {
	/**
	* Width of preview/thumbnail image (px).
	* @var ?int<1,max>
	*/
	public $width = 100;
	/**
	* Height of preview/thumbnail image (px).
	* @var ?int<1,max>
	*/
	public $height = 100;
	/**
	* Whether the original images was cropped when the preview/thumbnail was generated.
	* @var bool
	*/
	public $crop = true;
	/**
	* JPEG quality measure.
	* @var int<0,100>
	*/
	public $quality = 85;
	/**
	* Short tag of the watermark burned into previews and thumbnails; empty when they carry no watermark.
	* @var string
	*/
	public $watermark = '';
	/**
	* File format of generated previews and thumbnails: 'original' keeps the format of each image.
	* @var 'original'|'webp'|'avif'
	*/
	public $format = 'original';

	public function getNamingPrefix(): ?string {
		if ($this->width === null || $this->height === null) {
			return null;
		}
		if ($this->crop) {
			$fit_code = 'x';  // center and crop
		} else {
			$fit_code = 's';  // scale to dimensions
		}
		return $this->width.$fit_code.$this->height.($this->watermark !== '' ? 'w'.$this->watermark : '');
	}

	public function getHash(string $image_ref, string $base): string {
		list($image_path, $image_hash_base) = $this->getImageHashBase($image_ref, $base);

		$extension = pathinfo($image_path, PATHINFO_EXTENSION);
		if ($extension) {
			$extension = '.'.$extension;
		}

		switch ($extension) {
			case '.jpg': case '.jpeg': case '.JPG': case '.JPEG':
				$quality = '@'.$this->quality; break;
			default:
				$quality = '';
		}
		// photographs (JPEG, PNG) may be written as WebP or AVIF; animated GIF, SVG and WebP files keep their format
		if (($this->format === 'webp' || $this->format === 'avif') && in_array(strtolower($extension), array('.jpg', '.jpeg', '.png'), true)) {
			$extension = '.'.$this->format;
			$quality = '@'.$this->quality;
		}

		$hash_base = 'sigplus_'.$this->getNamingPrefix().$quality.'_'.$image_hash_base;
		return md5($hash_base).$extension;
	}
}

class PerlimpinpinGalleryPreviewParameters extends PerlimpinpinGalleryImageParameters {
	public function __construct(?PerlimpinpinGalleryGalleryParameters $params = null) {
		if ($params) {
			$this->width = $params->preview_width;
			$this->height = $params->preview_height;
			$this->crop = $params->preview_crop;
			$this->quality = $params->quality;
			$this->format = $params->image_format;
			$this->watermark = $params->getPreviewWatermarkTag();
		}
	}
}

class PerlimpinpinGalleryThumbParameters extends PerlimpinpinGalleryImageParameters {
	public function __construct(?PerlimpinpinGalleryGalleryParameters $params = null) {
		if ($params) {
			$this->width = $params->thumb_width;
			$this->height = $params->thumb_height;
			$this->crop = $params->thumb_crop;
			$this->quality = $params->quality;
			$this->format = $params->image_format;
			$this->watermark = $params->getPreviewWatermarkTag();
		}
	}
}

class PerlimpinpinGalleryWatermarkParameters extends PerlimpinpinGalleryCachingParameters {
	/**
	* JPEG quality measure.
	* @var int<0,100>
	*/
	public $quality = 85;
	/**
	* Horizontal offset.
	* @var int<0,max>
	*/
	public $x = 0;
	/**
	* Vertical offset.
	* @var int<0,max>
	*/
	public $y = 0;
	/**
	* Image position.
	* @var null|'n'|'ne'|'e'|'se'|'s'|'sw'|'w'|'nw'|'c'
	*/
	public $position = null;
	/**
	* Short signature of the text/logo/size/opacity settings, part of the file name of watermarked images so that
	* different settings give different files.
	* @var string
	*/
	public $signature = '';
	/**
	* File format of the image shown in the pop-up window ('original', 'webp' or 'avif').
	* @var 'original'|'webp'|'avif'
	*/
	public $format = 'original';

	public function __construct(?PerlimpinpinGalleryGalleryParameters $params = null) {
		if ($params) {
			$this->format = $params->isFullConverted() ? $params->image_format : 'original';
			$this->quality = $params->quality;
			$this->x = $params->watermark_x;
			$this->y = $params->watermark_y;
			$this->position = $params->watermark_position;
			$this->signature = $params->getWatermarkSignature();
		}
	}

	public function getNamingPrefix(): ?string {
		return null;
	}

	public function getHash(string $image_ref, string $base): string {
		list($image_path, $image_hash_base) = $this->getImageHashBase($image_ref, $base);

		$extension = pathinfo($image_path, PATHINFO_EXTENSION);
		if ($extension) {
			$extension = '.'.$extension;
		}

		switch ($extension) {
			case '.jpg': case '.jpeg': case '.JPG': case '.JPEG':
				$quality = '@'.$this->quality; break;
			default:
				$quality = '';
		}

		if ($this->position !== null) {
			$position = '#'.$this->x.$this->position.$this->y.($this->signature !== '' ? '~'.$this->signature : '');
		} else {
			$position = '';
		}
		// the large image of the pop-up window may be a WebP or AVIF copy of a JPEG or PNG original
		if (($this->format === 'webp' || $this->format === 'avif') && in_array(strtolower($extension), array('.jpg', '.jpeg', '.png'), true)) {
			$extension = '.'.$this->format;
			$quality = '@'.$this->quality;
		}

		$hash_base = 'sigplus_'.$this->getNamingPrefix().$quality.$position.'_'.$image_hash_base;
		return md5($hash_base).$extension;
	}
}

/**
* Base class for configuration objects.
*/
class PerlimpinpinGalleryConfigurationBase {
	/** Settings override, provided as a string of key=value pairs.
	* @var ?string */
	public $settings = null;

	/**
	* Set parameters from a Registry or a JSON object (typically synthesized from a JSON string).
	* @param ?object $params
	*/
	public function setParameters(?object $params): bool {
		if (isset($params)) {
			if ($params instanceof stdClass) {
				foreach (get_object_vars($this) as $name => $value) {  // enumerate properties in class
					if (isset($params->$name)) {
						$this->setValue($name, $params->$name);
					}
				}
			} elseif ($params instanceof Joomla\Registry\Registry) {
				foreach (get_object_vars($this) as $name => $value) {  // enumerate properties in class
					$param_value = $params->get($name);
					if (isset($param_value)) {
						$this->setValue($name, $param_value);
					}
				}
			}
			// rounded corners set in the administration apply to the whole site only when the switch is on;
			// otherwise only galleries with preview_border_radius in their tag have rounded corners
			$radius_site = $params instanceof stdClass ? ($params->preview_border_radius_site ?? null) : (method_exists($params, 'get') ? $params->get('preview_border_radius_site') : null);
			if (isset($radius_site) && !$radius_site) {
				$this->preview_border_radius = null;
			}
			if ($this instanceof PerlimpinpinGalleryGalleryParameters && !self::as_boolean($this->watermark_site)) {  // watermark off for the whole site: only galleries whose tag sets a position get one
				$this->watermark_position = null;
			}
			$this->validate();
			return true;
		} else {
			return false;
		}
	}

	/**
	* @param mixed $value
	*/
	private function setValue(string $key, $value): void {
		// skip setting parameters with empty value (such parameters will retain their current state)
		if ($value !== false && !is_null($value) && $value !== '' && (!is_string($value) || !ctype_space($value))) {
			$this->$key = $value;
		}
	}

	/**
	* Return the natural typed representation of a value, guessing at its type.
	* @param mixed $value The value to be converted to its natural type.
	* @return bool|int|float|string|null
	*/
	private static function getValue($value) {
		if (is_bool($value) || is_int($value) || is_float($value)) {
			return $value;
		} elseif (is_string($value)) {
			if (ctype_digit($value)) {  // digits only, treat as integer
				return (int) $value;
			} elseif (is_numeric($value)) {  // can represent a number, treat as floating-point
				return (float) $value;
			}
			switch ($value) {  // check for boolean-like strings
				case 'true':
				case 'on':
				case 'yes':
				case '1':
					return true;
				case 'false':
				case 'off':
				case 'no':
				case '0':
					return false;
				default:
					return $value;  // a plain string
			}
		}
		return null;
	}

	/**
	* Set parameters based on an associative array where the keys are parameter names.
	* @param array<string,mixed> $params Associative array of parameter names and values.
	* @param bool $exact Whether to use the exact value or attempt to guess its type.
	*/
	public function setArray(array $params, bool $exact = true): void {
		foreach ($params as $key => $value) {
			$key = str_replace('-', '_', $key);  // PHP identifiers do not allow hyphens
			$exact_value = $exact ? $value : self::getValue($value);
			if (property_exists($this, $key)) {
				$this->setValue($key, $exact_value);
			} elseif (strpos($key, ':') !== false) {  // contains special instruction for pop-up window or rotator engine
				list($engine, $key) = explode(':', $key, 2);
				$property = $engine.'_params';  // e.g. 'mobile_params', 'lightbox_params', 'rotator_params' or 'caption_params'
				if (property_exists($this, $property) && is_array($this->{$property})) {
					$this->{$property}[$key] = $exact_value;
				}
			}
		}
		$this->validate();
	}

	/**
	* Set parameters based on a string with whitespace-delimited list of "key=value" pairs.
	*/
	public function setString(string $param_string): void {
		$params = self::string_to_array($param_string);
		if ($params !== false) {
			$this->setArray($params, false);
		}
	}

	/**
	* Converts a string containing key-value pairs into an associative array.
	* @param string $string The string to split into key-value pairs.
	* @param string $separator The optional string that separates the key from the value.
	* @param string $quote_chars Quote characters for values that contain special characters.
	* @return array<string,string>|false An associative array that maps keys to values.
	*/
	public static function string_to_array(string $string, string $separator = '=', string $quote_chars = '\'\"|') {
		$separator = preg_quote($separator, '#');

		$value_patterns = array();
		for ($i = 0; $i < strlen($quote_chars); $i++) {
			$quote_char = preg_quote($quote_chars[$i], '#');  // escape characters with special meaning to regex
			$value_patterns[] = $quote_char.'[^'.$quote_char.']*'.$quote_char;
		}

		$regular_char = '[A-Za-z0-9:._/-]';
		$name_pattern = '([A-Za-z_]'.$regular_char.'*)';  // html attribute name
		$value_patterns[] = '-?[0-9]+(?:[.][0-9]+)?';
		$value_patterns[] = '\#?[A-Za-z0-9:._/,-]+';  // also accepts colors such as #ffa500 and lists such as original,web
		$value_pattern = '('.implode('|',$value_patterns).')';
		// tolerate spaces around the separator, e.g. preview_height= 400
		$pattern = '#(?<=\s|^)'.$name_pattern.'[ \t]*'.$separator.'[ \t]*'.$value_pattern.'(?=\s|$)#';

		$array = array();
		$matches = array();
		$result = preg_match_all($pattern, $string, $matches, PREG_SET_ORDER);
		if (!$result) {
			return false;
		}
		foreach ($matches as $match) {
			$name = $match[1];
			$value = trim($match[2], $quote_chars);
			$array[$name] = $value;
		}
		return $array;
	}

	/**
	* Parses the variable download_zip: a boolean (original images) or a list of options separated by commas.
	* @param mixed $value
	* @return array<string> Any of `original`, `web` and `avif`, in this order.
	*/
	protected static function as_zip_options($value): array {
		if ($value === true) {
			return array('original');
		}
		if (is_array($value)) {
			$tokens = $value;
		} elseif (is_string($value) || is_int($value)) {
			$tokens = preg_split('/[\s,;+|]+/', strtolower(trim((string) $value)), -1, PREG_SPLIT_NO_EMPTY);
			$tokens = $tokens === false ? array() : $tokens;
		} else {
			return array();
		}
		$map = array(
			'1' => 'original', 'true' => 'original', 'yes' => 'original', 'on' => 'original', 'original' => 'original', 'originals' => 'original',
			'web' => 'web', 'thumbs' => 'web', 'thumbnails' => 'web', 'miniatures' => 'web',
			'avif' => 'avif'
		);
		$found = array();
		foreach ($tokens as $token) {
			if (is_string($token) && isset($map[$token])) {
				$found[$map[$token]] = true;
			}
		}
		return array_values(array_filter(array('original', 'web', 'avif'), function ($name) use ($found) {
			return isset($found[$name]);
		}));
	}

	/**
	* Parses the list of image sets of the ZIP archives (variable zip_images).
	* @param mixed $value
	* @return array<string>
	*/
	protected static function as_zip_images($value): array {
		if (is_array($value)) {
			$tokens = $value;
		} elseif (is_string($value)) {
			$tokens = preg_split('/[\s,;+|]+/', strtolower(trim($value)), -1, PREG_SPLIT_NO_EMPTY);
			$tokens = $tokens === false ? array() : $tokens;
		} else {
			return array();
		}
		$map = array(
			'original' => 'original', 'originals' => 'original', 'origine' => 'original', 'originale' => 'original', 'originales' => 'original', '1' => 'original',
			'original-wm' => 'original-wm', 'originalwm' => 'original-wm', 'origine-wm' => 'original-wm', 'popup-wm' => 'original-wm', 'lightbox-wm' => 'original-wm',
			'popup' => 'popup', 'lightbox' => 'popup',
			'preview' => 'preview', 'previews' => 'preview', 'apercu' => 'preview', 'apercus' => 'preview',
			'preview-wm' => 'preview-wm', 'previews-wm' => 'preview-wm', 'apercu-wm' => 'preview-wm', 'apercus-wm' => 'preview-wm',
			'web' => 'web', 'avif' => 'avif'
		);
		$found = array();
		foreach ($tokens as $token) {
			if (is_string($token) && isset($map[$token])) {
				$found[$map[$token]] = true;
			}
		}
		return array_values(array_filter(array('original', 'original-wm', 'popup', 'preview', 'preview-wm', 'web', 'avif'), function ($name) use ($found) {
			return isset($found[$name]);
		}));
	}

	/**
	* Casts a value to a true or false value.
	* @param mixed $value
	*/
	protected static function as_boolean($value): bool {
		if (is_string($value)) {
			switch ($value) {
				case 'true':
				case 'on':
				case 'yes':
				case '1':
					return true;
				case 'false':
				case 'off':
				case 'no':
				case '0':
					return false;
			}
			return false;
		} else {
			return (bool) $value;
		}
	}

	/**
	* Selects a value from a set of values, or returns `null` if it is not in the set.
	* @template T of int|string
	* @param mixed $value Value to check against the list.
	* @param array<T> $list Non-empty array of allowed values.
	* @return ?T
	*/
	protected static function as_one_of($value, array $list) {
		$key = array_search($value, $list);
		if ($key !== false) {
			return $list[$key];  // equal but not necessarily identical to $value
		} else {
			return null;
		}
	}

	/**
	* Forces a value to one of the specified set of values.
	* @template T of int|string
	* @param mixed $value Value to check against the list.
	* @param array<T> $list Non-empty array of allowed values.
	* @param T|null $default Default value to return if value is not in list. Defaults to first element in the list.
	* @return T
	*/
	protected static function as_required_one_of($value, array $list, $default = null) {
		if (!isset($default)) {
			$default = $list[0];
		}
		$key = array_search($value, $list);
		if ($key !== false) {
			return $list[$key];  // equal but not necessarily identical to $value
		} else {
			return $default;
		}
	}

	/**
	* Casts a value to a nonnegative integer.
	* @param mixed $value A value to check.
	* @param int<0,max> $default Default value to return if the value is not a nonnegative integer.
	* @return ?int<0,max> A nonnegative integer or `null` if the value is missing.
	*/
	protected static function as_nonnegative_integer($value, int $default = 0): ?int {
		if ($value === null || $value === false || $value === '') {
			return null;
		} elseif (is_scalar($value)) {
			$value = (int) $value;
			if ($value < 0) {
				$value = $default;
			}
			return $value;
		} else {
			return null;
		}
	}

	/**
	* Forces a value to a nonnegative integer.
	* @param mixed $value A value to check.
	* @param int<0,max> $default Default value to return if the value is missing or is not a nonnegative integer.
	* @return int<0,max> A nonnegative integer.
	*/
	protected static function as_required_nonnegative_integer($value, int $default = 0): int {
		if ($value === null || $value === false || $value === '') {
			return $default;
		} elseif (is_scalar($value)) {
			$value = (int) $value;
			if ($value < 0) {
				$value = $default;
			}
			return $value;
		} else {
			return $default;
		}
	}

	/**
	* Casts a value to a positive integer.
	* @param mixed $value A value to check.
	* @param int<1,max> $default Default value to return if the value is not a positive integer.
	* @return ?int<1,max> A positive integer or `null` if the value is missing.
	*/
	protected static function as_positive_integer($value, int $default = 1): ?int {
		if ($value === null || $value === false || $value === '') {
			return null;
		} elseif (is_scalar($value)) {
			$value = (int) $value;
			if ($value == 0) {
				return null;
			} elseif ($value < 0) {
				return $default;
			} else {
				return $value;
			}
		} else {
			return null;
		}
	}

	/**
	* Forces a value to a positive integer.
	* @param mixed $value A value to check.
	* @param int<1,max> $default Default value to return if the value is missing or is not a positive integer.
	* @return int<1,max> A positive integer.
	*/
	protected static function as_required_positive_integer($value, int $default = 1): int {
		if ($value === null || $value === false || $value === '') {
			return $default;
		} elseif (is_scalar($value)) {
			$value = (int) $value;
			if ($value <= 0) {
				return $default;
			} else {
				return $value;
			}
		} else {
			return $default;
		}
	}

	/**
	* Casts a value to a percentage value.
	* @param mixed $value
	* @return int<0,100> A percentage value.
	*/
	protected static function as_percentage($value): int {
		if (!is_scalar($value)) {
			return 0;
		}
		$value = (int) $value;
		if ($value < 0) {
			$value = 0;
		}
		if ($value > 100) {
			$value = 100;
		}
		return $value;
	}

	/**
	* Casts a value to a CSS hexadecimal color specification.
	* @param mixed $value
	* @return ?string
	*/
	protected static function as_color($value): ?string {
		if (!isset($value) || $value === false) {
			return null;
		} elseif (is_string($value)) {
			if (preg_match('/^#?([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $value)) {  // a hexadecimal color code
				return '#'.ltrim($value, '#');
			} else {  //  a color name
				return PerlimpinpinGalleryColors::translate($value);
			}
		} elseif (is_int($value)) {
			return sprintf('#%06x', $value);  // convert integer into hexadecimal digits
		} else {
			return "transparent";
		}
	}

	/**
	* Casts a value to a CSS dimension measure with a unit.
	* @param mixed $value
	* @return ?string
	*/
	protected static function as_css_measure($value): ?string {
		if (!isset($value) || $value === false) {
			return null;
		} elseif (is_numeric($value)) {
			return $value.'px';
		} elseif (is_string($value) && preg_match('#^(?:(?:(?:0|[1-9][0-9]*)(?:[.][0-9]+)?(?:%|in|[cm]m|e[mx]|p[tcx])|0)\\b\\s*){1,4}$#', $value)) {  // "1px" or "1px 2em" or "1px 2em 3pt" or "1px 2em 3pt 4cm" or "1px 0 0 4cm"
			return $value;
		} else {
			return "0";
		}
	}

	/**
	* Converts bulletin board code into HTML markup code.
	* @param mixed $value
	*/
	protected static function as_bbcode($value): ?string {
		if (!is_scalar($value)) {
			return null;
		}
		$value = (string) $value;
		$value = preg_replace('#\[url\](.+?)\[/url\]#S', '<a href="$1">$1</a>', $value);
		if (empty($value)) {
			return $value;
		}
		$value = preg_replace('#\[url=(.+?)\](.+?)\[/url\]#S', '<a href="$1">$2</a>', $value);
		if (empty($value)) {
			return $value;
		}
		$value = str_replace(
			array("\r\n","\r","\n",'[b]','[/b]','[i]','[/i]','[u]','[/u]','[s]','[/s]','[sub]','[/sub]','[sup]','[/sup]'),
			array('<br/>','<br/>','<br/>','<b>','</b>','<i>','</i>','<u>','</u>','<strike>','</strike>','<sub>','</sub>','<sup>','</sup>'),
			$value
		);
		return $value;
	}

	/**
	* @param mixed $value
	* @return ?int
	*/
	protected static function as_accesslevel($value): ?int {  // spellchecker: disable-line
		if (empty($value)) {
			return null;
		} elseif (is_int($value) || is_float($value) || is_numeric($value)) {  // numeric access level
			return (int)$value;
		} elseif (is_string($value)) {  // access level as string
			if (version_compare(JVERSION, '4.0') >= 0) {
				/** @var Joomla\Database\DatabaseInterface */
				$db = Factory::getContainer()->get(Joomla\Database\DatabaseInterface::class);
			} else {
				/** @var Joomla\Database\DatabaseInterface */
				$db = Factory::getDBO();
			}
			$query = $db->getQuery(true);
			$query->select('a.id');
			$query->from('#__viewlevels AS a');  // spellchecker: disable-line
			$query->where('a.title = '.$db->quote($value));
			$db->setQuery($query);
			/** @var ?int */
			$result = $db->loadResult();
			if (PerlimpinpinGalleryDatabaseTypes::check()) {
				$result = PerlimpinpinGalleryDatabaseTypes::integer($result);
			}
			return $result;
		} else {
			return null;
		}
	}

	/**
	* Converts the given expression into a filter object.
	* @param PerlimpinpinGalleryFilter|string|null $expression
	* @return PerlimpinpinGalleryFilter A filter object.
	*/
	protected static function as_filter($expression): PerlimpinpinGalleryFilter {
		if ($expression instanceof PerlimpinpinGalleryFilter) {
			return $expression;
		} elseif (is_string($expression)) {
			$filter = new PerlimpinpinGalleryFilter('or');
			$disjunction = explode(';', $expression);  // a;b;c --> a or b or c
			foreach ($disjunction as $sub_expression) {
				$sub_filter = new PerlimpinpinGalleryFilter('and');
				$sub_filter->items = explode(',', $sub_expression);  // a,b,c --> a and b and c
				$filter->items[] = $sub_filter;
			}
			return $filter;
		} else {
			return new PerlimpinpinGalleryFilter('and');  // empty filter
		}
	}

	public function validate(): void {
		// apply in-place override for configuration settings
		if (!empty($this->settings)) {
			$settings = $this->settings;
			$this->settings = null;
			$this->setString($settings);
		}
	}
}

/**
* System-wide image gallery generation configuration parameters.
*/
class PerlimpinpinGalleryServiceParameters extends PerlimpinpinGalleryConfigurationBase {
	/**
	* Whether to support multilingual labeling.
	* @var bool
	*/
	public $multilingual = false;
	/**
	* Base directory for images.
	* @var string
	*/
	public $base_folder = 'images';
	/**
	* Base URL the directory for images corresponds to.
	* @var ?string
	* */
	public $base_url = null;
	/**
	* Subdirectory for thumbnail images.
	* @var string
	*/
	public $folder_thumb = 'thumb';
	/**
	* Subdirectory for preview images.
	* @var string
	*/
	public $folder_preview = 'preview';
	/**
	* Subdirectory for full-size images.
	* @var string|false
	*/
	public $folder_fullsize = false;
	/**
	* Subdirectory for watermarked images.
	* @var string
	*/
	public $folder_watermarked = 'watermarked';
	/**
	* Subdirectory for external script files.
	* @var string
	*/
	public $folder_script = 'script';
	/**
	* Whether to use Joomla cache folder, the Joomla media folder or the image source folder for storing generated images.
	* @var 'cache'|'media'|'source'
	*/
	public $cache_image = 'cache';
	/**
	* Whether to use Joomla cache folder for storing temporary generated content.
	* @var bool
	*/
	public $cache_content = true;
	/**
	* Metadata to extract from image files.
	* @var 'default'|'all'|'iptc'|'minimal'|'exif'|'none'
	*/
	public $metadata_filter = 'default';
	/**
	* Image processing library to use.
	* @var 'default'|'none'|'gd'|'gmagick'|'imagick'
	*/
	public $library_image = 'default';
	/**
	* Where to load Fancybox 3 from: the cdnjs content delivery network or a copy on this site (media/perlimpinpingallery-fancybox3).
	* @var 'cdn'|'local'
	*/
	public $fancybox3_source = 'cdn';
	/**
	* Whether to use uncompressed versions of lightbox and rotator engine scripts.
	* @var bool
	*/
	public $debug_client = false;
	/**
	* Whether to print verbose status messages of actions performed on the server.
	* @var 'default'|'none'|'laconic'|'verbose'
	*/
	public $debug_server = 'default';
	/**
	* Whether the debugging output (scripts, error messages, log) is reserved to administrators.
	* @var bool
	*/

	/** Diagnostic banners above the galleries, for logged-in administrators only. */
	public $diagnostic = false;
	/**
	* Whether database tables are flushed (truncated) when extension configuration is saved.
	* @var bool
	*/
	public $clean_database = false;

	/**
	* Whether the current visitor may see debugging output (error messages, detailed log, uncompressed scripts): super users only, never visitors.
	*/
	public function debugVisible(): bool {
		try {
			$user = Factory::getApplication()->getIdentity();
			return $user !== null && $user->authorise('core.admin');
		} catch (\Throwable $e) {
			return false;
		}
	}

	/**
	* Whether the diagnostic banners are switched on and the current visitor is an administrator (they are never shown to visitors).
	*/
	public function diagnosticVisible(): bool {
		if (!$this->diagnostic) {
			return false;
		}
		try {
			$user = Factory::getApplication()->getIdentity();
			return $user !== null && $user->authorise('core.admin');
		} catch (\Throwable $e) {
			return false;
		}
	}

	public function validate(): void {
		parent::validate();

		$this->multilingual = (bool) $this->multilingual;
		$this->tag_filter = filter_var($this->tag_filter, FILTER_VALIDATE_BOOLEAN);
		$this->tag_filter_all = trim(strip_tags((string) $this->tag_filter_all));
		$this->cache_image = (string) $this->cache_image;
		switch ($this->cache_image) {
			case 'cache':
			case 'media':
			case 'source':
				break;
			case '0':
				$this->cache_image = 'source';
				break;
			case '1':
			default:
				$this->cache_image = 'cache';
				break;
		}

		$this->cache_content = (bool) $this->cache_content;
		$this->metadata_filter = self::as_required_one_of($this->metadata_filter, array('default','all','iptc','minimal','exif','none'));
		$this->fancybox3_source = self::as_required_one_of($this->fancybox3_source, array('cdn','local'));
		switch ($this->library_image) {
			case 'gd':
				if (!is_gd_supported()) {
					$this->library_image = 'none';
				}
				break;
			case 'imagick':
				if (!is_imagick_supported()) {
					$this->library_image = 'none';
				}
				break;
			default:
				if (is_gd_supported()) {
					$this->library_image = 'gd';
				} elseif (is_imagick_supported()) {
					$this->library_image = 'imagick';
				} elseif (is_gmagick_supported()) {
					$this->library_image = 'gmagick';
				} else {
					$this->library_image = 'none';
				}
		}
		$this->debug_client = self::as_boolean($this->debug_client);
		$this->diagnostic = self::as_boolean($this->diagnostic);
		$this->debug_server = self::as_required_one_of($this->debug_server, array('default','none','laconic','verbose'));
		$this->clean_database = self::as_boolean($this->clean_database);
		$this->checkFolders();
	}

	private function checkFolders(): void {
		// determine if image base folder is absolute or relative
		if (preg_match('#^(?:[a-zA-Z]+:)?[/\\\\]#', $this->base_folder)) {  // an absolute path, which starts with a leading slash (UNIX) or a drive letter designation and a backslash (Windows)
			$folder = rtrim(str_replace('/', DIRECTORY_SEPARATOR, $this->base_folder), DIRECTORY_SEPARATOR);  // remove leading and trailing slashes
			$path = $folder;
		} else {  // a path relative to the Joomla root
			$folder = rtrim(str_replace('/', DIRECTORY_SEPARATOR, $this->base_folder), DIRECTORY_SEPARATOR);  // remove leading and trailing slashes
			$path = JPATH_ROOT.DIRECTORY_SEPARATOR.$folder;
		}

		// verify validity of path
		$path = realpath($path);
		if ($path === false) {
			throw new PerlimpinpinGalleryBaseFolderException($this->base_folder);
		}
		$this->base_folder = $path;

		// deduce base URL from base folder if not set
		$base_url = !empty($this->base_url) ? $this->base_url : null;
		if (!isset($base_url) && strpos($path, JPATH_ROOT.DIRECTORY_SEPARATOR) === 0) {  // starts with Joomla root folder
			$base_url = Uri::base(true).str_replace(DIRECTORY_SEPARATOR, '/', substr($path, strlen(JPATH_ROOT)));  // build path relative to Joomla root
		}

		// verify presence of base URL
		if (!isset($base_url)) {
			throw new PerlimpinpinGalleryBaseURLException();
		}

		// trim excess trailing slash
		$this->base_url = rtrim($base_url, '/');

		// thumbnail folder (either inside image folder or cache folder)
		if (!is_filename($this->folder_thumb)) {
			throw new PerlimpinpinGalleryInvalidFolderException($this->folder_thumb, 'PERLIMPINPINGALLERY_IMAGETYPE_THUMB');
		}

		// preview image folder (either inside image folder or cache folder)
		if (!is_filename($this->folder_preview)) {
			throw new PerlimpinpinGalleryInvalidFolderException($this->folder_preview, 'PERLIMPINPINGALLERY_IMAGETYPE_PREVIEW');
		}

		// full size image folder
		if ($this->folder_fullsize) {
			if (!is_filename($this->folder_fullsize)) {
				throw new PerlimpinpinGalleryInvalidFolderException($this->folder_fullsize, 'PERLIMPINPINGALLERY_IMAGETYPE_FULLSIZE');
			}
		} else {  // no folder available for high-resolution images
			$this->folder_fullsize = false;
		}

		// watermarked image folder (either inside image folder or cache folder)
		if (!is_filename($this->folder_watermarked)) {
			throw new PerlimpinpinGalleryInvalidFolderException($this->folder_watermarked, 'PERLIMPINPINGALLERY_IMAGETYPE_WATERMARKED');
		}

		// check that generated images folders are all different
		$folder_counts = array_count_values(
			array_filter(
				array(
					$this->folder_thumb,
					$this->folder_preview,
					$this->folder_fullsize,
					$this->folder_watermarked
				)
			)
		);
		foreach ($folder_counts as $folder => $count) {
			if ($count > 1) {
				throw new PerlimpinpinGalleryFolderConflictException($folder);
			}
		}
	}
}

/**
* Parameter values for images galleries.
*
* Parameters have a priority which is enforced with a stack mechanism. Settings with higher
* priority (near top of stack) override settings with lower priority (near bottom of stack).
* (1) Factory values, as set in class property initializers, have the lowest precedence.
* (2) Global values are defined in the administration back-end, and typically set using
*     a Registry object.
* (3) Local values are usually specified directly in the article body, with activation tag
*     attribute values, and typically set using a parameter string of name-value pairs.
*/
class PerlimpinpinGalleryGalleryParameters extends PerlimpinpinGalleryConfigurationBase {
	/**
	* Title of Joomla module that acts as a base template for parameter values.
	*
	* This parameter accepts a <em>mod_perlimpinpingallery</em> module title, whose configuration parameters act as a base for
	* plug-in parameters. In-line parameters specified in the plug-in activation tag override those parameters
	* inherited from the base module. This lets users set some default parameter values on the configuration page of
	* a module, and specify the module title in the plug-in activation tag as a single parameter or add some further
	* overrides. The module must be accessible in the context where it is referenced, i.e. it must be enabled,
	* assigned to the same menu item that the content is assigned to in which the activation tag is typed (or assigned
	* to all pages), and the user must have the appropriate access rights.
	* @var ?string
	*/
	public $base_module = null;
	/**
	* The JavaScript lightbox engine to use, or `null` to disable the lightbox engine.
	* @var ?string
	* @example <kbd>{gallery lightbox=boxplus/dark}my-folder{/gallery}</kbd> uses the boxplus pop-up window dark theme to display images when a preview image is clicked.
	*/
	public $lightbox = 'boxplusx';
	/**
	* The JavaScript image rotator engine to use, or `null` to disable the rotator engine.
	* @var ?string
	*/
	public $rotator = 'slideplus';
	/**
	* The JavaScript image caption engine to use, or `null` to disable the caption engine.
	* @var ?string
	*/
	public $caption = 'captionplus';
	/**
	* Unique identifier to use for gallery.
	* @var ?string
	*/
	public $id = null;
	/**
	* Image gallery source.
	* @var ?string
	*/
	public $source = null;

	/**
	* The way the gallery is rendered in HTML.
	* @var 'fixed'|'flow'|'packed'|'hidden'
	*/
	public $layout = 'fixed';
	/**
	* Number of rows per rotator page.
	* Applicable to fixed (grid) layout.
	* @var ?int<1,max>
	* @example <kbd>{gallery layout=fixed rows=2 cols=3}my-folder{/gallery}</kbd> shows a gallery in a 2-by-3 grid arrangement.
	*/
	public $rows = null;
	/**
	* Number of columns per rotator page.
	* Applicable to fixed (grid) layout.
	* @var ?int<1,max>
	*/
	public $cols = null;
	/**
	* Number of items to show in a single layout unit.
	* Applicable to flow and packed layout.
	* @var ?int<1,max>
	*/
	public $limit = null;
	/**
	* Maximum number of preview images to show in the gallery.
	* @var ?int<1,max>
	* @example <kbd>{gallery rows=2 cols=3 maxcount=5}my-folder{/gallery}</kbd> shows at most 5 preview images arranged in a 2-by-3 grid.
	*/
	public $maxcount = null;  // spellchecker: disable-line
	/**
	* Width of preview images [px].
	* @var ?int<1,max>
	*/
	public $preview_width = null;
	/**
	* Height of preview images [px].
	* @var ?int<1,max>
	*/
	public $preview_height = null;
	/**
	* Whether to allow cropping images for more aesthetic preview images.
	* @var bool
	*/
	public $preview_crop = true;
	/**
	* Scale factor for preview images targeted at retina displays.
	* @var float
	*/
	public $preview_retina_scale = PERLIMPINPINGALLERY_RETINA_SCALE;
	/**
	* Width of thumbnail images [px].
	* @var ?int<1,max>
	*/
	public $thumb_width = null;
	/**
	* Height of thumbnail images [px].
	* @var ?int<1,max>
	*/
	public $thumb_height = null;
	/**
	* Whether to allow cropping images for more aesthetic thumbnails.
	* @var bool
	*/
	public $thumb_crop = true;
	/**
	* Scale factor for thumbnail images targeted at retina displays.
	* @var float
	*/
	public $thumb_retina_scale = PERLIMPINPINGALLERY_RETINA_SCALE;
	/**
	* JPEG quality.
	* @var int<0,100>
	*/
	public $quality = 85;
	/**
	* File format of previews and thumbnails: 'original' keeps the format of each image, 'webp' and 'avif' give lighter files.
	* @var 'original'|'webp'|'avif'
	* @example <kbd>{gallery image_format=webp}fruit{/gallery}</kbd> writes the previews of JPEG and PNG images as WebP files.
	*/
	public $image_format = 'original';
	/**
	* Native lazy loading: previews from this position onward (1-based count of images already loaded immediately) are loaded when they come near the screen; 0 loads everything at once.
	* @var int<0,max>
	* @example <kbd>{gallery lazy_after=12}fruit{/gallery}</kbd> loads the first 12 previews at once and the others while the visitor scrolls.
	*/
	public $lazy_after = 0;
	/**
	* Long gallery: only the first `maxcount` previews are shown, the others appear on demand, in the page, by batches.
	* `button` shows a "Show more" button under the gallery, `scroll` loads the next batch by itself when the visitor reaches the end of the gallery (the button stays as a fallback), `none` shows only `maxcount` previews. Needs `maxcount` and the layout `flow`.
	* @var 'none'|'button'|'scroll'
	* @example <kbd>{gallery layout=flow maxcount=24 load_more=button}my-folder{/gallery}</kbd> shows 24 previews and a button that shows the next 24.
	*/
	public $load_more = 'none';
	/**
	* Number of previews added each time with `load_more`; 0 uses the value of `maxcount`.
	* @var int<0,max>
	* @example <kbd>{gallery layout=flow maxcount=24 load_more=scroll load_more_count=12}my-folder{/gallery}</kbd> adds 12 previews at a time.
	*/
	public $load_more_count = 0;
	/**
	* Whether `load_more` is in effect (computed: it needs `maxcount` and the layout `flow`; the pop-up window still browses all the photos).
	* @var bool
	*/
	public $load_more_active = false;
	/**
	* Fluid grid (layout `flow`): number of columns on a computer (page width of 992 px and more). The gallery then fills the width of the page and the previews are scaled to their column; 0 keeps the previews at their own size.
	* @var int<0,12>
	* @example <kbd>{gallery layout=flow columns=4 columns_mobile=2}my-folder{/gallery}</kbd> shows 4 columns on a computer, 3 on a tablet and 2 on a phone.
	*/
	public $columns = 0;
	/**
	* Fluid grid: number of columns on a tablet (page width from 576 to 991 px); 0 takes the value of `columns`, 3 at most.
	* @var int<0,12>
	*/
	public $columns_tablet = 0;
	/**
	* Fluid grid: number of columns on a phone (page width under 576 px); 0 takes the value for the tablet, 2 at most.
	* @var int<0,12>
	*/
	public $columns_mobile = 0;
	/**
	* Fluid grid: space between the previews (CSS length), 8px by default.
	* @var ?string
	*/
	public $columns_gap = null;
	/**
	* Fluid grid (layout flow): arrangement of the previews.
	* "grid": cells of the same size (default); "justified": rows of the same height that fill the width of the page, each preview in its natural proportions;
	* "masonry": columns in which each preview keeps its natural proportions and the next one goes right under it.
	* Previews are not cropped in the two last arrangements.
	* @var string
	* @example <kbd>{gallery layout=flow grid_style=justified preview_height=250}my-folder{/gallery}</kbd> shows rows of previews of the same height.
	*/
	public $grid_style = 'grid';
	/**
	* Arrangement that is really applied: 'justified' or 'masonry', or null for a plain list or a grid (computed from the other settings).
	* @var ?string
	*/
	public $grid_style_active = null;
	/**
	* Columns of the fluid grid on a computer, a tablet and a phone (computed from `columns`, `columns_tablet` and `columns_mobile`), or `null` when the gallery is not a fluid grid.
	* @var ?array{int,int,int}
	*/
	public $columns_effective = null;
	/**
	* Also write the large images of the pop-up window in the format chosen with image_format (the original images are kept).
	* @var bool
	* @example <kbd>{gallery image_format=webp convert_full=1}fruit{/gallery}</kbd> shows WebP copies of the JPEG and PNG images in the pop-up window.
	*/
	public $convert_full = false;

	/**
	* True when the large images of the pop-up window are WebP/AVIF copies.
	*/
	public function isFullConverted(): bool {
		return self::as_boolean($this->convert_full) && ($this->image_format === 'webp' || $this->image_format === 'avif');
	}
	/**
	* Alignment of image gallery.
	* @var 'left'|'center'|'right'|'before'|'after'|'left-float'|'right-float'|'before-float'|'after-float'|'left-clear'|'right-clear'|'before-clear'|'after-clear'
	* @example <kbd>{gallery alignment=before-float}fruit{/gallery}</kbd> left-aligns the gallery on an English site, allowing text to wrap around.
	*/
	public $alignment = 'before';
	/**
	* Whether the lightbox engine automatically centers the image in the browser window.
	* @var bool
	*/
	public $lightbox_autocenter = true;
	/**
	* Whether the lightbox engine automatically reduces oversized images.
	* @var bool
	*/
	public $lightbox_autofit = true;
	/**
	* Position to show small thumbnails for faster navigation inside the lightbox.
	* @var null|'inside'|'outside'
	*/
	public $lightbox_thumbs = null;
	/**
	* Time (in milliseconds) an image is shown before navigating to the next in a slideshow.
	* @var ?int<0,max>
	* @example <kbd>{gallery lightbox-slideshow=4000}fruit{/gallery}</kbd> makes a slideshow control button appear in the pop-up window; pressing the button will trigger a slideshow, automatically showing the next image after 4 seconds of delay.
	*/
	public $lightbox_slideshow = null;
	/**
	* Whether to automatically activate slideshow mode when the lightbox opens.
	* @example <kbd>{gallery lightbox-slideshow=4000 lightbox-autostart=1}fruit{/gallery}</kbd> triggers a slideshow when the pop-up window appears, automatically showing the next image after 4 seconds of delay.
	* @var bool
	*/
	public $lightbox_autostart = false;
	/**
	* Whether a video starts playing as soon as it is opened in the pop-up window (the browser may refuse when the video has sound).
	* @example <kbd>{gallery video-autoplay=1 video-muted=1}clips{/gallery}</kbd> plays each video as soon as it opens, without sound.
	* @var bool
	*/
	public $video_autoplay = false;
	/**
	* Whether each video is played directly on the page, in a player of its own, instead of opening in the pop-up window. Playback controls are then always shown, unless the video starts by itself.
	* @example <kbd>{gallery video-inline=1 preview_width=640 preview_height=360}clips{/gallery}</kbd> shows each video of the folder as a player on the page.
	* @var bool
	*/
	public $video_inline = false;
	/**
	* Whether the playback controls of a video are shown at once, instead of after pressing the play button.
	* @example <kbd>{gallery video-controls=1}clips{/gallery}</kbd>
	* @var bool
	*/
	public $video_controls = false;
	/**
	* Whether a video starts again from the beginning when it ends.
	* @example <kbd>{gallery video-loop=1}clips{/gallery}</kbd>
	* @var bool
	*/
	public $video_loop = false;
	/**
	* Whether a video is played without sound.
	* @example <kbd>{gallery video-muted=1}clips{/gallery}</kbd>
	* @var bool
	*/
	public $video_muted = false;
	/**
	* Text of a link in the article that opens the whole gallery in the pop-up window; the gallery itself is not shown on the page.
	* @example <kbd>{gallery trigger-text='Voir les photos' lightbox=boxplusx}dossier{/gallery}</kbd> shows the link "Voir les photos" instead of the image previews.
	* @var ?string
	*/
	public $trigger_text = null;
	/**
	* Whether the number of images is appended to the text link, e.g. "Voir les photos (12)".
	* @example <kbd>{gallery trigger-text='Voir les photos' trigger-count=1}dossier{/gallery}</kbd>
	* @var bool
	*/
	public $trigger_count = false;
	/**
	* Whether the activation tag of this gallery sets `alignment` itself; the text link that opens a gallery is then aligned like a gallery (on a line of its own), otherwise it stays in the line of text.
	* @var bool
	*/
	public $alignment_given = false;
	/**
	* Show one preview per subfolder of the folder named in the tag, each opening the gallery of its own subfolder, instead of one gallery of all the images.
	* @example <kbd>{gallery folders=1}voyages{/gallery}</kbd> shows one thumbnail for every subfolder of "voyages", with the name of the subfolder below it.
	* @var bool
	*/
	public $folders = false;
	/**
	* Show the name of the subfolder below its thumbnail when one preview per subfolder is shown.
	* @example <kbd>{gallery folders=1 folders_label=0}voyages{/gallery}</kbd> shows the thumbnails of the subfolders without their names.
	* @var bool
	*/
	public $folders_label = true;
	/**
	* Show the number of photos of the subfolder next to its name when one preview per subfolder is shown.
	* @example <kbd>{gallery folders=1 folders_count=1}voyages{/gallery}</kbd> shows "Corsica · 24 photos" below the thumbnail of the subfolder "Corsica".
	* @var bool
	*/
	public $folders_count = false;
	/**
	* Lightbox transition effect easing equation.
	* @var string
	*/
	public $lightbox_transition = 'linear';
	/**
	* Orientation of image gallery viewport.
	* @var 'horizontal'|'vertical'
	*/
	public $rotator_orientation = 'horizontal';
	/**
	* Position of navigation and paging controls.
	* @var 'bottom'|'top'|'none'|'both'
	*/
	public $rotator_navigation = 'bottom';
	/**
	* Show control buttons in navigation bar.
	* @var bool
	*/
	public $rotator_buttons = true;
	/**
	* Show page links in navigation bar.
	* @var bool
	*/
	public $rotator_links = true;
	/**
	* User action to advance the rotator.
	* @var 'click'|'mouseover'
	*/
	public $rotator_trigger = 'click';
	/**
	* Unit the rotator advances upon a single mouse click.
	* @var 'single'|'page'
	* @example <kbd>{gallery rows=2 cols=3 rotator-orientation=horizontal rotator-step=single}my-gallery{/gallery}</kbd> causes the rotator to advance by a single column when using navigation controls <em>Previous</em> and <em>Next</em>.
	*/
	public $rotator_step = 'single';
	/**
	* Time (in milliseconds) taken for the rotator to move from one page to another [ms].
	* @var ?int<0,max>
	* @example <kbd>{gallery rotator-duration=800}fruit{/gallery}</kbd> makes the slide animation between pages take 0.8 seconds.
	*/
	public $rotator_duration = null;
	/**
	* Animation delay (in milliseconds).
	* @var ?int<0,max>
	*/
	public $rotator_delay = null;
	/**
	* Alignment of rotator items within their container.
	* @var 'c'|'n'|'ne'|'e'|'se'|'s'|'sw'|'w'|'nw'
	*/
	public $rotator_alignment = 'c';
	/**
	* Rotator transition effect easing equation.
	* @var string
	*/
	public $rotator_transition = 'linear';
	/**
	* Whether the rotator (and the lightbox) engine wraps around.
	* @var bool
	*/
	public $loop = true;
	/**
	* Display engine shortcut: a name such as "showplus" selects that engine for the gallery.
	* @var ?string
	* @example <kbd>{gallery engine=showplus}my-folder{/gallery}</kbd> shows the images of the folder as a showplus slideshow.
	*/
	public $engine = null;
	/**
	* showplus slideshow width (any CSS length).
	* @var string
	*/
	public $showplus_width = '100%';
	/**
	* showplus slideshow height (any CSS length).
	* @var string
	*/
	public $showplus_height = '400px';
	/**
	* Position of the showplus thumbnail navigation bar.
	* @var 'bottom'|'top'|'start'|'end'|'hidden'
	*/
	public $showplus_navigation = 'bottom';
	/**
	* Whether the showplus previous and next buttons are shown.
	* @var bool
	*/
	public $showplus_buttons = true;
	/**
	* Position of captions in the showplus slideshow.
	* @var 'bottom'|'top'|'hidden'
	*/
	public $showplus_captions = 'bottom';
	/**
	* Time (in milliseconds) each image is shown in the showplus slideshow [ms].
	* @var int
	*/
	public $showplus_delay = 3000;
	/**
	* Duration (in milliseconds) of the showplus transition animation [ms].
	* @var int
	*/
	public $showplus_duration = 800;
	/**
	* Transition effects used by showplus (fade, fold, push, scan, scan-horizontal, scan-vertical, circle, kenburns).
	* @var list<string>
	* @example <kbd>{gallery engine=showplus showplus-effects='fade,kenburns'}my-folder{/gallery}</kbd>
	*/
	public $showplus_effects = array('fade', 'push', 'scan', 'kenburns');
	/**
	* Easing equation of the showplus transition animation.
	* @var string
	*/
	public $showplus_easing = 'sine';
	/**
	* Timing of the showplus easing equation.
	* @var 'in'|'out'|'in:out'
	*/
	public $showplus_timing = 'in:out';
	/**
	* Order in which showplus shows the images.
	* @var 'normal'|'reverse'|'random'
	*/
	public $showplus_order = 'normal';
	/**
	* Action when a showplus slide is clicked: open the lightbox, follow the link set in the image summary, or nothing.
	* @var 'lightbox'|'link'|'none'
	*/
	public $showplus_click = 'lightbox';
	/**
	* Browser window in which links of showplus slides open.
	* @var '_self'|'_blank'|'_parent'|'_top'
	*/
	public $showplus_target = '_self';
	/**
	* Background color behind showplus images (letter-boxing), or `null` for none.
	* @var ?string
	*/
	public $showplus_background = null;
	/**
	* Caption visibility.
	* @var 'none'|'mouseover'|'always'
	*/
	public $caption_visibility = 'mouseover';
	/**
	* Position of image captions.
	* @var 'overlay-bottom'|'overlay-top'|'bottom'|'top'|'below'|'above'
	*/
	public $caption_position = 'overlay-bottom';
	/**
	* Caption area height in CSS length units, or false for default (inherit from sigplus.css).
	* @var ?string
	*/
	public $caption_height = null;
	/**
	* The name of the file from where text for captions is drawn.
	* @var string
	*/
	public $caption_source = 'labels.txt';
	/**
	* Default title to assign to images.
	* @var ?string
	*/
	public $caption_title = null;
	/**
	* Default description to assign to images.
	* @var ?string
	*/
	public $caption_summary = null;
	/**
	* Title template used to build the image title.
	* @var ?string
	*/
	public $caption_title_template = null;
	/**
	* Description template used to build the image description.
	* @var ?string
	*/
	public $caption_summary_template = null;
	/**
	* Map of the photos that have GPS coordinates: not shown, above the gallery or below it.
	* @var string
	* @example <kbd>{gallery map=above map_height=400px}my-folder{/gallery}</kbd>
	*/
	public $map = 'none';
	/**
	* Height of the photo map (CSS length).
	* @var string
	*/
	public $map_height = '350px';
	/**
	* Access level required to see the gallery at all. Visitors without this access level see nothing in place of the gallery.
	* @var ?int
	* @example <kbd>{gallery access="Registered"}my-folder{/gallery}</kbd> shows the gallery to registered users only (on a standard Joomla installation).
	*/
	public $access = null;
	/**
	* Message shown in place of the gallery to visitors who lack the required access level, or `null` for none.
	* @var ?string
	* @example <kbd>{gallery access=2 access_message='Gallery reserved for registered users'}my-folder{/gallery}</kbd>
	*/
	public $access_message = null;
	/**
	* Password that visitors have to enter to see the gallery, or an empty string for none. Written in clear in the activation tag: whoever can edit the article can read it.
	* @var string
	* @example <kbd>{gallery password=sunshine password_hint='the name of our dog'}my-folder{/gallery}</kbd>
	*/
	public $password = '';
	/**
	* Hint shown with the password prompt, or `null` for none.
	* @var ?string
	*/
	public $password_hint = null;
	/**
	* Access level required to download original image.
	* @var ?int
	* @example <kbd>{gallery download="Registered"}my-folder{/gallery}</kbd> makes the gallery accessible to registered users only (on a standard Joomla installation).
	*/
	public $download = null;
	/**
	* Access level required to display metadata information.
	* @var ?int
	*/
	public $metadata = null;
	/**
	* Client-side protection for images.
	* @var bool
	*/
	public $protection = false;
	/**
	* Offer links to download all the images of the gallery as ZIP archives. Visitors need the access level set with the variable download.
	* Set to 1 (or `original`) for the original images, `web` for reduced images (see zip_width) with the watermark,
	* `avif` for reduced AVIF images with the watermark; several options can be combined with commas. Stored as a list of options.
	* @var array<string>
	* @example <kbd>{gallery download=2 download_zip=original,web,avif watermark_text="perlimpinpin.fr"}my-folder{/gallery}</kbd> adds three links under the gallery, one for each kind of ZIP archive, for registered users (on a standard Joomla installation).
	*/
	public $download_zip = array();
	/**
	* Longest side, in pixels, of the images of the `web` and `avif` ZIP archives.
	* @var int
	* @example <kbd>{gallery download=2 download_zip=web zip_width=1200}my-folder{/gallery}</kbd>
	*/
	public $zip_width = 1600;
	/**
	* Which images each ZIP archive of `download_zip` contains. A list, each item gives one link under the gallery:
	* `original` (original files, no watermark), `original-wm` (full-size images with the watermark, the same as the images of the pop-up window),
	* `popup` (images of the pop-up window without watermark: the WebP/AVIF copy when the gallery converts large images, otherwise the original),
	* `preview` (previews without watermark), `preview-wm` (previews with watermark), `web` and `avif` (reduced images with watermark, see zip_width).
	* Empty: the options of `download_zip` are used. Stored as a list of options.
	* @var array<string>
	* @example <kbd>{gallery download=2 download_zip=1 zip_images=original,original-wm,preview watermark_text="perlimpinpin.fr"}my-folder{/gallery}</kbd>
	*/
	public $zip_images = array();
	/**
	* Show only the ZIP download links of the gallery, not the photos: an activation tag of its own, for example below the gallery.
	* The gallery folder is only indexed, no preview is made. Needs `download` and `download_zip`; the options with watermark need the same
	* watermark and preview settings as the gallery shown above, whose prepared images they use.
	* @var bool
	* @example <kbd>{gallery download=2 download_zip=1 zip_images=original,preview zip_only=1}my-folder{/gallery}</kbd> shows only the two ZIP links of my-folder.
	*/
	public $zip_only = false;
	/**
	* Add a share button for the photo shown in the pop-up window (BoxPlus pop-up window only).
	* The button shares the address of the page that opens the pop-up window on that photo (the page address followed by
	* `#photo-GALLERY-N`); the value `file` shares the address of the image file instead.
	* @var bool|string
	* @example <kbd>{gallery share=1}my-folder{/gallery}</kbd> adds a button that shares the address of the page at the photo, or copies it.
	* @example <kbd>{gallery share=file}my-folder{/gallery}</kbd> shares the address of the image file.
	*/
	public $share = false;
	/**
	* Show a bar of buttons above the gallery with one button per tag ("tags=" in "labels.txt"); a visitor shows only the photos with the tag pressed.
	* Works in the flow layout (`layout=flow`).
	* @var bool
	* @example <kbd>{gallery layout=flow tag_filter=1}my-folder{/gallery}</kbd> shows the buttons "All", "Landscapes", "Hikes"... above the gallery.
	*/
	public $tag_filter = false;
	/**
	* Text of the button that shows all the photos in the filter bar; the default is the translated word for "All".
	* @var string
	* @example <kbd>{gallery layout=flow tag_filter=1 tag_filter_all="Everything"}my-folder{/gallery}</kbd>
	*/
	public $tag_filter_all = '';
	/**
	* Margin [px] (with or without unit), or `null` for default (inherit from sigplus.css).
	* @var ?string
	* @example <kbd>{gallery preview-margin=4}my-folder{/gallery}</kbd> adds a margin of 4&nbsp;pixels around the border of each image in the gallery.</td>
	*/
	public $preview_margin = null;
	/**
	* Border width [px] (with or without unit), or `null` for default (inherit from sigplus.css).
	* @var ?string
	*/
	public $preview_border_width = null;
	/**
	* Corner radius of the previews [px] (with or without unit, e.g. 12, 12px, 50%), or `null` for square corners.
	* @var ?string
	* @example <kbd>{gallery preview_border_radius=12}my-folder{/gallery}</kbd> rounds the corners of each image with a radius of 12&nbsp;pixels.
	*/
	public $preview_border_radius = null;
	/**
	* Border style, or `null` for default (inherit from sigplus.css).
	* @var ?string
	*/
	public $preview_border_style = null;
	/**
	* Border color as a hexadecimal value in between "#000000" and "#ffffff" inclusive, a standard color name, or `null` for default (inherit from sigplus.css).
	* @var ?string
	* @example <kbd>{gallery preview-border-width=1 preview-border-style=dotted preview-border-color="#000000"}my-folder{/gallery}</kbd> adds a black dotted border of a single pixel width around each image in the gallery.
	*/
	public $preview_border_color = null;
	/**
	* Padding [px] (with or without unit), or `null` for default (inherit from sigplus.css).
	* @var ?string
	*/
	public $preview_padding = null;
	/**
	* Sort criterion.
	* @var int
	* @example <kbd>{gallery sort-criterion=filename sort-order=asc}my-folder{/gallery}</kbd> sorts images in the gallery by filename in ascending order (A to Z).
	*/
	public $sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME;
	/**
	* Sort order, ascending or descending.
	* @var int
	* @example <kbd>{gallery sort-criterion=mtime sort-order=desc}my-gallery{/gallery}</kbd> sorts images in the gallery by last modification time in descending order (image last uploaded first).
	*/
	public $sort_order = PERLIMPINPINGALLERY_SORT_ASCENDING;
	/**
	* Splits the gallery into blocks with a heading, by the date the photos were taken (EXIF date, or last modified time when the photo has none).
	* Works with the layouts `fixed`, `flow` and `packed`; the headings come from the images shown on the page, in the order of the gallery.
	* Use together with `sort_criterion=taken` to keep each day together.
	* @var 'none'|'day'|'month'|'year'
	* @example <kbd>{gallery sort_criterion=taken group_by=day layout=flow}my-trip{/gallery}</kbd> shows one heading per day of the trip.
	*/
	public $group_by = 'none';
	/**
	* Depth limit for scanning directory hierarchies recursively. Use -1 to set no recursion limit.
	* @var int<-1,max>
	*/
	public $depth = 0;
	/**
	* The position of the watermark within the image [n|ne|e|se|s|sw|w|nw|c], or `null` for no watermark.
	* @var null|'n'|'ne'|'e'|'se'|'s'|'sw'|'w'|'nw'|'c'
	* @example <kbd>{gallery watermark-position=se watermark-x=15 watermark-y=10}buildings{/gallery}</kbd> applies a watermark to each image in the folder <kbd>buildings</kbd>. The watermark is placed in the bottom right (southeast) corner, 15 pixels from the right edge and 10 pixels from the bottom edge.
	*/
	public $watermark_position = null;
	/**
	* The distance to keep from the left or right edge, as appropriate.
	* @var int<0,max>
	*/
	public $watermark_x = 0;
	/**
	* The distance to keep from the top or bottom edge, as appropriate.
	* @var int<0,max>
	*/
	public $watermark_y = 0;
	/**
	* Set to 0 to switch the watermark off for a gallery (e.g. when it is set for the whole site).
	* @var int|bool
	* @example <kbd>{gallery watermark=0}buildings{/gallery}</kbd> shows the images without the site-wide watermark.
	*/
	public $watermark = 1;
	/**
	* Site-wide switch set in the plug-in settings: when off, galleries have no watermark unless their tag gives a watermark-position.
	* @var int|bool
	*/
	public $watermark_site = 1;
	/**
	* Text to use as a watermark. When set, it is used instead of the watermark image file.
	* @var ?string
	* @example <kbd>{gallery watermark-position=se watermark-text="© My name" watermark-color=#ffffff watermark-opacity=70}buildings{/gallery}</kbd>
	*/
	public $watermark_text = null;
	/**
	* Font of the watermark text, one of the fonts shipped with the plug-in.
	* @var string
	*/
	public $watermark_font = 'dejavu-sans-bold';
	/**
	* Color of the watermark text.
	* @var ?string
	*/
	public $watermark_color = '#ffffff';
	/**
	* Width of the watermark as a percentage of the image width (0 keeps the original size of a watermark image; text then uses 20 %).
	* @var int<0,100>
	*/
	public $watermark_size = 0;
	/**
	* Opacity of the watermark in percent (100 is opaque).
	* @var int<0,100>
	*/
	public $watermark_opacity = 100;
	/**
	* Logo picked in the Joomla media manager (path relative to the site root, e.g. <kbd>images/logo.png</kbd>). PNG, JPEG, GIF or WebP.
	* @var ?string
	*/
	public $watermark_logo = null;
	/**
	* Set to 1 to also burn the watermark into previews and thumbnails (otherwise it is only on the enlarged image).
	* @example <kbd>{gallery watermark-position=se watermark-text="© My name" watermark-preview=1}buildings{/gallery}</kbd>
	* @var int
	*/
	public $watermark_preview = 0;
	/**
	* Image files that must not get the watermark: file names (or the end of a path) separated by commas, with `*` and `?` as wildcards.
	* The comparison ignores letter case. Images listed here are shown and downloaded without watermark.
	* @example <kbd>{gallery watermark-position=se watermark-text="© My name" watermark-exclude="logo.png, *-libre.jpg"}buildings{/gallery}</kbd>
	* @var string|array<int,string>|null
	*/
	public $watermark_exclude = null;

	/** Fonts shipped with the plug-in (key => file name in the fonts folder). */
	public const WATERMARK_FONTS = array(
		'dejavu-sans' => 'DejaVuSans.ttf',
		'dejavu-sans-bold' => 'DejaVuSans-Bold.ttf',
		'dejavu-serif' => 'DejaVuSerif.ttf',
		'dejavu-serif-bold' => 'DejaVuSerif-Bold.ttf',
		'dejavu-serif-italic' => 'DejaVuSerif-Italic.ttf',
		'dejavu-mono' => 'DejaVuSansMono.ttf',
		'liberation-sans' => 'LiberationSans-Regular.ttf'
	);

	/**
	* Short tag identifying the watermark burned into previews and thumbnails, or an empty string when they carry none.
	*/
	public function getPreviewWatermarkTag(): string {
		if (!self::as_boolean($this->watermark_preview) || !isset($this->watermark_position)) {
			return '';
		}
		return substr(md5($this->watermark_x.$this->watermark_position.$this->watermark_y.'~'.$this->getWatermarkSignature()), 0, 8);
	}

	/**
	* Applies settings given in an activation tag. A watermark text or logo given in the tag replaces the one set in the plug-in
	* (a tag with only a logo shows that logo, not the default text, and the other way round); a tag with both uses the text.
	* @param array<string,mixed> $params Associative array of parameter names and values.
	* @param bool $exact Whether to use the exact value or attempt to guess its type.
	*/
	public function setArray(array $params, bool $exact = true): void {
		$given = array();
		foreach ($params as $key => $value) {
			$key = str_replace('-', '_', (string) $key);
			if (($key === 'watermark_text' || $key === 'watermark_logo') && is_string($value) && trim($value) !== '') {
				$given[$key] = true;
			}
			if ($key === 'alignment' && is_string($value) && trim($value) !== '') {
				$this->alignment_given = true;
			}
		}
		if (isset($given['watermark_logo']) && !isset($given['watermark_text'])) {
			$this->watermark_text = null;
		} elseif (isset($given['watermark_text']) && !isset($given['watermark_logo'])) {
			$this->watermark_logo = null;
		}
		parent::setArray($params, $exact);
	}

	/**
	* Applies settings from a configuration object (module or plug-in). As with an activation tag, a logo given without text
	* replaces the text inherited from the plug-in, and a text given without logo replaces the inherited logo.
	* @param ?object $params
	*/
	public function setParameters(?object $params): bool {
		if (isset($params)) {
			$text = $params instanceof stdClass ? ($params->watermark_text ?? null) : (method_exists($params, 'get') ? $params->get('watermark_text') : null);
			$logo = $params instanceof stdClass ? ($params->watermark_logo ?? null) : (method_exists($params, 'get') ? $params->get('watermark_logo') : null);
			$has_text = is_string($text) && trim($text) !== '';
			$has_logo = is_string($logo) && trim($logo) !== '';
			if ($has_logo && !$has_text) {
				$this->watermark_text = null;
			} elseif ($has_text && !$has_logo) {
				$this->watermark_logo = null;
			}
		}
		return parent::setParameters($params);
	}

	/**
	* Short signature of the text/logo/size/opacity settings of the watermark.
	*/
	public function getWatermarkSignature(): string {
		return substr(md5(json_encode(array(
			$this->watermark_text, $this->watermark_font, $this->watermark_color, $this->watermark_size, $this->watermark_opacity, $this->watermark_logo
		)).(empty($this->watermark_exclude) ? '' : '|x'.json_encode($this->watermark_exclude))), 0, 10);  // the exclusion list is part of the signature: changing it renews the generated images
	}

	/**
	* Turns the value of `watermark_exclude` into a list of lower-case patterns.
	* @param mixed $value Text with patterns separated by commas, semicolons or line breaks, or an array of patterns.
	* @return array<int,string>
	*/
	protected static function as_watermark_exclusions($value): array {
		if (is_string($value)) {
			$value = preg_split('/[,;\r\n]+/', $value);
		}
		if (!is_array($value)) {
			return array();
		}
		$result = array();
		foreach ($value as $item) {
			if (!is_string($item)) {
				continue;
			}
			$item = trim(str_replace('\\', '/', strip_tags($item)), " \t'\"/");
			if ($item === '' || $item === '*' || strlen($item) > 200) {  // a lone `*` would switch the watermark off: use watermark=0 for that
				continue;
			}
			$result[] = function_exists('mb_strtolower') ? mb_strtolower($item, 'UTF-8') : strtolower($item);
		}
		return array_values(array_unique($result));
	}

	/**
	* Tells whether an image file is listed in `watermark_exclude`.
	* A pattern without `/` is compared with the file name; a pattern with `/` with the end of the path (for example `private/*.jpg`).
	* @param string $path Full path or URL of the image file.
	*/
	public function isWatermarkExcluded(string $path): bool {
		if (empty($this->watermark_exclude) || !is_array($this->watermark_exclude)) {
			return false;
		}
		$path = str_replace('\\', '/', $path);
		$path = function_exists('mb_strtolower') ? mb_strtolower($path, 'UTF-8') : strtolower($path);
		$name = basename($path);
		foreach ($this->watermark_exclude as $pattern) {
			$regex = '~^'.str_replace(array('\\*', '\\?'), array('.*', '.'), preg_quote($pattern, '~')).'$~su';
			if (strpos($pattern, '/') === false) {
				$matched = preg_match($regex, $name) === 1;
			} else {
				$matched = preg_match('~(^|/)'.substr($regex, 2), $path) === 1;
			}
			if ($matched) {
				return true;
			}
		}
		return false;
	}
	/**
	* One-based index of representative image in the gallery.
	* @var int<1,max>
	*/
	public $index = 1;
	/**
	* Files to include in a filtered gallery.
	* @var ?PerlimpinpinGalleryFilter
	*/
	public $filter_include = null;
	/**
	* Files to exclude in a filtered gallery.
	* @var ?PerlimpinpinGalleryFilter
	*/
	public $filter_exclude = null;
	/**
	* Advertise gallery images with Open Graph meta tags.
	* @var bool
	*/
	public $open_graph = true;
	/**
	* Target media where the gallery is to be presented.
	* If the gallery is for display, generated HTML content is surrounded with <noscript> tags, and expanded into
	* an interactive gallery at run time. If the gallery is for indexing, only textual content is produced.
	* @var 'display'|'indexing'
	*/
	public $target_media = 'display';
	/**
	* Custom CSS class to annotate the generated gallery with.
	* @var ?string
	*/
	public $classname = null;

	/**
	* Parameter overrides for handheld devices.
	* @var array<string,mixed> */
	public $mobile_params = array();
	/**
	* Additional parameters to pass to the lightbox engine.
	* @var array<string,mixed>
	*/
	public $lightbox_params = array();
	/**
	* Additional parameters to pass to the rotator engine.
	* @var array<string,mixed>
	*/
	public $rotator_params = array();
	/**
	* Additional parameters to pass to the caption engine.
	* @var array<string,mixed>
	*/
	public $caption_params = array();

	/**
	* Enforces that parameters are of the valid type and value.
	*/
	public function validate(): void {
		parent::validate();

		// apply parameter overrides for handheld devices
		if (!empty($this->mobile_params) && PerlimpinpinGalleryUserAgent::handheld()) {  // settings for mobile devices
			foreach ($this->mobile_params as $key => $value) {
				$this->$key = $value;  // override values set for desktop computers
			}
		}

		// gallery identifier and custom class names end up in HTML attributes and in CSS selectors: only plain names are accepted
		$this->id = (!empty($this->id) && is_scalar($this->id) && preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', (string) $this->id)) ? (string) $this->id : null;
		if (!empty($this->classname) && is_scalar($this->classname)) {
			$class_names = preg_split('/\s+/', trim((string) $this->classname), -1, PREG_SPLIT_NO_EMPTY);
			$class_names = array_filter($class_names !== false ? $class_names : array(), static function ($name) { return preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,63}$/', $name) === 1; });
			$this->classname = $class_names !== array() ? implode(' ', $class_names) : null;
		} else {
			$this->classname = null;
		}

		// get engines to use
		if (isset($this->lightbox)) {
			switch ($this->lightbox) {
				case 'none': $this->lightbox = null; break;
				default: $this->lightbox = (string) $this->lightbox;
			}
		}
		if (isset($this->rotator)) {
			switch ($this->rotator) {
				case 'none': $this->rotator = null; break;
				default: $this->rotator = (string) $this->rotator;
			}
		}
		if (isset($this->caption)) {
			switch ($this->caption) {
				case 'none': $this->caption = null; break;
				default: $this->caption = (string) $this->caption;
			}
		}

		// display engine shortcut, e.g. {gallery engine=showplus}
		if (isset($this->engine) && is_string($this->engine) && $this->engine !== '' && $this->engine !== 'none') {
			$this->engine = strtolower($this->engine);
			if (ctype_alnum($this->engine)) {
				$this->rotator = $this->engine;
				if ($this->engine == 'showplus' && ($this->layout == 'flow' || $this->layout == 'packed')) {
					$this->layout = 'fixed';  // the showplus slideshow needs the fixed layout
				}
			}
		}

		// gallery layout, desired preview image count, dimensions and other preview image properties
		switch ($this->layout) {
			case 'hidden':
				$this->caption = null;
				$this->rotator = null;
				$this->rows = null;
				$this->cols = null;
				$this->limit = null;
				break;
			case 'flow':
				$this->rotator = null;
				$this->rows = null;
				$this->cols = null;
				$this->limit = self::as_positive_integer($this->limit);
				break;
			case 'packed':
				$this->rotator = 'scrollplus';  // manual scrolling
				$this->rows = null;
				$this->cols = null;
				$this->limit = self::as_positive_integer($this->limit);
				break;
			default:  // case 'fixed':
				$this->layout = 'fixed';
				if (!isset($this->rotator)) {
					$this->rotator = 'slideplus';
				}
				$this->rows = self::as_positive_integer($this->rows);
				$this->cols = self::as_positive_integer($this->cols);
				$this->limit = null;
		}
		$this->alignment = self::as_required_one_of($this->alignment,
			array(
				'before',  // 'left' (LTR) or 'right' (RTL) depending on language
				'after',   // 'right' (LTR) or 'left' (RTL) depending on language
				'before-clear',
				'after-clear',
				'before-float',
				'after-float',
				'center',
				'left',
				'right',  // 'left' or 'right' independent of language
				'left-clear',
				'right-clear',
				'left-float',
				'right-float'
			)
		);
		$language = Factory::getApplication()->getLanguage();
		/** @var 'after'|'after-clear'|'after-float'|'before'|'before-clear'|'before-float'|'center'|'left'|'left-clear'|'left-float'|'right'|'right-clear'|'right-float' */
		$alignment = str_replace(array('after','before'), $language->isRTL() ? array('left','right') : array('right','left'), $this->alignment);
		$this->alignment = $alignment;

		$this->maxcount = self::as_positive_integer($this->maxcount);  // spellchecker: disable-line

		$preview_width = self::as_positive_integer($this->preview_width, 100);
		$preview_height = self::as_positive_integer($this->preview_height, 100);
		$this->preview_retina_scale = floatval($this->preview_retina_scale);
		$this->preview_crop = self::as_boolean($this->preview_crop);
		$this->quality = self::as_percentage($this->quality);
		$this->image_format = in_array($this->image_format, array('webp', 'avif'), true) ? $this->image_format : 'original';
		$this->lazy_after = max(0, (int) $this->lazy_after);
		$load_more = is_scalar($this->load_more) ? strtolower(trim((string) $this->load_more)) : '';
		if ($load_more === 'button' || $load_more === 'scroll') {
			$this->load_more = $load_more;
		} elseif (in_array($load_more, array('1', 'true', 'yes', 'on'), true)) {
			$this->load_more = 'button';
		} else {
			$this->load_more = 'none';
		}
		$this->load_more_count = max(0, min(1000, (int) $this->load_more_count));
		$this->columns = max(0, min(12, (int) $this->columns));
		$this->columns_tablet = max(0, min(12, (int) $this->columns_tablet));
		$this->columns_mobile = max(0, min(12, (int) $this->columns_mobile));
		$this->columns_gap = self::as_css_measure($this->columns_gap);
		$this->convert_full = self::as_boolean($this->convert_full);
		$grid_style = is_scalar($this->grid_style) ? strtolower(trim((string) $this->grid_style)) : '';
		$this->grid_style = in_array($grid_style, array('justified', 'masonry'), true) ? $grid_style : 'grid';
		if ($this->grid_style !== 'grid' && $this->layout === 'flow') {  // previews keep their proportions, a row height (justified) or a width (masonry) is enough
			$this->preview_crop = false;
			if (!$preview_width && !$preview_height) {
				if ($this->grid_style === 'masonry') {
					$preview_width = 400;
				} else {
					$preview_height = 250;
				}
			}
		}
		if ($this->preview_crop) {  // cropping enabled, both width and height are required
			if (!$preview_width) {
				$preview_width = 100;
			}
			if (!$preview_height) {
				$preview_height = 100;
			}
		} else {  // cropping disabled, at least width or height is required
			if (!$preview_width && !$preview_height) {  // both width and height is set to be determined automatically
				$preview_width = 100;
			}
		}
		$this->preview_width = $preview_width;
		$this->preview_height = $preview_height;

		$thumb_width = self::as_positive_integer($this->thumb_width, 100);
		$thumb_height = self::as_positive_integer($this->thumb_height, 100);
		$this->thumb_retina_scale = floatval($this->thumb_retina_scale);
		$this->thumb_crop = self::as_boolean($this->thumb_crop);
		if ($this->thumb_crop) {  // cropping enabled, both width and height are required
			if (!$thumb_width) {
				$thumb_width = 100;
			}
			if (!$thumb_height) {
				$thumb_height = 100;
			}
		} else {  // cropping disabled, at least width or height is required
			if (!$thumb_width && !$thumb_height) {  // both width and height is set to be determined automatically
				$thumb_width = 100;
			}
		}
		$this->thumb_width = $thumb_width;
		$this->thumb_height = $thumb_height;

		// lightbox properties
		$this->lightbox_autocenter = self::as_boolean($this->lightbox_autocenter);
		$this->lightbox_autofit = self::as_boolean($this->lightbox_autofit);
		$this->lightbox_thumbs = self::as_one_of($this->lightbox_thumbs, array('inside','outside'));

		// lightbox animation and transition effects
		$this->lightbox_slideshow = self::as_nonnegative_integer($this->lightbox_slideshow);
		$this->lightbox_autostart = self::as_boolean($this->lightbox_autostart);
		$this->video_autoplay = self::as_boolean($this->video_autoplay);
		$this->video_inline = self::as_boolean($this->video_inline);
		$this->video_controls = self::as_boolean($this->video_controls);
		$this->video_loop = self::as_boolean($this->video_loop);
		$this->video_muted = self::as_boolean($this->video_muted);
		$this->trigger_count = self::as_boolean($this->trigger_count);
		$this->folders = self::as_boolean($this->folders);
		$this->folders_label = self::as_boolean($this->folders_label);
		$this->folders_count = self::as_boolean($this->folders_count);
		if (is_string($this->trigger_text)) {
			$this->trigger_text = trim(strip_tags($this->trigger_text));
		}
		if ($this->trigger_text === '' || !is_string($this->trigger_text)) {
			$this->trigger_text = null;
		}
		$this->lightbox_transition = self::as_required_one_of($this->lightbox_transition, array('linear','quad','cubic','quart','quint','expo','circ','sine','back','bounce','elastic'));

		// image rotator alignment, navigation bar positioning, and navigation control settings
		$this->rotator_orientation = self::as_required_one_of($this->rotator_orientation, array('horizontal','vertical'));
		$this->rotator_navigation = self::as_required_one_of($this->rotator_navigation, array('bottom','top','none','both'));
		$this->rotator_buttons = self::as_boolean($this->rotator_buttons);
		$this->rotator_links = self::as_boolean($this->rotator_links);

		// image rotator advancement
		$this->rotator_trigger = self::as_required_one_of($this->rotator_trigger, array('click','mouseover'));
		$this->rotator_step = self::as_required_one_of($this->rotator_step, array('single','page'));

		// miscellaneous visual clues for the image rotator
		$this->rotator_duration = self::as_nonnegative_integer($this->rotator_duration);
		$this->rotator_delay = self::as_nonnegative_integer($this->rotator_delay);
		$this->rotator_transition = self::as_required_one_of($this->rotator_transition, array('linear','quad','cubic','quart','quint','expo','circ','sine','back','bounce','elastic'));
		$this->rotator_alignment = self::as_required_one_of($this->rotator_alignment, array('c','n','ne','e','se','s','sw','w','nw'));

		// showplus slideshow
		$width = self::as_css_measure($this->showplus_width);
		$this->showplus_width = ($width === null || $width === '0') ? '100%' : $width;
		$height = self::as_css_measure($this->showplus_height);
		$this->showplus_height = ($height === null || $height === '0') ? '400px' : $height;
		$this->showplus_navigation = self::as_required_one_of($this->showplus_navigation, array('bottom','top','start','end','hidden'));
		$this->showplus_buttons = self::as_boolean($this->showplus_buttons);
		$captions = $this->showplus_captions;
		if ($captions === true) { $captions = 'bottom'; } elseif ($captions === false) { $captions = 'hidden'; }
		$this->showplus_captions = self::as_required_one_of($captions, array('bottom','top','hidden'));
		$this->showplus_delay = self::as_nonnegative_integer($this->showplus_delay) ?? 3000;
		$this->showplus_duration = self::as_nonnegative_integer($this->showplus_duration) ?? 800;
		$effects = $this->showplus_effects;
		if (is_string($effects)) {
			$effects = preg_split('/[\s,;|+\/]+/', $effects, -1, PREG_SPLIT_NO_EMPTY) ?: array();
		} elseif (!is_array($effects)) {
			$effects = array();
		}
		$known_effects = array('fade','fold','push','scan','scan-horizontal','scan-vertical','circle','kenburns');
		$this->showplus_effects = array_values(array_intersect(array_map('strval', $effects), $known_effects));
		$this->showplus_easing = self::as_required_one_of($this->showplus_easing, array('sine','linear','quad','cubic','quart','quint','expo','circ','back'));
		$this->showplus_timing = self::as_required_one_of($this->showplus_timing, array('in:out','in','out'));
		$this->showplus_order = self::as_required_one_of($this->showplus_order, array('normal','reverse','random'));
		$this->showplus_click = self::as_required_one_of($this->showplus_click, array('lightbox','link','none'));
		$this->showplus_target = self::as_required_one_of($this->showplus_target, array('_self','_blank','_parent','_top'));
		$background = is_string($this->showplus_background) ? trim($this->showplus_background) : '';
		$this->showplus_background = $background !== '' ? self::as_color($background) : null;
		$this->loop = self::as_boolean($this->loop);  // also applicable to lightbox

		// image labeling
		$this->caption_visibility = self::as_required_one_of($this->caption_visibility, array('none','mouseover','always'));
		$this->caption_position = self::as_required_one_of($this->caption_position, array('overlay-bottom','overlay-top','bottom','top','below','above'));
		$this->caption_height = self::as_css_measure($this->caption_height);
		switch ($this->caption_position) {
			case 'bottom': $this->caption_position = 'overlay-bottom'; break;
			case 'top': $this->caption_position = 'overlay-top'; break;
		}
		if (isset($this->caption_title)) {
			$this->caption_title = self::as_bbcode($this->caption_title);
		}
		if (isset($this->caption_summary)) {
			$this->caption_summary = self::as_bbcode($this->caption_summary);
		}
		if (empty($this->caption_title_template)) {
			$this->caption_title_template = null;
		} else {
			$this->caption_title_template = self::as_bbcode($this->caption_title_template);
		}
		if (empty($this->caption_summary_template)) {
			$this->caption_summary_template = null;
		} else {
			$this->caption_summary_template = self::as_bbcode($this->caption_summary_template);
		}

		// photo map
		$map = is_string($this->map) ? strtolower(trim($this->map)) : (string) $this->map;
		$this->map = in_array($map, array('above','top','1','true','yes'), true) ? 'above' : (in_array($map, array('below','bottom','2'), true) ? 'below' : 'none');
		$map_height = is_string($this->map_height) || is_numeric($this->map_height) ? trim((string) $this->map_height) : '';
		if (ctype_digit($map_height)) {
			$map_height .= 'px';
		}
		$this->map_height = preg_match('#^[1-9][0-9]*(?:[.][0-9]+)?(?:px|em|rem|vh|%)$#', $map_height) ? $map_height : '350px';

		// gallery visibility, download and metadata
		$this->access = self::as_accesslevel($this->access);  // spellchecker: disable-line
		$this->access_message = is_string($this->access_message) ? trim(strip_tags($this->access_message)) : '';
		if ($this->access_message === '') {
			$this->access_message = null;
		}
		$this->password = is_string($this->password) || is_int($this->password) ? trim(strip_tags((string) $this->password)) : '';
		$this->password_hint = is_string($this->password_hint) ? trim(strip_tags($this->password_hint)) : '';
		if ($this->password_hint === '') {
			$this->password_hint = null;
		}
		$this->download = self::as_accesslevel($this->download);  // spellchecker: disable-line
		$this->metadata = self::as_accesslevel($this->metadata);  // spellchecker: disable-line

		// client-side protection measures
		$this->protection = self::as_boolean($this->protection);
		$this->download_zip = self::as_zip_options($this->download_zip);
		$this->zip_images = self::as_zip_images($this->zip_images);
		$this->zip_only = self::as_boolean($this->zip_only);
		$this->zip_width = max(200, min(6000, (int) $this->zip_width));
		$share_file = is_string($this->share) && strtolower(trim($this->share)) === 'file';
		if ($this->protection && $share_file) {  // sharing the address of an image file contradicts the protection of images; the address of the page does not
			$this->share = false;
		} elseif ($share_file) {
			$this->share = 'file';  // share the address of the image file rather than the address of the page at the photo
		} else {
			$this->share = self::as_boolean($this->share);
		}

		// image styling
		$this->preview_margin = self::as_css_measure($this->preview_margin);
		$this->preview_border_width = self::as_css_measure($this->preview_border_width);
		$this->preview_border_radius = self::as_css_measure($this->preview_border_radius);
		if ($this->preview_border_radius === '0' || $this->preview_border_radius === '0px') {
			$this->preview_border_radius = null;
		}
		$this->preview_border_style = self::as_one_of($this->preview_border_style, array('none','dotted','dashed','solid','double','groove','ridge','inset','outset'));
		$this->preview_border_color = self::as_color($this->preview_border_color);
		$this->preview_padding = self::as_css_measure($this->preview_padding);

		// sort criterion and sort order
		if (is_numeric($this->sort_criterion)) {  // @phpstan-ignore function.alreadyNarrowedType
			$this->sort_criterion = self::as_required_one_of((int) $this->sort_criterion, array(PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME,PERLIMPINPINGALLERY_SORT_FILENAME,PERLIMPINPINGALLERY_SORT_LABELS_OR_MTIME,PERLIMPINPINGALLERY_SORT_LABELS,PERLIMPINPINGALLERY_SORT_MTIME,PERLIMPINPINGALLERY_SORT_LABELS_OR_FILESIZE,PERLIMPINPINGALLERY_SORT_FILESIZE,PERLIMPINPINGALLERY_SORT_LABELS_OR_RANDOM,PERLIMPINPINGALLERY_SORT_RANDOM,PERLIMPINPINGALLERY_SORT_TAKEN));
		} else {
			switch ($this->sort_criterion) {
				case 'labels':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS; break;
				case 'labels-filename':
				case 'labels-fname':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME; break;
				case 'labels-filemtime':
				case 'labels-mtime':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_MTIME; break;
				case 'labels-filesize':
				case 'labels-fsize':  // spellchecker: disable-line
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_FILESIZE; break;
				case 'filename':
				case 'fname':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_FILENAME; break;
				case 'filemtime':
				case 'mtime':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_MTIME; break;
				case 'filesize':
				case 'fsize':  // spellchecker: disable-line
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_FILESIZE; break;
				case 'taken':
				case 'datetaken':
				case 'exifdate':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_TAKEN; break;
				case 'random':
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_RANDOM; break;
				case 'labels-random':
				case 'randomlabels':  // spellchecker: disable-line
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_RANDOM; break;
				default:
					$this->sort_criterion = PERLIMPINPINGALLERY_SORT_LABELS_OR_FILENAME;
			}
		}
		$group_by = is_string($this->group_by) ? strtolower(trim($this->group_by)) : $this->group_by;
		if ($group_by === true || $group_by === 1 || $group_by === '1' || $group_by === 'yes' || $group_by === 'true') {
			$group_by = 'day';  // group_by=1 splits by day
		}
		$this->group_by = is_string($group_by) && in_array($group_by, array('none','day','month','year'), true) ? $group_by : 'none';
		if (is_numeric($this->sort_order)) {  // @phpstan-ignore function.alreadyNarrowedType
			$this->sort_order = self::as_required_one_of((int) $this->sort_order, array(PERLIMPINPINGALLERY_SORT_ASCENDING,PERLIMPINPINGALLERY_SORT_DESCENDING));
		} else {
			switch ($this->sort_order) {
				case 'asc':  case 'ascending':  $this->sort_order = PERLIMPINPINGALLERY_SORT_ASCENDING;  break;
				case 'desc': case 'descending': $this->sort_order = PERLIMPINPINGALLERY_SORT_DESCENDING; break;
				default: $this->sort_order = PERLIMPINPINGALLERY_SORT_ASCENDING;
			}
		}

		// watermarking
		$this->watermark_position = self::as_one_of($this->watermark_position, array('n','ne','e','se','s','sw','w','nw','c'));
		$this->watermark_x = self::as_required_nonnegative_integer($this->watermark_x);
		$this->watermark_y = self::as_required_nonnegative_integer($this->watermark_y);
		if (!self::as_boolean($this->watermark)) {  // watermark=0 switches the watermark off for this gallery
			$this->watermark_position = null;
		}
		$this->watermark_preview = self::as_boolean($this->watermark_preview) ? 1 : 0;
		$this->watermark_exclude = self::as_watermark_exclusions($this->watermark_exclude);
		$this->watermark_text = is_string($this->watermark_text) ? trim(strip_tags($this->watermark_text)) : null;
		if ($this->watermark_text === '') {
			$this->watermark_text = null;
		} elseif ($this->watermark_text !== null && function_exists('mb_substr')) {
			$this->watermark_text = mb_substr($this->watermark_text, 0, 200);
		}
		$this->watermark_font = self::as_required_one_of($this->watermark_font, array_keys(self::WATERMARK_FONTS), 'dejavu-sans-bold');
		$this->watermark_color = self::as_color($this->watermark_color) ?? '#ffffff';
		if (!preg_match('/^#([0-9A-Fa-f]{6}|[0-9A-Fa-f]{3})$/', $this->watermark_color)) {
			$this->watermark_color = '#ffffff';
		}
		$this->watermark_size = self::as_percentage($this->watermark_size);
		$this->watermark_opacity = self::as_percentage($this->watermark_opacity);
		if (is_string($this->watermark_logo) && $this->watermark_logo !== '') {
			$logo = trim(explode('#', $this->watermark_logo, 2)[0]);  // the media field appends "#joomlaImage://..." to the path
			$logo = ltrim(str_replace('\\', '/', rawurldecode($logo)), '/');
			$this->watermark_logo = ($logo === '' || strpos($logo, '..') !== false) ? null : $logo;
		} else {
			$this->watermark_logo = null;
		}

		// representative image index
		$this->index = self::as_required_positive_integer($this->index);

		// filters
		$this->filter_include = self::as_filter($this->filter_include);
		$this->filter_exclude = self::as_filter($this->filter_exclude);

		// Open Graph support
		$this->open_graph = self::as_boolean($this->open_graph);

		$this->target_media = self::as_required_one_of($this->target_media, array('display','indexing'));

		// miscellaneous advanced settings
		// -1 for recursive listing with no limit, 0 for flat listing (no subdirectories), >0 for recursive listing with limit
		$this->depth = (int) $this->depth;
		if ($this->depth < -1) {  // @phpstan-ignore smaller.alwaysFalse
			$this->depth = 0;
		}

		// a text link opens the gallery in the pop-up window, previews are not shown on the page
		if ($this->trigger_text !== null) {
			$this->layout = 'hidden';
		}

		// a gallery split by date is a plain list with headings: no slider, no packed row
		if ($this->group_by !== 'none' && $this->layout != 'hidden') {
			$this->rotator = null;
			if ($this->layout == 'packed') {
				$this->layout = 'flow';
			}
		}

		// force meaningful settings for single-image view (disable slider and activate flow layout)
		if ($this->layout != 'hidden' && $this->maxcount == 1) {  // spellchecker: disable-line
			$this->layout = 'flow';
			$this->rows = null;
			$this->cols = null;
			$this->rotator = null;
		}

		// "show more" works on a list of previews (layout flow) of which only the first maxcount are shown
		// fluid grid: the first of the three values that is given is the number of columns on a computer, a tablet takes at most 3 and a phone at most 2 unless told otherwise
		$this->columns_effective = null;
		$desktop = $this->columns > 0 ? $this->columns : ($this->columns_tablet > 0 ? $this->columns_tablet : $this->columns_mobile);
		$this->grid_style_active = ($this->grid_style !== 'grid' && $this->layout == 'flow' && $this->target_media == 'display') ? $this->grid_style : null;
		if ($this->grid_style_active === 'masonry' && $desktop == 0) {
			$desktop = 4;  // masonry needs a number of columns
		}
		if ($this->grid_style_active === 'justified') {
			$desktop = 0;  // rows are filled by the width of the previews, a number of columns does not apply
		}
		if ($desktop > 0 && $this->layout == 'flow' && $this->target_media == 'display') {
			$tablet = $this->columns_tablet > 0 ? $this->columns_tablet : min($desktop, 3);
			$phone = $this->columns_mobile > 0 ? $this->columns_mobile : min($tablet, 2);
			$this->columns_effective = array($desktop, $tablet, $phone);
		}

		$this->load_more_active = $this->load_more !== 'none' && $this->layout == 'flow' && $this->maxcount > 1 && $this->target_media == 'display';  // spellchecker: disable-line
	}

	/**
	* Style rules of the fluid grid (columns by screen size) of the gallery with the given HTML identifier.
	* @param string $id HTML identifier of the gallery, made of letters, digits, hyphens and underscores.
	* @return string CSS rules, or an empty string if the gallery is not a fluid grid.
	*/
	public function getColumnsCss(string $id): string {
		if ($this->grid_style_active === 'justified') {
			return $this->getJustifiedCss($id);
		}
		if ($this->columns_effective === null) {
			return '';
		}
		list($desktop, $tablet, $phone) = $this->columns_effective;
		$gap = $this->columns_gap !== null ? $this->columns_gap : '8px';
		$grid = '#'.$id.' > ul';
		if ($this->grid_style_active === 'masonry') {
			return $this->getMasonryCss($id, $desktop, $tablet, $phone, $gap);
		}
		$css = $grid.'{display:grid !important;grid-template-columns:repeat('.$desktop.',minmax(0,1fr)) !important;gap:'.$gap.' !important;float:none !important;width:100% !important;box-sizing:border-box;list-style:none !important;margin:0 !important;padding:0 !important;}'."\n";
		$css .= $grid.' > li{display:block !important;float:none !important;width:auto !important;min-width:0;'.($this->preview_margin === null ? 'margin:0 !important;' : '').'}'."\n";
		$css .= '#'.$id.' a.sigplus-image{display:block !important;width:100% !important;}'."\n";
		$css .= '#'.$id.' .captionplus{width:100% !important;}'."\n";
		$css .= '#'.$id.' a.sigplus-image > img{display:block;width:100% !important;height:auto !important;}'."\n";
		if ($tablet !== $desktop) {
			$css .= '@media (max-width:991.98px){'.$grid.'{grid-template-columns:repeat('.$tablet.',minmax(0,1fr)) !important;}}'."\n";
		}
		if ($phone !== $tablet) {
			$css .= '@media (max-width:575.98px){'.$grid.'{grid-template-columns:repeat('.$phone.',minmax(0,1fr)) !important;}}'."\n";
		}
		return $css;
	}

	/**
	* Style rules of the masonry arrangement: columns in which every preview keeps its proportions.
	*/
	private function getMasonryCss(string $id, int $desktop, int $tablet, int $phone, string $gap): string {
		$list = '#'.$id.' > ul';
		$css = $list.'{display:block !important;column-count:'.$desktop.' !important;column-gap:'.$gap.' !important;float:none !important;width:100% !important;box-sizing:border-box;list-style:none !important;margin:0 !important;padding:0 !important;}'."\n";
		$css .= $list.' > li{display:block !important;float:none !important;width:100% !important;break-inside:avoid;'.($this->preview_margin === null ? 'margin:0 0 '.$gap.' 0 !important;' : '').'}'."\n";
		$css .= $list.' > li.sigplus-group{column-span:all;}'."\n";
		$css .= '#'.$id.' a.sigplus-image{display:block !important;width:100% !important;}'."\n";
		$css .= '#'.$id.' .captionplus{width:100% !important;}'."\n";
		$css .= '#'.$id.' a.sigplus-image > img{display:block;width:100% !important;height:auto !important;}'."\n";
		if ($tablet !== $desktop) {
			$css .= '@media (max-width:991.98px){'.$list.'{column-count:'.$tablet.' !important;}}'."\n";
		}
		if ($phone !== $tablet) {
			$css .= '@media (max-width:575.98px){'.$list.'{column-count:'.$phone.' !important;}}'."\n";
		}
		return $css;
	}

	/**
	* Style rules of the justified arrangement: rows of the same height that fill the width of the page.
	* The width share of every preview is set by a script (justified.js) from the size of the preview.
	*/
	private function getJustifiedCss(string $id): string {
		$gap = $this->columns_gap !== null ? $this->columns_gap : '8px';
		$list = '#'.$id.' > ul';
		$css = $list.'{display:flex !important;flex-wrap:wrap;column-gap:'.$gap.' !important;row-gap:0 !important;float:none !important;width:100% !important;box-sizing:border-box;list-style:none !important;margin:0 !important;padding:0 !important;}'."\n";
		$css .= $list.'::after{content:"";flex-grow:1000000;}'."\n";  // keeps the last row from being stretched
		$css .= $list.' > li{display:block !important;float:none !important;flex:1 1 auto;min-width:0;max-width:100%;'.($this->preview_margin === null ? 'margin:0 0 '.$gap.' 0 !important;' : '').'}'."\n";
		$css .= $list.' > li.sigplus-group{flex:0 0 100% !important;}'."\n";
		$css .= '#'.$id.' a.sigplus-image{display:block !important;width:100% !important;}'."\n";
		$css .= '#'.$id.' .captionplus{width:100% !important;}'."\n";
		$css .= '#'.$id.' a.sigplus-image > img{display:block;width:100% !important;height:auto !important;}'."\n";
		return $css;
	}

	/**
	* Value of the `sizes` attribute of a preview of the fluid grid: the share of the page width taken by a column at each screen size.
	* @return ?string Attribute value, or null when the gallery is not a fluid grid.
	*/
	public function getColumnsSizes(): ?string {
		if ($this->columns_effective === null) {
			return null;
		}
		list($desktop, $tablet, $phone) = $this->columns_effective;
		return '(max-width:575.98px) '.round(100 / $phone, 1).'vw, (max-width:991.98px) '.round(100 / $tablet, 1).'vw, '.round(100 / $desktop, 1).'vw';
	}
}

class PerlimpinpinGalleryConfigurationParameters {
	/** @var PerlimpinpinGalleryServiceParameters */
	public $service;
	/** @var PerlimpinpinGalleryGalleryParameters */
	public $gallery;

	public function __construct(PerlimpinpinGalleryServiceParameters $service, PerlimpinpinGalleryGalleryParameters $gallery) {
		$this->service = $service;
		$this->gallery = $gallery;
		// WebP/AVIF output depends on the image library of the server: keep the original format if it cannot write it
		if ($gallery->image_format !== 'original' && !is_image_format_supported($gallery->image_format, (string) $service->library_image)) {
			$gallery->image_format = 'original';
		}
	}
}

/**
* A parameter stack.
*/
class PerlimpinpinGalleryParameterStack {
	/**
	* Initialized with base parameters; callers pop temporary overrides only.
	* @var list<PerlimpinpinGalleryGalleryParameters>
	*/
	private $stack;

	public function __construct(PerlimpinpinGalleryGalleryParameters $base) {
		$this->stack = array($base);
	}

	public function top(): PerlimpinpinGalleryGalleryParameters {
		/** @var PerlimpinpinGalleryGalleryParameters */
		$value = end($this->stack);
		return $value;
	}

	public function push(PerlimpinpinGalleryGalleryParameters $value): void {
		$this->stack[] = $value;
	}

	public function dup(): void {
		$this->stack[] = clone $this->top();
	}

	public function pop(): PerlimpinpinGalleryGalleryParameters {
		/** @var PerlimpinpinGalleryGalleryParameters */
		$value = array_pop($this->stack);
		return $value;
	}

	/**
	* Set parameters from a JSON object (typically synthesized from a JSON string).
	* @param stdClass|Joomla\Registry\Registry|null $object
	*/
	public function setObject($object): void {
		$this->dup();
		$param = $this->top();
		$param->setParameters($object);
	}

	/** @param array<string,mixed> $array */
	public function setArray(array $array): void {
		$this->dup();
		$param = $this->top();
		$param->setArray($array);
	}

	public function setString(string $string): void {
		$this->dup();
		$param = $this->top();
		$param->setString($string);
	}
}
