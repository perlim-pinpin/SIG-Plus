<?php
/**
* @file
* @brief     sigplus Image Gallery Plus module for Joomla: dispatcher
* @package   Perlimpinpin Gallery (mod_perlimpinpingallery)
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

namespace Perlimpinpin\Module\PerlimpinpinGallery\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\Registry\Registry;

if (!defined('PERLIMPINPINGALLERY_VERSION_MODULE')) {
	define('PERLIMPINPINGALLERY_VERSION_MODULE', '2.0.0');
}
if (!defined('PERLIMPINPINGALLERY_PLUGIN_FOLDER')) {
	define('PERLIMPINPINGALLERY_PLUGIN_FOLDER', 'perlimpinpingallery');
}
if (!defined('PERLIMPINPINGALLERY_DEBUG')) {
	define('PERLIMPINPINGALLERY_DEBUG', false);
}
if (!defined('PERLIMPINPINGALLERY_LOGGING')) {
	define('PERLIMPINPINGALLERY_LOGGING', false);
}

require_once dirname(__DIR__, 2).'/helper.php';

/**
* Dispatcher of the sigplus module: builds the gallery and hands it to the layout.
*/
class Dispatcher extends AbstractModuleDispatcher
{
	/**
	* Variables made available to the layout (tmpl/default.php).
	*/
	protected function getLayoutData(): array
	{
		$data = parent::getLayoutData();
		$data['gallery_html'] = $this->buildGallery($data['params']);

		return $data;
	}

	/**
	* Generates the gallery HTML, or an error message if the gallery cannot be produced.
	*
	* @return string|false
	*/
	private function buildGallery(Registry $params)
	{
		try {
			// import dependencies (content plug-in must be enabled)
			$core = \PerlimpinpinGalleryModuleHelper::import((int) $params->get('use_defaults', 1) !== 0);
			$core->setParameterObject($params);  // get parameters from the module's configuration

			try {
				$image_source = $params->get('source');
				$gallery_html = false;

				if (is_string($image_source) && $image_source !== '') {
					// download image
					try {
						if ($core->downloadImage($image_source)) {  // an image has been requested for download
							$this->app->close();  // do not produce a page
						}
					} catch (\PerlimpinpinGalleryImageDownloadAccessException $e) {  // signal download errors but do not stop page processing
						$this->app->enqueueMessage($e->getMessage(), 'error');
					}

					// generate image gallery
					$id = null;
					$gallery_html = $core->getGalleryHTML($image_source, $id);
					$core->addStyles($id);
					$core->addScripts($id);
				}

				$core->resetParameters();

				return $gallery_html;
			} catch (\Exception $e) {
				$core->resetParameters();
				throw $e;
			}
		} catch (\Exception $e) {
			$this->app->enqueueMessage($e->getMessage(), 'error');

			return $e->getMessage();
		}
	}
}
