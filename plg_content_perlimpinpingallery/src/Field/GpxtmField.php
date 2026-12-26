<?php
/**
* @file
* @brief     Perlimpinpin Gallery "GPX-TrackMap" tab: photos on a map with the GPX-TrackMap plugin (administration back-end)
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

namespace Perlimpinpin\Plugin\Content\PerlimpinpinGallery\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;

/**
* Read-only panel: state of the GPX-TrackMap plugin, and how to show the photos of a gallery on a map with it.
* Perlimpinpin Gallery works alone; this panel only informs, nothing here changes how galleries are displayed.
*/
class GpxtmField extends FormField {
	protected $type = 'Gpxtm';

	protected function getLabel(): string {
		return '';
	}

	/** Installed version of GPX-TrackMap, or '' when unknown. */
	private function gpxtmVersion(): string {
		try {
			$db = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('manifest_cache'))
				->from($db->quoteName('#__extensions'))
				->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
				->where($db->quoteName('folder') . ' = ' . $db->quote('content'))
				->where($db->quoteName('element') . ' = ' . $db->quote('gpxtm'));
			$db->setQuery($query);
			$cache = json_decode((string) $db->loadResult(), true);

			return is_array($cache) ? (string) ($cache['version'] ?? '') : '';
		} catch (\Throwable $e) {
			return '';
		}
	}

	protected function getInput(): string {
		Factory::getApplication()->getLanguage()->load('plg_content_perlimpinpingallery', JPATH_ADMINISTRATOR);

		$e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');

		$enabled = PluginHelper::isEnabled('content', 'gpxtm');
		$version = $this->gpxtmVersion();
		$old = $enabled && $version !== '' && version_compare($version, '2.30.0', '<');

		if ($enabled) {
			$label = Text::sprintf('PERLIMPINPINGALLERY_GPXTM_STATUS_OK', $e($version !== '' ? $version : '?'));
			$class = $old ? 'warning' : 'success';
		} else {
			$label = Text::_('PERLIMPINPINGALLERY_GPXTM_STATUS_NO');
			$class = 'secondary';
		}
		$html = '<div class="alert alert-info w-100">';
		$html .= '<p class="mb-3"><span class="badge bg-' . $class . '">' . $label . '</span></p>';
		if ($old) {
			$html .= '<p class="mb-3">' . Text::_('PERLIMPINPINGALLERY_GPXTM_OLD') . '</p>';
		}
		$dl = 'https://www.perlimpinpin.fr/software/gpx-trackmap/gpx-trackmap-telechargement';
		$html .= '<p class="mb-3"><a class="btn btn-sm me-2" style="background:#0b5ed7;color:#fff!important;border:1px solid #0a58ca;text-decoration:none!important;font-weight:600" href="' . $dl . '" target="_blank" rel="noopener">'
			. $e(Text::_('PERLIMPINPINGALLERY_GPXTM_DL')) . '</a><br><span class="small">' . Text::_($enabled ? 'PERLIMPINPINGALLERY_GPXTM_DL_OK' : 'PERLIMPINPINGALLERY_GPXTM_DL_NO') . '</span></p>';
		$html .= '<h4 class="mt-2">' . $e(Text::_('PERLIMPINPINGALLERY_GPXTM_TITLE')) . '</h4>';
		$html .= '<p>' . Text::_('PERLIMPINPINGALLERY_GPXTM_P1') . '</p>';
		$html .= '<p>' . Text::_('PERLIMPINPINGALLERY_GPXTM_P2') . '</p>';
		$html .= '<h4 class="mt-3">' . $e(Text::_('PERLIMPINPINGALLERY_GPXTM_EXAMPLES')) . '</h4><ol>';
		foreach (range(1, 4) as $i) {
			$html .= '<li>' . Text::_('PERLIMPINPINGALLERY_GPXTM_EX' . $i) . '</li>';
		}
		$html .= '</ol></div>';

		return $html;
	}
}
