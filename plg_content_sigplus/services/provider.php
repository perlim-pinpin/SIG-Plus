<?php
/**
* @file
* @brief    sigplus Image Gallery Plus plug-in for Joomla: service provider
* @author   Levente Hunyadi (original), modernised for Joomla 5/6
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
*/

declare(strict_types=1);

\defined('_JEXEC') or die;

use Hunyadi\Plugin\Content\Sigplus\Extension\Sigplus;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			function (Container $container) {
				$plugin = new Sigplus(
					$container->get(DispatcherInterface::class),
					(array) PluginHelper::getPlugin('content', 'sigplus')
				);
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			}
		);
	}
};
