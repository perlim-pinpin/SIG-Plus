<?php
/**
* @file
* @brief    sigplus Image Gallery Plus module for Joomla: dispatcher
* @author   Levente Hunyadi (original), modernised for Joomla 5/6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

namespace Hunyadi\Module\Sigplus\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\Registry\Registry;

if (!defined('SIGPLUS_VERSION_MODULE')) {
	define('SIGPLUS_VERSION_MODULE', '1.20.6');
}
if (!defined('SIGPLUS_PLUGIN_FOLDER')) {
	define('SIGPLUS_PLUGIN_FOLDER', 'sigplus');
}
if (!defined('SIGPLUS_DEBUG')) {
	define('SIGPLUS_DEBUG', false);
}
if (!defined('SIGPLUS_LOGGING')) {
	define('SIGPLUS_LOGGING', false);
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
			$core = \SigPlusNovoModuleHelper::import((int) $params->get('use_defaults', 1) !== 0);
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
					} catch (\SigPlusNovoImageDownloadAccessException $e) {  // signal download errors but do not stop page processing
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
