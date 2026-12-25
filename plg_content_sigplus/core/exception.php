<?php
/**
* @file
* @brief     sigplus Image Gallery Plus base exceptions
* @package   SIG-Plus (plg_content_sigplus)
* @version   1.50.1
* @author    Levente Hunyadi (original work)
* @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @copyright (C) 2009-2026 Levente Hunyadi (original work)
* @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see       https://hunyadi.info.hu/projects/sigplus (original project)
* @link      https://github.com/perlim-pinpin/SIG-Plus
* @link      https://www.perlimpinpin.fr/software/sig-plus
*/

/*
* SIG-Plus (sigplus Image Gallery Plus) for Joomla 5/6
* Copyright (C) 2009-2026 Levente Hunyadi (original work)
* Copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
*
* SIG-Plus is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* SIG-Plus is distributed in the hope that it will be useful,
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

use Joomla\CMS\Language\Text;

/**
* Triggered when an error occurs while generating a gallery.
* This is a base class for other exception types.
*/
class SigPlusNovoException extends Exception {
	/**
	* Creates a new exception instance.
	* @param string $key Error message language key.
	*/
	public function __construct(string $key) {
		$message = '['.$key.'] '.Text::_($key);  // get localized message text
		$search = array();
		$replace = array();
		foreach (get_object_vars($this) as $property => $value) {
			if (!is_scalar($value)) {
				continue;
			}
			$search[] = '{$'.$property.'}';  // replace placeholders in message text
			$text = (string) $value;
			if (preg_match('/^[A-Z][0-9A-Z_]*$/', $text)) {  // could be a language key
				$text = Text::_($text);
			}
			$replace[] = htmlspecialchars($text);
		}
		$message = str_replace($search, $replace, $message);
		parent::__construct($message);
	}

	/**
	* Removes the server-specific path prefix from an absolute path, and returns a relative path.
	*/
	protected static function makeRelative(string $path): string {
		return str_replace(array(JPATH_ROOT,DIRECTORY_SEPARATOR), array(Text::_('SIGPLUS_ROOT'),'/'), $path);
	}
}

class SigPlusNovoInvalidValueException extends SigPlusNovoException {
	/** @var string */
	protected $value;

	public function __construct(string $key, string $value) {
		$this->value = $value;
		parent::__construct($key);
	}
}

/**
* Triggered in connection with a local file system resource such as an invalid file or folder.
* This is a base class for other exception types.
*/
class SigPlusNovoFileSystemException extends SigPlusNovoException {
	/** @var string */
	protected $path;

	public function __construct(string $key, string $path) {
		$this->path = self::makeRelative($path);
		parent::__construct($key);
	}
}

/**
* Triggered when the extension is not able to guess what the base URL prefix for image folders is.
*/
class SigPlusNovoBaseURLException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('SIGPLUS_EXCEPTION_BASEURL');
	}
}

/**
* Triggered when a URL contains invalid characters.
*/
class SigPlusNovoURLEncodingException extends SigPlusNovoException {
	/** @var string */
	protected $url;

	public function __construct(string $url) {
		$this->url = $url;
		parent::__construct('SIGPLUS_EXCEPTION_URL_ENCODING');
	}
}

/**
* Triggered when a text file is not encoded with UTF-8.
*/
class SigPlusNovoTextFormatException extends SigPlusNovoException {
	/** @var string */
	protected $textfile;

	public function __construct(string $textfile) {
		$this->textfile = self::makeRelative($textfile);
		parent::__construct('SIGPLUS_EXCEPTION_TEXT_FORMAT');
	}
}

/**
* Triggered when the source specified for a gallery is HTML code rather than plain text.
*/
class SigPlusNovoHTMLCodeException extends SigPlusNovoInvalidValueException {
	public function __construct(string $source) {
		parent::__construct('SIGPLUS_EXCEPTION_HTML', $source);
	}
}

/**
* Triggered when the source specified for a gallery is not valid.
*/
class SigPlusNovoImageSourceException extends SigPlusNovoInvalidValueException {
	public function __construct(string $source) {
		parent::__construct('SIGPLUS_EXCEPTION_SOURCE', $source);
	}
}

/**
* Triggered when the source folder specified for a gallery is not found with a case-sensitive
* search but a folder with the same path but mismatching character case does.
*/
class SigPlusNovoImageSourceCaseMismatchException extends SigPlusNovoException {
	/** @var string */
	protected $given;
	/** @var string */
	protected $existing;

	public function __construct(string $given, string $existing) {
		$this->given = self::makeRelative($given);
		$this->existing = self::makeRelative($existing);
		parent::__construct('SIGPLUS_EXCEPTION_CASE_MISMATCH');
	}
}

/**
* Triggered when the feed source specified for a gallery is not valid.
*/
class SigPlusNovoFeedURLException extends SigPlusNovoInvalidValueException {
	public function __construct(string $source) {
		parent::__construct('SIGPLUS_EXCEPTION_FEED', $source);
	}
}

/**
* Triggered when an XML feed is ill-formed, missing mandatory elements or attributes, or contains invalid data.
*/
class SigPlusNovoXMLFeedException extends SigPlusNovoException {
	/** @var string */
	protected $url;

	public function __construct(string $url) {
		$this->url = $url;
		parent::__construct('SIGPLUS_EXCEPTION_FEED_XML');
	}
}

/**
* Triggered when a file or folder does not exist or is inaccessible.
*/
class SigPlusNovoAccessException extends SigPlusNovoFileSystemException {
	public function __construct(string $file) {
		parent::__construct('SIGPLUS_EXCEPTION_ACCESS', $file);
	}
}

/**
* Thrown when the extension lacks permissions to create a folder.
*/
class SigPlusNovoFolderCreateException extends SigPlusNovoFileSystemException {
	public function __construct(string $folder) {
		parent::__construct('SIGPLUS_EXCEPTION_CREATE', $folder);
	}
}

/**
* Triggered when a file or folder does not exist or is inaccessible.
*/
class SigPlusNovoImageFormatException extends SigPlusNovoFileSystemException {
	public function __construct(string $file) {
		parent::__construct('SIGPLUS_EXCEPTION_IMAGE', $file);
	}
}

/**
* Thrown when the extension cannot access a document at a remote location
*/
class SigPlusNovoRemoteException extends SigPlusNovoInvalidValueException {
	public function __construct(string $url) {
		if (!extension_loaded('openssl') && in_array(parse_url($url, PHP_URL_SCHEME), array('https', 'ftps'))) {
			parent::__construct('SIGPLUS_EXCEPTION_REMOTE_SSL', $url);
		} else {
			parent::__construct('SIGPLUS_EXCEPTION_REMOTE', $url);
		}
	}
}

/**
* Triggered when the image base folder is not valid.
*/
class SigPlusNovoBaseFolderException extends SigPlusNovoInvalidValueException {
	public function __construct(string $folder) {
		parent::__construct('SIGPLUS_EXCEPTION_FOLDER_BASE', $folder);
	}
}

/**
* Triggered when a folder specification is not valid.
*/
class SigPlusNovoInvalidFolderException extends SigPlusNovoException {
	/** @var string */
	protected $value;
	/** @var string */
	protected $type;

	public function __construct(string $value, string $type) {
		$this->value = $value;
		$this->type = $type;
		parent::__construct('SIGPLUS_EXCEPTION_FOLDER_INVALID');
	}
}

/**
* Triggered when folders are set to point to the same directory.
*/
class SigPlusNovoFolderConflictException extends SigPlusNovoInvalidValueException {
	public function __construct(string $folder) {
		parent::__construct('SIGPLUS_EXCEPTION_FOLDER_CONFLICT', $folder);
	}
}

/**
* Triggered when a required engine is not available.
*/
class SigPlusNovoEngineUnavailableException extends SigPlusNovoException {
	/** @var string */
	protected $engine;
	/** @var string */
	protected $engine_type;

	public function __construct(string $engine, string $engine_type) {
		$this->engine = $engine;
		if ($engine_type) {
			$this->engine_type = Text::_('SIGPLUS_ENGINE_'.strtoupper($engine_type));
		}
		parent::__construct('SIGPLUS_EXCEPTION_ENGINE');
	}
}

class SigPlusNovoImageProcessingException extends SigPlusNovoException {
	protected $message;

	public function __construct(string $message) {
		$this->message = $message;
		parent::__construct('SIGPLUS_EXCEPTION_IMAGE_PROCESSING');
	}
}

/**
* Triggered when a required image processing library dependency is not available.
*/
class SigPlusNovoImageLibraryUnavailableException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('SIGPLUS_EXCEPTION_LIBRARY_IMAGE_PROCESSING');
	}
}

/**
* Triggered when the extension attempts to allocate memory for a resource with prohibitively large memory footprint.
*/
class SigPlusNovoOutOfMemoryException extends SigPlusNovoFileSystemException {
	/** @var int */
	protected $required;
	/** @var int */
	protected $available;

	public function __construct(int $required, int $available, string $resourcefile) {
		$this->required = $required;
		$this->available = $available;
		parent::__construct('SIGPLUS_EXCEPTION_MEMORY', $resourcefile);
	}
}

class SigPlusNovoNotSupportedException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('SIGPLUS_EXCEPTION_NOT_SUPPORTED');
	}
}

/**
* Triggered when a guest visitor tries to access content that is available to logged in users only.
*/
class SigPlusNovoLoginRequiredException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('JERROR_LOGIN_DENIED');
	}
}

/**
* Triggered when the script is nearing the maximum execution time the script is allowed to run.
*/
class SigPlusNovoTimeoutException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('SIGPLUS_EXCEPTION_TIMEOUT');
	}
}

/**
* Triggered when an image cannot be downloaded due to access restrictions.
*/
class SigPlusNovoImageDownloadAccessException extends SigPlusNovoException {
	public function __construct() {
		parent::__construct('SIGPLUS_EXCEPTION_DOWNLOAD_ACCESS');
	}
}

/**
* Triggered when an image cannot be downloaded due to HTTP-related issues.
*/
class SigPlusNovoImageDownloadHeadersSentException extends SigPlusNovoFileSystemException {
	public function __construct(string $file) {
		parent::__construct('SIGPLUS_EXCEPTION_DOWNLOAD_HEADERS', $file);
	}
}
