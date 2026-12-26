<?php
/**
* @file
* @brief     sigplus Image Gallery Plus file system functions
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

/*****************************************************************************
* UTF-8 file system compatibility layer
*****************************************************************************/

if (!interface_exists('fsx_functions') && !class_exists('fsx')) {

/**
* UTF-8 compatibility layer for filesystem functions.
*
* This layer exposes PHP 5 filesystem functions like file_exists, filesize, filemtime, readfile,
* etc. that support files whose filename contains UTF-8 (non-ASCII) characters. Prefix function
* names with the static class name "fsx" to unlock functionality. For instance, the statement
*
* $size = fsx::filesize($file);
*
* returns the file size in bytes even if the variable $file contains non-ASCII characters.
*
* Normally, PHP 4/5 filesystem functions use ANSI versions of Windows filesystem functions, which
* fail with non-ASCII characters in filenames. This thin layer uses COM scripting services to
* interact with the Windows filesystem in a way that makes it possible to pass UTF-8 characters
* in filenames.
*/
interface fsx_functions {
	/** @return array<string>|false */
	public function scandir(string $dir);
	/** @return array<string>|false */
	public function scandir_files(string $dir);
	/** @return array<string>|false */
	public function scandir_folders(string $dir);
	/** @return array<string,int>|false */
	public function scandir_mtime(string $dir);
	/**
	* @param array<string> $ext
	* @return array<string>|false
	*/
	public function get_files_with_extension(string $dir, array $ext, bool $rev = false);
	public function file_exists(string $path): bool;
	/** @return int|false */
	public function filemtime(string $file);
	/** @return int|false */
	public function filesize(string $file);
	/** @return string|false */
	public function file_get_contents(string $file);
	/**
	* @param string|resource $data
	* @return int|false
	*/
	public function file_put_contents(string $file, $data);
	/** @return int|bool */
	public function readfile(string $file);

	/**
	* @param array<string,int|string>|null $info
	* @return array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false
	*/
	public function getimagesize(string $file, ?array &$info = null);
	/** @return GdImage|false */
	public function imagecreatefromjpeg(string $file);
	/** @return GdImage|false */
	public function imagecreatefromgif(string $file);
	/** @return GdImage|false */
	public function imagecreatefrompng(string $file);
	/** @return GdImage|false */
	public function imagecreatefromwebp(string $file);
	/** @param GdImage $image */
	public function imagejpeg($image, string $file, int $quality): bool;
	/** @param GdImage $image */
	public function imagegif($image, string $file): bool;
	/** @param GdImage $image */
	public function imagepng($image, string $file, int $quality): bool;
	/** @param GdImage $image */
	public function imagewebp($image, string $file, int $quality): bool;
}

class fsx_windows implements fsx_functions {
	/**
	* A COM file system object in Windows.
	* @var FileSystemObject
	*/
	private $fs;

	/** @param FileSystemObject $fs */
	public function __construct(object $fs) {
		$this->fs = $fs;
	}

	public function __destruct() {
		unset($this->fs);
	}

	private static function is_ascii(string $string): bool {
		return empty($string) || preg_match('/[\\x80-\\xff]+/', $string) === 0;
	}

	public function get_short_path(string $path): string {
		try {
			if ($this->fs->FileExists($path)) {
				return $this->fs->GetFile($path)->ShortPath;
			}
			if ($this->fs->FolderExists($path)) {
				return $this->fs->GetFolder($path)->ShortPath;
			}
		} catch (com_exception $e) {}
		return $path;  // no short path available
	}

	/** {@inheritdoc} */
	public function scandir(string $dir) {
		$results = array();
		try {
			$fs_dir = $this->fs->GetFolder($dir);
			foreach ($fs_dir->SubFolders as $fs_folder) {
				$results[] = $fs_folder->Name;
			}
			foreach ($fs_dir->Files as $fs_file) {
				$results[] = $fs_file->Name;
			}
			unset($fs_dir);
			return $results;
		} catch (com_exception $e) { }
		return false;
	}

	/** {@inheritdoc} */
	public function scandir_files(string $dir) {
		$results = array();
		try {
			$fs_dir = $this->fs->GetFolder($dir);
			foreach ($fs_dir->Files as $fs_file) {
				$results[] = $fs_file->Name;
			}
			unset($fs_dir);
			return $results;
		} catch (com_exception $e) { }
		return false;
	}

	/** {@inheritdoc} */
	public function scandir_folders(string $dir) {
		$results = array();
		try {
			$fs_dir = $this->fs->GetFolder($dir);
			foreach ($fs_dir->SubFolders as $fs_folder) {
				$results[] = $fs_folder->Name;
			}
			unset($fs_dir);
			return $results;
		} catch (com_exception $e) { }
		return false;
	}

	/** {@inheritdoc} */
	public function scandir_mtime(string $dir) {
		$results = array();
		try {
			$fs_dir = $this->fs->GetFolder($dir);
			foreach ($fs_dir->Files as $fs_file) {
				$modified = variant_date_to_timestamp($fs_file->DateLastModified);
				if ($modified !== null) {
					$results[$fs_file->Name] = $modified;
				}
			}
			unset($fs_dir);
			return $results;
		} catch (com_exception $e) { }
		return false;
	}

	/**
	* Get a directory listing in character set UTF-8.
	* {@inheritdoc}
	*/
	public function get_files_with_extension(string $dir, array $ext, bool $rev = false) {
		$results = array();
		try {
			$fs_dir = $this->fs->GetFolder($dir);
			foreach ($fs_dir->Files as $fs_file) {
				$fs_name = $fs_file->Name;
				$fs_ext = '';
				if (($pos = strrpos($fs_name, '.')) !== false) {
					$fs_ext = substr($fs_name, $pos + 1);  // skip dot (.)
				}
				if (in_array($fs_ext, $ext)) {
					$results[] = $fs_name;
				}
			}
			unset($fs_dir);
			return $results;
		} catch (com_exception $e) { }
		return false;
	}

	public function file_exists(string $path): bool {
		return $this->fs->FileExists($path) || $this->fs->FolderExists($path);
	}

	/** {@inheritdoc} */
	public function filemtime(string $file) {
		try {
			if ($this->fs->FileExists($file)) {
				$file_last_modified = variant_date_to_timestamp($this->fs->GetFile($file)->DateLastModified);
				return $file_last_modified !== null ? $file_last_modified : false;
			}
			if ($this->fs->FolderExists($file)) {
				$folder_last_modified = variant_date_to_timestamp($this->fs->GetFolder($file)->DateLastModified);
				return $folder_last_modified !== null ? $folder_last_modified : false;
			}
		} catch (com_exception $e) {}
		return false;
	}

	/** {@inheritdoc} */
	public function filesize(string $file) {
		try {
			if ($this->fs->FileExists($file)) {
				return $this->fs->GetFile($file)->Size;
			}
		} catch (com_exception $e) {}
		return false;
	}

	/** {@inheritdoc} */
	public function file_get_contents(string $file) {
		if (self::is_ascii($file)) {
			return file_get_contents($file);
		}

		$is_output_buffered = false;
		try {
			/**
			* @var ADODBStream $stream
			* @phpstan-ignore varTag.nativeType (COM('ADODB.Stream') is ADODBStream)
			*/
			$stream = new COM('ADODB.Stream', null, CP_UTF8);  // use UTF-8 code page for communicating with COM object
			$stream->Mode = 3;  // adModeReadWrite
			$stream->Type = 1;  // adTypeBinary
			$stream->Open();
			$stream->LoadFromFile($file);  // read file into Stream object
			$data = $stream->Read();  // convert to PHP Traversable
			$is_output_buffered = ob_start();
			foreach ($data as $item) {  // iterate COM SAFEARRAY as character codes and print each character
				print chr($item);
			}
			$string = ob_get_clean();
			$stream->Close();
			return $string;
		} catch (com_exception $e) {
			if ($is_output_buffered) {
				ob_end_clean();
			}
			return file_get_contents($this->get_short_path($file));
		}
	}

	/**
	* @param string|resource $data
	* {@inheritdoc}
	*/
	public function file_put_contents(string $file, $data) {
		try {
			$tempfile = tempnam(dirname($file), 'fsx');
			$result = file_put_contents($tempfile, $data);
			if ($this->fs->FileExists($file)) {
				$this->fs->DeleteFile($file);
			}
			$this->fs->MoveFile($tempfile, $file);
			return $result;
		} catch (com_exception $e) {
			if (isset($tempfile) && file_exists($tempfile)) {
				unlink($tempfile);
			}
			return false;
		}
	}

	/** {@inheritdoc} */
	public function readfile(string $file) {
		if (self::is_ascii($file)) {
			return readfile($file);
		}

		try {
			/**
			* @var ADODBStream $stream
			*  @phpstan-ignore varTag.nativeType (COM('ADODB.Stream') is ADODBStream)
			*/
			$stream = new COM('ADODB.Stream', null, CP_UTF8);  // use UTF-8 code page for communicating with COM object
			$stream->Mode = 3;  // adModeReadWrite
			$stream->Type = 1;  // binary
			$stream->Open();
			$stream->LoadFromFile($file);  // read file into Stream object
			$data = $stream->Read();  // convert to PHP Traversable
			foreach ($data as $item) {  // iterate COM SAFEARRAY as character codes and print each character
				print chr($item);
			}
			$stream->Close();
			return true;
		} catch (com_exception $e) {
			return readfile($this->get_short_path($file));
		}
	}

	/**
	* @param array<string,int|string>|null $info
	* @return array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false
	*/
	public function getimagesize(string $file, ?array &$info = null) {
		if (function_exists('getimagesizefromstring')) {
			$content = $this->file_get_contents($file);
			if ($content !== false) {
				/** @var array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false */
				$image_size = getimagesizefromstring($content, $info);  // @phpstan-ignore parameterByRef.type
				return $image_size;
			}
		}
		/** @var array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false */
		$image_size = getimagesize($this->get_short_path($file), $info);  // @phpstan-ignore parameterByRef.type
		return $image_size;
	}

	/** @return GdImage|false */
	public function imagecreatefromjpeg(string $file) {
		$content = $this->file_get_contents($file);
		if (empty($content)) {
			return false;
		}
		return @imagecreatefromstring($content);
	}

	/** @return GdImage|false */
	public function imagecreatefromgif(string $file) {
		$content = $this->file_get_contents($file);
		if (empty($content)) {
			return false;
		}
		return @imagecreatefromstring($content);
	}

	/** @return GdImage|false */
	public function imagecreatefrompng(string $file) {
		$content = $this->file_get_contents($file);
		if (empty($content)) {
			return false;
		}
		return @imagecreatefromstring($content);
	}

	/** @return GdImage|false */
	public function imagecreatefromwebp(string $file) {
		if (!function_exists('imagecreatefromwebp')) {  // *.webp support is optional
			return false;
		}
		$content = $this->file_get_contents($file);
		if (empty($content)) {
			return false;
		}
		return @imagecreatefromstring($content);
	}

	/** @param GdImage $image */
	public function imagejpeg($image, string $file, int $quality): bool {
		ob_start();
		imagejpeg($image, null, $quality);
		$data = ob_get_clean();
		if ($data !== false) {
			$this->file_put_contents($file, $data);
			return true;
		} else {
			return false;
		}
	}

	/** @param GdImage $image */
	public function imagegif($image, string $file): bool {
		ob_start();
		imagegif($image);
		$data = ob_get_clean();
		if ($data !== false) {
			$this->file_put_contents($file, $data);
			return true;
		} else {
			return false;
		}
	}

	/** @param GdImage $image */
	public function imagepng($image, string $file, int $quality): bool {
		ob_start();
		imagepng($image, null, $quality);
		$data = ob_get_clean();
		if ($data !== false) {
			$this->file_put_contents($file, $data);
			return true;
		} else {
			return false;
		}
	}

	/** @param GdImage $image */
	public function imagewebp($image, string $file, int $quality): bool {
		if (!function_exists('imagewebp')) {  // *.webp support is optional
			return false;
		}

		ob_start();
		imagewebp($image, null, $quality);
		$data = ob_get_clean();
		if ($data !== false) {
			$this->file_put_contents($file, $data);
			return true;
		} else {
			return false;
		}
	}
}

class fsx_unix implements fsx_functions {
	/** {@inheritdoc} */
	public function scandir(string $dir) {
		return scandir($dir);
	}

	/** {@inheritdoc} */
	public function scandir_files(string $dir) {
		$entries = scandir($dir);
		if ($entries !== false) {
			$results = array();
			foreach ($entries as $entry) {
				if (is_file($dir.DIRECTORY_SEPARATOR.$entry)) {
					$results[] = $entry;
				}
			}
			return $results;
		} else {
			return false;
		}
	}

	/** {@inheritdoc} */
	public function scandir_folders(string $dir) {
		$entries = scandir($dir);
		if ($entries !== false) {
			$results = array();
			foreach ($entries as $entry) {
				if (is_dir($dir.DIRECTORY_SEPARATOR.$entry)) {
					$results[] = $entry;
				}
			}
			return $results;
		} else {
			return false;
		}
	}

	/**
	* List files and directories inside the specified path with modification time.
	* @return array<string,int>|false An associative array with filenames as keys and timestamps as values, or `false` on failure.
	*/
	public function scandir_mtime(string $dir) {
		$dh = @opendir($dir);
		if ($dh === false) {  // cannot open directory
			return false;
		}
		$files = array();
		while (false !== ($file_name = readdir($dh))) {
			if (is_hidden_file($file_name)) {
				continue;
			}
			$file_time = filemtime($dir.DIRECTORY_SEPARATOR.$file_name);
			if ($file_time === false) {
				continue;
			}
			$files[$file_name] = $file_time;
		}
		closedir($dh);
		return $files;
	}

	/**
	* Get all files in a directory that have the specified extension.
	* @param string $dir Absolute path to a directory.
	* @param array<string> $ext Extensions to check file names against.
	* @param bool $rev True if file names are to be sorted in reverse order.
	*/
	public function get_files_with_extension(string $dir, array $ext, bool $rev = false): array {
		$results = array();
		$files = scandir($dir, $rev ? SCANDIR_SORT_DESCENDING : SCANDIR_SORT_ASCENDING);
		foreach ($files as $file) {
			if (in_array(pathinfo($file, PATHINFO_EXTENSION), $ext)) {
				$results[] = $file;
			}
		}
		return $results;
	}

	public function file_exists(string $path): bool {
		return file_exists($path);
	}

	/** {@inheritdoc} */
	public function filemtime(string $file) {
		return filemtime($file);
	}

	/** {@inheritdoc} */
	public function filesize(string $file) {
		return filesize($file);
	}

	/** {@inheritdoc} */
	public function file_get_contents(string $file) {
		return file_get_contents($file);
	}

	/**
	* @param string|resource $data
	* {@inheritdoc}
	*/
	public function file_put_contents(string $file, $data) {
		return file_put_contents($file, $data);
	}

	/** {@inheritdoc} */
	public function readfile(string $file) {
		return readfile($file);
	}

	/**
	* @param array<string,int|string>|null $info
	* @return array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false
	*/
	public function getimagesize(string $file, ?array &$info = null) {
		// no special wrapper is required for UNIX-style operating systems
		/** @var array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false */
		$image_size = getimagesize($file, $info);  // @phpstan-ignore parameterByRef.type
		return $image_size;
	}

	/** @return GdImage|false */
	public function imagecreatefromjpeg(string $file) {
		return imagecreatefromjpeg($file);  // no special wrapper is required for UNIX-style operating systems
	}

	/** @return GdImage|false */
	public function imagecreatefromgif(string $file) {
		return imagecreatefromgif($file);  // no special wrapper is required for UNIX-style operating systems
	}

	/** @return GdImage|false */
	public function imagecreatefrompng(string $file) {
		return imagecreatefrompng($file);  // no special wrapper is required for UNIX-style operating systems
	}

	/** @return GdImage|false */
	public function imagecreatefromwebp(string $file) {
		if (!function_exists('imagecreatefromwebp')) {  // *.webp support is optional
			return false;
		}

		return imagecreatefromwebp($file);  // no special wrapper is required for UNIX-style operating systems
	}

	/** @param GdImage $image */
	public function imagejpeg($image, string $file, int $quality): bool {
		return imagejpeg($image, $file, $quality);
	}

	/** @param GdImage $image */
	public function imagegif($image, string $file): bool {
		return imagegif($image, $file);
	}

	/** @param GdImage $image */
	public function imagepng($image, string $file, int $quality): bool {
		return imagepng($image, $file, $quality);
	}

	/** @param GdImage $image */
	public function imagewebp($image, string $file, int $quality): bool {
		if (!function_exists('imagewebp')) {  // *.webp support is optional
			return false;
		}

		return imagewebp($image, $file, $quality);
	}
}

/**
* File system extensions.
* File system portability layer for Windows and UNIX-based systems.
*/
class fsx {
	/** @var fsx_functions */
	private static $instance;

	public static function initialize(): void {
		$fs = false;
		if (class_exists('COM')) {
			try {
				/**
				* @var FileSystemObject $fs
				* @phpstan-ignore varTag.nativeType (COM('Scripting.FileSystemObject') is FileSystemObject)
				*/
				$fs = new COM('Scripting.FileSystemObject', null, CP_UTF8);
			} catch (com_exception $e) { }
		}
		if ($fs !== false) {
			self::$instance = new fsx_windows($fs);  // use Windows FileSystemObject
		} else {  // COM Scripting not available
			self::$instance = new fsx_unix();  // use PHP's own functions with a thin wrapper
		}
	}

	/** @return array<string>|false */
	public static function scandir(string $dir) {
		return self::$instance->scandir($dir);
	}

	/** @return array<string>|false */
	public static function scandir_files(string $dir) {
		return self::$instance->scandir_files($dir);
	}

	/** @return array<string>|false */
	public static function scandir_folders(string $dir) {
		return self::$instance->scandir_folders($dir);
	}

	/** @return array<string,int>|false */
	public static function scandir_mtime(string $dir) {
		return self::$instance->scandir_mtime($dir);
	}

	/**
	* Get all files in a directory that have the specified extension.
	* @param string $dir Absolute path to a directory.
	* @param string|array<string> $ext Extensions to check file names against.
	* @param bool $rev True if file names are to be sorted in reverse order.
	* @return array<string>|false List of files with the specified extension, or `false` on failure.
	*/
	public static function get_files_with_extension(string $dir, $ext, bool $rev = false) {
		if (!is_array($ext)) {
			$ext = array($ext);
		}
		return self::$instance->get_files_with_extension($dir, $ext, $rev);
	}

	/**
	* Get all files in a directory that have the specified extension sorted by last modified time.
	* @param string $dir Absolute path to a directory.
	* @param string|array<string> $ext Extensions to check file names against.
	* @param bool $rev True if file names are to be sorted in reverse order.
	* @return array<string>|false List of files sorted by last modified time, or `false` on failure.
	*/
	public static function get_files_with_extension_time(string $dir, $ext, bool $rev = false) {
		if (!is_array($ext)) {
			$ext = array($ext);
		}
		$files = self::$instance->get_files_with_extension($dir, $ext, $rev);
		if ($files === false) {
			return false;
		}

		// fetch last modified date for each file
		$times = array();
		foreach ($files as $file) {
			$times[] = self::filemtime($dir.DIRECTORY_SEPARATOR.$file);
		}

		// sort file array based on timestamp values
		$sort_order = $rev ? SORT_DESC : SORT_ASC;
		array_multisort($times, $sort_order, SORT_NUMERIC, $files, $sort_order, SORT_STRING);

		return $files;
	}

	public static function file_exists(string $path): bool {
		return self::$instance->file_exists($path);
	}

	/** @return int|false */
	public static function filemtime(string $file) {
		return self::$instance->filemtime($file);
	}

	/** @return int|false */
	public static function filesize(string $file) {
		return self::$instance->filesize($file);
	}

	/** @return string|false */
	public static function file_get_contents(string $file) {
		return self::$instance->file_get_contents($file);
	}

	/**
	* @param string|resource $data
	* @return int|false
	*/
	public static function file_put_contents(string $file, $data) {
		return self::$instance->file_put_contents($file, $data);
	}

	/** @return int|bool */
	public static function readfile(string $file) {
		return self::$instance->readfile($file);
	}

	/**
	* @param array<string,int|string>|null $info
	* @return array{int<1,max>,int<1,max>,channels?:int,bits?:int,mime?:string}|false
	*/
	public static function getimagesize(string $file, ?array &$info = null) {
		return self::$instance->getimagesize($file, $info);
	}

	/** @return GdImage|false */
	public static function imagecreatefromjpeg(string $file) {
		return self::$instance->imagecreatefromjpeg($file);
	}

	/** @return GdImage|false */
	public static function imagecreatefromgif(string $file) {
		return self::$instance->imagecreatefromgif($file);
	}

	/** @return GdImage|false */
	public static function imagecreatefrompng(string $file) {
		return self::$instance->imagecreatefrompng($file);
	}

	/** @return GdImage|false */
	public static function imagecreatefromwebp(string $file) {
		return self::$instance->imagecreatefromwebp($file);
	}

	/** @param GdImage $image */
	public static function imagejpeg($image, string $file, int $quality): bool {
		return self::$instance->imagejpeg($image, $file, $quality);
	}

	/** @param GdImage $image */
	public static function imagegif($image, string $file): bool {
		return self::$instance->imagegif($image, $file);
	}

	/** @param GdImage $image */
	public static function imagepng($image, string $file, int $quality): bool {
		return self::$instance->imagepng($image, $file, $quality);
	}

	/** @param GdImage $image */
	public static function imagewebp($image, string $file, int $quality): bool {
		return self::$instance->imagewebp($image, $file, $quality);
	}

	/** @return string|false */
	public static function filemdate(string $file) {
		$file_time = fsx::filemtime($file);
		if ($file_time !== false) {
			return gmdate('Y-m-d H:i:s', $file_time);
		} else {
			return false;
		}
	}
}

fsx::initialize();

}  // if (!interface_exists('fsx_functions') && !class_exists('fsx'))

/*****************************************************************************
* Directory listing
*****************************************************************************/

if (!function_exists('walkdir')) {

/**
* List files and directories inside the specified path recursively.
*
* @overload
* @param string $path The directory whose files and subdirectories to list.
* @param array<string> $exclude Subdirectories to exclude from the listing.
* @param int<-1,max> $depth Maximum depth to traverse the directory hierarchy; >0 for recursive directory listing with a limit, 0 for flat listing, or -1 for listing with no limit.
* @param (callable(string,array<string>,array<string>):void)|null $callback Callback function to invoke for each directory hierarchy level.
* @return void
*
* @overload
* @template T
* @param string $path The directory whose files and subdirectories to list.
* @param array<string> $exclude Subdirectories to exclude from the listing.
* @param int<-1,max> $depth Maximum depth to traverse the directory hierarchy; >0 for recursive directory listing with a limit, 0 for flat listing, or -1 for listing with no limit.
* @param callable(string,array<string>,array<string>,array<T>):T|null $callback Callback function to invoke for each directory hierarchy level.
* @param array<T> $ancestors Breadcrumbs for current directory ancestors returned by the callback function.
* @return void
*/
function walkdir(string $path, array $exclude = array(), int $depth = 0, $callback = null, ?array $ancestors = null): void {
	$folders = fsx::scandir_folders($path);
	$files = fsx::scandir_files($path);
	if ($folders === false || $files === false) {
		return;
	}

	foreach ($folders as $key => $folder) {
		if ($folder == '.' || $folder == '..' || in_array($folder, $exclude)) {  // skip special directory entries "." and "..", as well as excluded entries
			unset($folders[$key]);
		}
	}
	foreach ($files as $key => $file) {
		if (is_hidden_file($file) || in_array($file, $exclude)) {  // skip hidden files and excluded entries
			unset($files[$key]);
		}
	}

	// invoke callback function
	if (isset($callback)) {
		if (isset($ancestors)) {
			$ancestor = call_user_func($callback, $path, $files, $folders, $ancestors);
			array_unshift($ancestors, $ancestor);  // add current folder to list of ancestors
		} else {
			call_user_func($callback, $path, $files, $folders);  // @phpstan-ignore arguments.count
		}
	}

	// scan descendant folders
	if ($depth < 0 || $depth > 0) {
		$recursion_depth = $depth > 0 ? $depth - 1 : $depth;
		foreach ($folders as $folder) {
			if (isset($ancestors)) {
				walkdir($path.DIRECTORY_SEPARATOR.$folder, $exclude, $recursion_depth, $callback, $ancestors);
			} else {
				walkdir($path.DIRECTORY_SEPARATOR.$folder, $exclude, $recursion_depth, $callback);
			}
		}
	}
}

}  // if (!function_exists('walkdir'))

/*****************************************************************************
* Miscellaneous file system management.
*****************************************************************************/

/**
* Ensure that a string is a relative path, removing leading and trailing space and slashes from a path string.
*/
function relative_path(string $path): string {
	return str_replace('\\', '/', trim($path, "\t\n\r /"));  // remove leading and trailing spaces and slashes
}

/**
* Ensures that all components of a URL are URL-encoded.
*/
function safe_url_encode(string $url): string {
	$url_parts = parse_url($url);
	$pattern = '#^([0-9A-Za-z!$&()*+,.:;=@_-]|%[0-9A-Za-z]{2})+$#';  // quotes are not allowed: they would end an HTML attribute
	if (!empty($url_parts['path'])) {
		$segments = explode('/', $url_parts['path']);
		foreach ($segments as &$segment) {
			if (preg_match($pattern, $segment) === 0) {  // path segment contains a character that has not been URL-encoded
				$segment = rawurlencode($segment);
			}
		}
		$url_parts['path'] = implode('/', $segments);
	}
	if (!empty($url_parts['query'])) {
		if (preg_match($pattern, $url_parts['query']) === 0) {  // query contains a character that has not been URL-encoded
			$url_parts['query'] = rawurlencode($url_parts['query']);
		}
	}
	return
		( empty($url_parts['scheme']) ? '' : $url_parts['scheme'].'://' ).
		( empty($url_parts['user']) ? '' : $url_parts['user'].( empty($url_parts['pass']) ? '' : ':'.$url_parts['pass'] ).'@' ).
		( empty($url_parts['host']) ? '' : $url_parts['host'] ).
		( empty($url_parts['path']) ? '' : $url_parts['path'] ).
		( empty($url_parts['query']) ? '' : '?'.$url_parts['query'] ).
		( empty($url_parts['fragment']) ? '' : '#'.$url_parts['fragment'] );
}

/**
* URL-encodes all components of a path.
*/
function path_url_encode(string $path): string {
	$normalized = str_replace(DIRECTORY_SEPARATOR, '/', $path);
	$parts = explode('/', $normalized);
	if (preg_match('#^[A-Za-z0-9]:$#S', $parts[0]) === 1) {  // a Windows-style path with drive letter
		$first_part = array_shift($parts);  // do not URL-encode drive letter
		foreach ($parts as &$part) {
			$part = rawurlencode($part);
		}
		array_unshift($parts, $first_part);
	} else {
		foreach ($parts as &$part) {
			$part = rawurlencode($part);
		}
	}
	return implode('/', $parts);
}

/**
* URL-decodes all components of a path.
*/
function path_url_decode(string $path): string {
	$parts = explode('/', $path);
	foreach ($parts as &$part) {
		// decode %XX sequences (percent-encoding, as in RFC 3986)
		$part = preg_replace_callback('/%([0-9A-Fa-f]{2})/', static function (array $match): string {
			return chr((int) hexdec($match[1]));
		}, $part) ?? $part;
	}
	return implode(DIRECTORY_SEPARATOR, $parts);
}

/**
* Tests whether a string is a HTTP URL.
*/
function is_url_http(?string $subject): bool {
	return !empty($subject) && preg_match('#^https?://#', $subject) === 1;
}

/**
* Tests whether a (canonical) path is the given folder or lies inside it. Both paths must already be canonicalized with realpath.
*/
function is_inside_folder(string $path, string $folder): bool {
	$folder = rtrim($folder, '/\\');
	if ($folder === '') {
		return false;
	}
	$path = rtrim($path, '/\\');
	if (preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $path) === 1) {
		return false;  // not canonical
	}
	if (DIRECTORY_SEPARATOR === '\\') {  // case-insensitive file system
		return strcasecmp($path, $folder) === 0 || strncasecmp($path, $folder.DIRECTORY_SEPARATOR, strlen($folder) + 1) === 0;
	}
	return $path === $folder || strncmp($path, $folder.DIRECTORY_SEPARATOR, strlen($folder) + 1) === 0;
}

/**
* Tests whether a HTTP(S) URL points to a public host. Addresses in private, loopback, link-local and reserved ranges
* (for instance 127.0.0.1, 10.x, 192.168.x, 169.254.169.254) are refused, so that a gallery tag cannot make the server
* query internal services. Non-HTTP URLs are not examined.
*/
function is_public_http_url(string $url): bool {
	if (!is_url_http($url)) {
		return true;
	}
	$host = parse_url($url, PHP_URL_HOST);
	return is_string($host) && $host !== '' && public_host_addresses($host) !== null;
}

/**
* Resolves a host name and returns its addresses, or `null` when the host is unresolvable or any of its addresses is
* internal (loopback, private network, reserved range, cloud metadata service).
*
* @param string $host Host name or IP address (IPv6 addresses may be in brackets).
* @return array<int,string>|null
*/
function public_host_addresses(string $host): ?array {
	$host = trim($host, '[]');
	$ips = array();
	if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
		$ips[] = $host;
	} else {
		$v4 = gethostbynamel($host);
		if (is_array($v4)) {
			$ips = $v4;
		}
		if (function_exists('dns_get_record')) {
			$v6 = @dns_get_record($host, DNS_AAAA);
			if (is_array($v6)) {
				foreach ($v6 as $record) {
					if (isset($record['ipv6'])) {
						$ips[] = $record['ipv6'];
					}
				}
			}
		}
	}
	if (empty($ips)) {
		return null;  // unresolvable host
	}
	foreach ($ips as $ip) {
		if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
			return null;
		}
	}
	return array_values(array_unique($ips));
}

/**
* Sends one HTTP request with cURL, connecting only to the given (already checked) addresses, so that the address that
* was checked is the address that is used (a host name that resolves to another address between the check and the
* connection, "DNS rebinding", cannot reach an internal server). Redirects are not followed.
*
* @param string $url An http or https URL.
* @param string $method HTTP method.
* @param array<string> $request_headers Request header lines.
* @param array<int,string> $addresses Public addresses of the host, from public_host_addresses.
* @return array{0:array<int,string>,1:?string}|null Response header lines and body (`null` when the status is 400 or more), or `null` on connection failure.
*/
function http_curl_request(string $url, string $method, array $request_headers, array $addresses): ?array {
	$parts = parse_url($url);
	if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
		return null;
	}
	$curl = curl_init($url);
	if ($curl === false) {
		return null;
	}
	$host = trim($parts['host'], '[]');
	$options = array(
		CURLOPT_FOLLOWLOCATION => false,
		CURLOPT_CONNECTTIMEOUT => 10,
		CURLOPT_TIMEOUT => 20,
		CURLOPT_USERAGENT => 'Perlimpinpin Gallery',
		CURLOPT_HTTPHEADER => $request_headers
	);
	if (filter_var($host, FILTER_VALIDATE_IP) === false) {
		// pin the host name to the addresses that were checked
		$port = isset($parts['port']) ? (int) $parts['port'] : (strtolower($parts['scheme']) === 'https' ? 443 : 80);
		$pinned = array();
		foreach ($addresses as $address) {
			$pinned[] = strpos($address, ':') !== false ? '['.$address.']' : $address;
		}
		$options[CURLOPT_RESOLVE] = array($host.':'.$port.':'.implode(',', $pinned));
	}
	if ($method === 'HEAD') {
		$options[CURLOPT_NOBODY] = true;
	} elseif ($method !== 'GET') {
		$options[CURLOPT_CUSTOMREQUEST] = $method;
	}
	$lines = array();
	$body = '';
	$too_large = false;
	$options[CURLOPT_HEADERFUNCTION] = static function ($handle, string $line) use (&$lines): int {
		$trimmed = rtrim($line, "\r\n");
		if (strncmp($trimmed, 'HTTP/', 5) === 0) {
			$lines = array();  // only the headers of the last response are kept
		}
		if ($trimmed !== '') {
			$lines[] = $trimmed;
		}
		return strlen($line);
	};
	$options[CURLOPT_WRITEFUNCTION] = static function ($handle, string $chunk) use (&$body, &$too_large): int {
		$body .= $chunk;
		if (strlen($body) > 52428800) {  // at most 50 MB
			$too_large = true;
			return 0;  // abort the transfer
		}
		return strlen($chunk);
	};
	curl_setopt_array($curl, $options);
	$ok = curl_exec($curl);
	$status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
	curl_close($curl);
	if ($too_large || $ok === false || $status === 0 || empty($lines)) {
		return null;
	}
	return array($lines, $status < 400 ? $body : null);
}

/**
* Check if a path is a UNIX- or Windows-style absolute file system path.
*/
function is_absolute_path(?string $subject): bool {
	return !empty($subject) && preg_match('#^(/|([A-Za-z0-9]:)?\\\\)#S', $subject) === 1;
}

/**
* Filters files, skipping those that are hidden.
* The filename of a hidden file starts with a dot.
*/
function is_hidden_file(string $file_name): bool {
	return strncmp($file_name, '.', 1) === 0;
}

function is_filename(string $file_name): bool {
	return strpos(strtr($file_name, DIRECTORY_SEPARATOR, '/'), '/') === false;
}

/**
* Checks whether a file or directory exists accepting both lowercase and uppercase extension.
* @return string|false The file name with extension as found in the file system.
*/
function file_exists_case_insensitive(string $path) {
	$realpath = realpath($path);
	if ($realpath !== false) {
		return pathinfo($realpath, PATHINFO_BASENAME);  // file name possibly with extension
	}
	$file_name = pathinfo($path, PATHINFO_BASENAME);  // file name possibly with extension
	if (fsx::file_exists($path)) {  // file exists as-is, no inspection of extension is necessary
		return $file_name;
	}
	$extension = pathinfo($path, PATHINFO_EXTENSION);  // file extension if present
	if ($extension) {  // if file has extension
		/** @var int<0,max> */
		$p = strrpos($path, '.');              // starting position of extension (incl. dot)
		$base = substr($path, 0, $p);          // everything up to extension
		$extension = substr($path, $p);        // extension (incl. dot)
		/** @var int<0,max> */
		$p = strrpos($file_name, '.');
		$file_name = substr($file_name, 0, $p);  // drop extension from filename
		$extension = strtolower($extension);
		if (fsx::file_exists($base.$extension)) {   // file with lowercase extension
			return $file_name.$extension;
		}
		$extension = strtoupper($extension);
		if (fsx::file_exists($base.$extension)) {   // file with uppercase extension
			return $file_name.$extension;
		}
	}
	return false;  // file not found
}

/**
* Escapes characters with special meaning to `glob`.
* @param string $str The string to escape.
* @return string The escaped string.
*/
function glob_escape(string $str): string {
	return str_replace(array('[', ']'), array('\\[', '\\]'), $str);
}

/**
* Returns a canonicalized absolute pathname with case-insensitive search.
* @param string $path The path to canonicalize with case-insensitive search.
* @return string|false The expanded path string, with character case matching the version stored in the file system.
*/
function realpath_case_insensitive(string $path) {
	// check if path exists with case-sensitive match
	$real_path = realpath($path);
	if ($real_path !== false) {
		return $real_path;
	}

	// check if path exists with case-insensitive match
	$dir = dirname($path);
	if ($dir === $path) {
		return false;
	}

	$dir = realpath_case_insensitive($dir);
	if ($dir === false) {
		return false;
	}

	$basename = basename($path);
	$lower = strtolower($basename);
	$upper = strtoupper($basename);
	$pattern = '';
	for ($pos = 0, $len = strlen($lower); $pos < $len; ++$pos) {
		if ($lower[$pos] != $upper[$pos]) {
			$pattern .= sprintf('[%s%s]', glob_escape($lower[$pos]), glob_escape($upper[$pos]));
		} else {
			$pattern .= glob_escape($lower[$pos]);
		}
	}
	$files = glob($dir.DIRECTORY_SEPARATOR.$pattern, GLOB_NOSORT);  // spellchecker: disable-line
	return !empty($files) ? $files[0] : false;
}

/**
* Returns a canonicalized absolute pathname with case-insensitive search.
* @param string $path The path to canonicalize with case-insensitive search.
* @return string|false The expanded path string, with character case matching the version stored in the file system.
*/
function realpath_ci(string $path) {
	$path = preg_replace('#[/\\\\]+#', DIRECTORY_SEPARATOR, $path);
	if (empty($path)) {
		return false;
	}
	$path = rtrim($path, DIRECTORY_SEPARATOR);
	return realpath_case_insensitive($path);
}

/**
* Get the latest time the folder or one of its descendants has been modified.
* @param string $dir An absolute path to a folder.
* @param int< -1, max > $depth 0 for current folder only, 1 for current and children, n (>1) for descendants until the given limit, -1 for all descendants.
* @return int|false
*/
function get_folder_last_modified(string $dir, int $depth = 0) {
	$mtime = fsx::filemtime($dir);
	if ($depth != 0) {
		$recursion_depth = $depth > 0 ? $depth - 1 : -1;

		// scan directory for last modified descendant folder
		if ($dh = @opendir($dir)) {
			while (($entry = readdir($dh)) !== false) {
				if ($entry != '.' && $entry != '..' && is_dir($dir.DIRECTORY_SEPARATOR.$entry)) {
					$mtime = max($mtime, get_folder_last_modified($dir.DIRECTORY_SEPARATOR.$entry, $recursion_depth));
				}
			}
			closedir($dh);
		}
	}
	return $mtime;
}

/**
* Fetch a resource, validating it against a (weak) entity tag.
* If the resource pointed to by the entity tag has expired, the resource is fetched.
* The return value is an array with two elements:
* 1. `true` if the resource is up-to-date, `false` on error, or a string of the response payload;
* 2. relevant HTTP response headers.
*
* @param string $url The URL to retrieve.
* @param ?string $last_modified Last modified UTC date in format YYYY-MM-DD HH:MM:SS, or `null` to omit `If-Modified-Since` header.
* @param ?string $etag A (weak) entity tag, or `null` to omit `If-None-Match` header.
* @param string $method HTTP method (default 'GET').
* @param array<string> $request_headers HTTP request headers relevant to the request.
* @return array{bool|string,array<string,string>|false}
*/
function http_fetch_modified(string $url, ?string $last_modified = null, ?string $etag = null, string $method = 'GET', array $request_headers = array()): array {
	$data = false;
	$response_headers = false;

	// never query internal addresses (loopback, private networks, cloud metadata services)
	if (!is_public_http_url($url)) {
		return array(false, false);
	}

	// add If-Modified-Since header
	if (!empty($last_modified)) {
		$date = DateTime::createFromFormat('Y-m-d H:i:s', $last_modified, new DateTimeZone('UTC'));
		if ($date) {
			$request_headers[] = 'If-Modified-Since: '.$date->format('D, d M Y H:i:s T');
		}
	}

	// add If-None-Match header (a.k.a ETag)
	if (!empty($etag)) {
		$request_headers[] = 'If-None-Match: '.$etag;
	}

	// Redirects are followed by hand (at most 3), so that every address is checked before it is queried:
	// a public address that redirects to an internal one must not bypass the check above.
	$stream = false;
	$body = null;
	$http_response_header = null;
	$use_curl = function_exists('curl_init');
	for ($redirects = 0; $redirects <= 3; $redirects++) {
		if ($use_curl) {
			// cURL connects to the addresses that were just checked (see http_curl_request)
			$host = parse_url($url, PHP_URL_HOST);
			$addresses = is_string($host) ? public_host_addresses($host) : null;
			if ($addresses === null) {
				return array(false, false);
			}
			$response = http_curl_request($url, $method, $request_headers, $addresses);
			if ($response === null) {
				$http_response_header = null;
				break;
			}
			list($http_response_header, $body) = $response;
		} else {
			$options = array(
				'http' => array(
					'method' => $method,
					'header' => !empty($request_headers) ? implode("\r\n", $request_headers)."\r\n" : '',
					'follow_location' => 0,
					'timeout' => 20
				)
			);
			$stream = @fopen($url, 'r', false, stream_context_create($options));

			if (version_compare(PHP_VERSION, '8.4', '>=')) {
				$http_response_header = http_get_last_response_headers();
			}
		}
		if (!isset($http_response_header) || !is_array($http_response_header) || !isset($http_response_header[0])) {
			break;  // HTTP wrappers are disabled
		}
		if (!preg_match('#^HTTP/[\d.]+\s+(30[1278])\b#', $http_response_header[0])) {
			break;  // not a redirect
		}
		$location = null;
		foreach ($http_response_header as $header) {
			if (preg_match('#^Location:\s*(\S+)#i', $header, $matches)) {
				$location = $matches[1];
			}
		}
		if ($stream !== false) {
			fclose($stream);
			$stream = false;
		}
		if ($location === null) {
			break;
		}
		if (!is_url_http($location)) {  // relative redirect target
			$parts = parse_url($url);
			if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
				break;
			}
			$origin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
			$location = $location[0] === '/' ? $origin.$location : $origin.'/'.$location;
		}
		if (!is_public_http_url($location)) {
			return array(false, false);
		}
		$url = $location;
		$http_response_header = null;
		$body = null;
	}

	// test for HTTP ETag match, $http_response_header is a predefined PHP variable
	if (!$use_curl && version_compare(PHP_VERSION, '8.4', '>=')) {
		$http_response_header = http_get_last_response_headers();
	}
	if (!isset($http_response_header)) {  // HTTP wrappers are disabled
		$data = false;  // cannot access resource
	} elseif (!preg_match('#^HTTP/[\d.]+\s+(\d+)#S', $http_response_header[0], $matches) || $matches[1] != '304') {  // HTTP 304 "Not modified" indicates ETag match
		$response_headers = array();
		foreach ($http_response_header as $header) {  // go through header lines, looking for HTTP ETag
			if (preg_match('#^ETag:\s+(\S+)#iS', $header, $matches)) {  // locate ETag header
				$response_headers['ETag'] = $matches[1];  // extract and update ETag value
				break;
			} elseif (preg_match('#^Last-Modified:\s+(.+)$#iS', $header, $matches)) {
				$time_string = $matches[1];
				$date = DateTime::createFromFormat('D, d M Y H:i:s T', $time_string);  // parse HTTP date format (RFC 822, updated by RFC 1123)
				if ($date !== false) {
					$response_headers['Last-Modified'] = $date->format('Y-m-d H:i:s');  // generate database date format
				}
			} elseif (preg_match('#^Content-Length:\s+(\d+)$#iS', $header, $matches)) {
				$response_headers['Content-Length'] = $matches[1];
			}
		}

		if ($body !== null) {
			$data = $body;  // already read by cURL
		} elseif ($stream !== false) {
			// read data if HTTP ETag does not match
			$data = stream_get_contents($stream, 52428801);  // at most 50 MB
			if (is_string($data) && strlen($data) > 52428800) {
				$data = false;
			}
		} else {
			$data = false;  // cannot access resource
		}
	} else {
		$data = true;  // resource not modified
	}

	// close stream
	if ($stream !== false) {
		fclose($stream);
	}
	return array($data, $response_headers);
}

/**
* Fetch a resource unconditionally.
* The return value is an array with two elements:
* 1. a string of the response payload, or `false` on error;
* 2. relevant HTTP response headers.
*
* @param string $url The URL to retrieve.
* @param string $method HTTP method (default 'GET').
* @param array<string> $request_headers HTTP request headers relevant to the request.
* @return array{false|string,array<string,string>|false}
*/
function http_fetch_always(string $url, string $method = 'GET', array $request_headers = array()): array {
	list($data, $response_headers) = http_fetch_modified($url, null, null, $method, $request_headers);
	if ($data === true) {  // never occurs, included for type checkers
		$data = false;  // treat unexpected true as error
	}
	return array($data, $response_headers);
}

/**
* Compute an image hash.
* @param scalar|false $userdata
* @param scalar|false $secret
* @param array{int,int}|false $size
* @return string|false
*/
function image_hash(string $image_path, $userdata = false, $secret = false, $size = false) {
	if ($size === false) {
		$size = @fsx::getimagesize($image_path);
	}
	if ($size !== false) {
		return sha1($secret.$userdata.$image_path.'_'.$size[0].'x'.$size[1]);
	} else {
		return false;
	}
}
