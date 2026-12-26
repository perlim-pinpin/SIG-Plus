<?php
/**
* @file
* @brief     sigplus Image Gallery Plus caption editor (titles, texts, alternative texts and video addresses of the photos of a folder)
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

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

require_once __DIR__.'/cachetools.php';
require_once __DIR__.'/videolink.php';

/**
* Lists the photos of a folder with their caption (title, text, alternative text, video address) and writes the changes
* back to the "labels.txt" file of that folder.
*
* Only the lines of the photos that were changed are rewritten; every other line (comments, wildcard patterns, remote
* images, photos that are no longer in the folder) is kept as it is. The photos themselves are never modified, and
* the language-specific files ("labels.fr-FR.txt") are never touched. A dated copy of the file is kept before each change.
*
* The format of a line is "photo.jpg|Title|Text|alt=Description of the photo|https://youtu.be/..." where the last two
* parts are optional.
*/
class PerlimpinpinGalleryCaptionsEditor {
	private const EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
	private const MAX_ROWS = 2000;
	private const MAX_TITLE = 500;
	private const MAX_TEXT = 5000;
	private const MAX_ALT = 300;
	private const KEEP_BACKUPS = 5;

	/**
	* @param \Joomla\Registry\Registry $params Plug-in parameters.
	* @param \Joomla\Input\Input $post Request data.
	* @return array<string,mixed>
	*/
	public static function request($params, $post): array {
		try {
			switch ($post->getString('mode', '')) {
				case 'dirs':
					return self::dirs($params);
				case 'load':
					return self::load($params, $post->getString('folder', ''));
				case 'save':
					return self::save($params, $post->getString('folder', ''), $post->getString('stamp', ''), (string) $post->getRaw('rows'));
			}
		} catch (\Throwable $e) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FAILED');
		}
		return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FAILED');
	}

	/** @return array{ok:bool,message:string} */
	private static function fail(string $key, string $detail = ''): array {
		$text = Text::_($key);
		if ($detail !== '') {
			$text = sprintf($text, $detail);
		}
		return ['ok' => false, 'message' => $text];
	}

	/** Name of the captions file: a plain ".txt" file name, never a path. */
	private static function labelsName($params): string {
		$name = basename(str_replace('\\', '/', trim((string) $params->get('caption_source', 'labels.txt'))));
		return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}\.txt$/', $name) === 1 ? $name : 'labels.txt';
	}

	/** @return array<string,mixed> */
	private static function dirs($params): array {
		$r = PerlimpinpinGalleryCacheTools::resolve($params, '');
		if ($r === null) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FOLDER');
		}
		$list = PerlimpinpinGalleryImageReport::listDirs($r[2], $r[1], PerlimpinpinGalleryCacheTools::skipNames($params));
		$dirs = [];
		foreach ($list['dirs'] as $rel) {
			if (PerlimpinpinGalleryCacheTools::countImages($r[1].($rel !== '' ? DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel) : '')) > 0) {
				$dirs[] = $rel;
			}
		}
		return ['ok' => true, 'dirs' => $dirs, 'truncated' => $list['truncated']];
	}

	/**
	* Image files directly inside a folder.
	* @return array<int,string>
	*/
	private static function images(string $dir): array {
		$files = [];
		foreach ((array) @scandir($dir) as $entry) {
			if (is_string($entry) && $entry !== '.' && $entry !== '..' && !is_link($dir.DIRECTORY_SEPARATOR.$entry)
				&& in_array(strtolower(pathinfo($entry, PATHINFO_EXTENSION)), self::EXT, true) && is_file($dir.DIRECTORY_SEPARATOR.$entry)) {
				$files[] = $entry;
			}
		}
		natcasesort($files);
		return array_values($files);
	}

	/** Version of the captions file, to detect a change made elsewhere between loading and saving. */
	private static function stamp(string $path): string {
		clearstatcache(true, $path);
		return is_file($path) ? (string) filemtime($path).'-'.(string) filesize($path) : 'none';
	}

	/**
	* Splits the part of a line after the title into text, alternative text, tags and video address.
	* The video address comes last; "alt=" and "tags=" come before it, in any order.
	* @return array{text:string,alt:string,tags:string,video:string}
	*/
	public static function splitSummary(?string $summary): array {
		$text = (string) $summary;
		$video = '';
		$alt = '';
		$tags = '';
		if (preg_match('~^(.*?)\s*\|\s*(https?://[^\s|]+)\s*$~su', $text, $m) === 1) {
			$video = $m[2];
			$text = $m[1];
		}
		$seen = [];
		for ($i = 0; $i < 2; $i++) {
			if (preg_match('~^(.*?)(?:^|\s*\|)\s*(alt|tags)=([^|]*)$~su', $text, $m) !== 1 || isset($seen[strtolower($m[2])])) {
				break;
			}
			$seen[strtolower($m[2])] = true;
			if (strtolower($m[2]) === 'alt') {
				$alt = trim($m[3]);
			} else {
				$tags = self::normalizeTags($m[3]);
			}
			$text = $m[1];
		}
		return ['text' => $text, 'alt' => $alt, 'tags' => $tags, 'video' => $video];
	}

	/** Tags of a photo as typed ("Landscapes, Hikes" or with semicolons): trimmed, without duplicates (any case) and without HTML, joined by a comma and a space. */
	public static function normalizeTags(string $value): string {
		$list = [];
		foreach ((array) preg_split('~[,;]+~u', strip_tags(str_replace('|', ' ', $value))) as $tag) {
			$tag = trim((string) preg_replace('~\s+~u', ' ', (string) $tag));
			if ($tag !== '' && !isset($list[mb_strtolower($tag)])) {
				$list[mb_strtolower($tag)] = $tag;
			}
		}
		return implode(', ', $list);
	}

	/**
	* Splits the lines of a captions file.
	* @return array<int,array{raw:string,file:?string,title:string,text:string,alt:string,tags:string,video:string}>
	*/
	private static function parse(string $contents): array {
		if (strncmp($contents, chr(0xEF).chr(0xBB).chr(0xBF), 3) === 0) {
			$contents = substr($contents, 3);
		}
		$lines = [];
		foreach (explode("\n", str_replace("\r", "\n", str_replace("\r\n", "\n", $contents))) as $raw) {
			if (preg_match('/^([^|\n]+)(?:[|]([^|\n]*)(?:[|]([^\n]*))?)?$/u', $raw, $m) !== 1 || strpbrk($m[1], '*?') !== false) {
				$lines[] = ['raw' => $raw, 'file' => null, 'title' => '', 'text' => '', 'alt' => '', 'tags' => '', 'video' => ''];  // pattern, remote image, empty or unreadable line: kept as is
				continue;
			}
			$file = str_replace('/', DIRECTORY_SEPARATOR, trim($m[1]));
			if (preg_match('#^https?://#i', $file) === 1 || strpos($file, DIRECTORY_SEPARATOR) !== false) {  // image from another place: kept as is
				$lines[] = ['raw' => $raw, 'file' => null, 'title' => '', 'text' => '', 'alt' => '', 'tags' => '', 'video' => ''];
				continue;
			}
			$s = self::splitSummary($m[3] ?? null);
			$lines[] = ['raw' => $raw, 'file' => $file, 'title' => $m[2] ?? '', 'text' => $s['text'], 'alt' => $s['alt'], 'tags' => $s['tags'], 'video' => $s['video']];
		}
		return $lines;
	}

	/** Text shown in the editor: a line break is written <br> in the file. */
	private static function toEditor(string $text): string {
		return trim((string) preg_replace('~\s*<br\s*/?>\s*~i', "\n", $text));
	}

	private static function fromEditor(string $text): string {
		return (string) preg_replace('~\s*\n\s*~', '<br>', trim(str_replace(["\r\n", "\r"], "\n", $text)));
	}

	/** @return array<string,mixed> */
	private static function load($params, string $folder): array {
		$r = PerlimpinpinGalleryCacheTools::resolve($params, $folder);
		if ($r === null) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FOLDER');
		}
		$dir = $r[2];
		$name = self::labelsName($params);
		$path = $dir.DIRECTORY_SEPARATOR.$name;
		$files = self::images($dir);
		if (count($files) > self::MAX_ROWS) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_TOOMANY', (string) self::MAX_ROWS);
		}

		$entries = [];  // lower-case file name => entry (the last line of a photo wins, as when the gallery is built)
		$order = [];
		$kept = 0;
		if (is_file($path)) {
			$contents = @file_get_contents($path);
			if ($contents === false || strncmp($contents, '{\rtf', 5) === 0) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_READ');
			}
			foreach (self::parse($contents) as $line) {
				if ($line['file'] === null) {
					if (trim($line['raw']) !== '') {
						$kept++;
					}
					continue;
				}
				$key = strtolower($line['file']);
				if (!isset($entries[$key])) {
					$order[] = $key;
				}
				$entries[$key] = $line;
			}
		}

		$byKey = [];
		foreach ($files as $f) {
			$byKey[strtolower($f)] = $f;
		}
		$rows = [];
		$seen = [];
		foreach ($order as $key) {
			if (!isset($byKey[$key])) {
				$kept++;  // line of a photo that is no longer in the folder: kept as is
				continue;
			}
			$e = $entries[$key];
			$rows[] = ['file' => $byKey[$key], 'title' => $e['title'], 'text' => self::toEditor($e['text']), 'alt' => $e['alt'], 'tags' => $e['tags'], 'video' => $e['video'], 'listed' => true];
			$seen[$key] = true;
		}
		foreach ($files as $f) {
			if (!isset($seen[strtolower($f)])) {
				$rows[] = ['file' => $f, 'title' => '', 'text' => '', 'alt' => '', 'tags' => '', 'video' => '', 'listed' => false];
			}
		}

		$languages = [];
		$base = pathinfo($name, PATHINFO_FILENAME);
		foreach ((array) @scandir($dir) as $entry) {
			if (is_string($entry) && preg_match('#^'.preg_quote($base, '#').'[._][a-z]{2,3}-[A-Z]{2,3}\.txt$#', $entry) === 1) {
				$languages[] = $entry;
			}
		}

		return [
			'ok' => true,
			'rows' => $rows,
			'stamp' => self::stamp($path),
			'labels' => $name,
			'file' => str_replace(DIRECTORY_SEPARATOR, '/', $path),
			'exists' => is_file($path),
			'kept' => $kept,
			'languages' => $languages,
			'path' => trim($r[0].'/'.trim(str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($r[1]))), '/'), '/'),
		];
	}

	/**
	* Builds the line of a photo.
	* @param array{file:string,title:string,text:string,alt:string,tags:string,video:string} $row
	*/
	private static function buildLine(array $row): string {
		$parts = [$row['file']];
		$tail = [];
		if ($row['alt'] !== '') {
			$tail[] = 'alt='.$row['alt'];
		}
		if ($row['tags'] !== '') {
			$tail[] = 'tags='.$row['tags'];
		}
		if ($row['video'] !== '') {
			$tail[] = $row['video'];
		}
		if ($row['title'] !== '' || $row['text'] !== '' || $tail !== []) {
			$parts[] = $row['title'];
		}
		if ($row['text'] !== '' || $tail !== []) {
			$parts[] = $row['text'];
		}
		foreach ($tail as $t) {
			$parts[] = $t;
		}
		return implode('|', $parts);
	}

	/** @return array<string,mixed> */
	private static function save($params, string $folder, string $stamp, string $json): array {
		$r = PerlimpinpinGalleryCacheTools::resolve($params, $folder);
		if ($r === null) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FOLDER');
		}
		$dir = $r[2];
		$name = self::labelsName($params);
		$path = $dir.DIRECTORY_SEPARATOR.$name;

		$data = json_decode($json, true);
		if (!is_array($data) || count($data) > self::MAX_ROWS) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FAILED');
		}
		if ($stamp !== self::stamp($path)) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_CHANGED');
		}

		$byKey = [];
		foreach (self::images($dir) as $f) {
			$byKey[strtolower($f)] = $f;
		}

		// check and clean what was typed
		$rows = [];
		foreach ($data as $item) {
			if (!is_array($item) || !isset($item['file']) || !is_string($item['file'])) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FAILED');
			}
			$key = strtolower($item['file']);
			if (!isset($byKey[$key])) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_FILE', substr($item['file'], 0, 80));
			}
			$file = $byKey[$key];
			$clean = static function ($v): string {
				return is_string($v) ? str_replace(["\r\n", "\r", "\0"], ["\n", "\n", ''], $v) : '';
			};
			$title = trim((string) preg_replace('/\s*\n\s*/', ' ', $clean($item['title'] ?? '')));
			$text = self::fromEditor($clean($item['text'] ?? ''));
			$alt = trim((string) preg_replace('/\s+/', ' ', strip_tags($clean($item['alt'] ?? ''))));
			$tags = self::normalizeTags($clean($item['tags'] ?? ''));
			$video = trim($clean($item['video'] ?? ''));
			if (strpos($title, '|') !== false || strpos($alt, '|') !== false) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_PIPE', $file);
			}
			if (strlen($title) > self::MAX_TITLE || strlen($text) > self::MAX_TEXT || strlen($alt) > self::MAX_ALT || strlen($tags) > self::MAX_ALT) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_LONG', $file);
			}
			if ($video !== '' && PerlimpinpinGalleryVideoLink::parse($video) === null) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_VIDEO', $file);
			}
			if (preg_match('#\|\s*(?:alt=|tags=|https?://)[^|]*$#iu', $text) === 1 || preg_match('~^\s*(?:alt|tags)=~i', $text) === 1) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_TEXT', $file);  // the text would be read as an alternative text or a video address
			}
			$rows[$key] = ['file' => $file, 'title' => $title, 'text' => $text, 'alt' => $alt, 'tags' => $tags, 'video' => $video];
		}

		$contents = '';
		$eol = "\n";
		if (is_file($path)) {
			$contents = @file_get_contents($path);
			if ($contents === false || strncmp($contents, '{\rtf', 5) === 0) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_READ');
			}
			if (strpos($contents, "\r\n") !== false) {
				$eol = "\r\n";
			}
		}
		$bom = strncmp($contents, chr(0xEF).chr(0xBB).chr(0xBF), 3) === 0 ? chr(0xEF).chr(0xBB).chr(0xBF) : '';
		$lines = $contents === '' ? [] : self::parse($contents);
		while ($lines !== [] && trim($lines[count($lines) - 1]['raw']) === '') {
			array_pop($lines);  // empty lines at the end of the file
		}

		// the last line of a photo is the one that counts: it is rewritten if something changed, earlier lines of the same photo are dropped
		$last = [];
		foreach ($lines as $i => $line) {
			if ($line['file'] !== null) {
				$last[strtolower($line['file'])] = $i;
			}
		}
		$out = [];
		$written = [];
		$changed = 0;
		foreach ($lines as $i => $line) {
			if ($line['file'] === null) {
				$out[] = $line['raw'];
				continue;
			}
			$key = strtolower($line['file']);
			if (!isset($rows[$key]) || !isset($byKey[$key])) {
				$out[] = $line['raw'];  // not part of the request, or the photo is gone: untouched
				continue;
			}
			if ($last[$key] !== $i) {
				$changed++;
				continue;  // earlier duplicate
			}
			$row = $rows[$key];
			$old = ['title' => trim($line['title']), 'text' => self::fromEditor(self::toEditor($line['text'])), 'alt' => $line['alt'], 'tags' => $line['tags'], 'video' => $line['video']];
			if ($old['title'] === $row['title'] && $old['text'] === $row['text'] && $old['alt'] === $row['alt'] && $old['tags'] === $row['tags'] && $old['video'] === $row['video']) {
				$out[] = $line['raw'];  // nothing changed: keep the line exactly as it was
			} else {
				$out[] = self::buildLine($row);
				$changed++;
			}
			$written[$key] = true;
		}
		foreach ($rows as $key => $row) {
			if (isset($written[$key])) {
				continue;
			}
			if ($row['title'] === '' && $row['text'] === '' && $row['alt'] === '' && $row['tags'] === '' && $row['video'] === '') {
				continue;  // photo without caption that is not in the file: nothing to write
			}
			$out[] = self::buildLine($row);
			$changed++;
		}

		if ($changed === 0) {
			return ['ok' => true, 'changed' => 0, 'stamp' => self::stamp($path), 'labels' => $name, 'file' => str_replace(DIRECTORY_SEPARATOR, '/', $path)];
		}
		if (!is_writable($dir) || (is_file($path) && !is_writable($path))) {
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_WRITE', $name);
		}

		$new = $bom.implode($eol, $out).$eol;
		if (is_file($path)) {  // dated copy of the previous file, the oldest ones are removed
			$copy = $path.'.bak-'.date('Ymd-His');
			if (!@copy($path, $copy)) {
				return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_WRITE', $name);
			}
			$old = [];
			foreach ((array) @scandir($dir) as $entry) {
				if (is_string($entry) && strncmp($entry, $name.'.bak-', strlen($name) + 5) === 0 && preg_match('/\.bak-\d{8}-\d{6}$/', $entry) === 1) {
					$old[] = $entry;
				}
			}
			sort($old);
			foreach (array_slice($old, 0, max(0, count($old) - self::KEEP_BACKUPS)) as $entry) {
				@unlink($dir.DIRECTORY_SEPARATOR.$entry);
			}
		}
		$tmp = $path.'.tmp'.bin2hex(random_bytes(4));
		if (@file_put_contents($tmp, $new, LOCK_EX) === false || (!@rename($tmp, $path) && !@copy($tmp, $path))) {
			@unlink($tmp);
			return self::fail('PERLIMPINPINGALLERY_CAPTIONS_ERR_WRITE', $name);
		}
		@unlink($tmp);

		return ['ok' => true, 'changed' => $changed, 'stamp' => self::stamp($path), 'labels' => $name, 'file' => str_replace(DIRECTORY_SEPARATOR, '/', $path)];
	}
}
