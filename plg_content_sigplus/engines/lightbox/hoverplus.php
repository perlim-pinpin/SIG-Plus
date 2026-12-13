<?php
/**
* @file
* @brief    sigplus Image Gallery Plus hoverplus lightweight pop-up window engine
* @author   Levente Hunyadi
* @version  1.14.5
* @copyright (C) 2009-2026 Levente Hunyadi (original work); (C) 2026 perlimpinpin.fr (Joomla 5/6 modernisation)
* @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
* @see      https://hunyadi.info.hu/projects/sigplus
*/

declare(strict_types=1);

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );

/**
* Support class for MooTools-based hoverplus lightweight pop-up window on mouse-over engine.
* @see https://hunyadi.info.hu/projects/hoverplus/
*/
class SigPlusNovoHoverPlusLightboxEngine extends SigPlusNovoLightboxEngine {
	/** @var string The theme for the hoverplus lightbox engine. */
	private $theme = 'light';

	public function getIdentifier(): string {
		return 'hoverplus';
	}

	public function getLibrary(): string {
		return 'mootools';
	}

	/** @param array<string,mixed>|false $params */
	public function __construct($params = false) {
		parent::__construct($params);
		if (isset($params['theme'])) {
			$this->theme = $params['theme'];  // @phpstan-ignore assign.propertyType
		}
	}

	/**
	* Adds style sheet references to the HTML head element.
	*/
	public function addStyles(string $selector, SigPlusNovoGalleryParameters $params): void {
		// add main stylesheet
		parent::addStyles($selector, $params);

		// add theme stylesheet
		$instance = SigPlusNovoEngineServices::instance();
		$instance->addStylesheet('/media/sigplus/engines/'.$this->getIdentifier().'/css/'.$this->getIdentifier().'.'.$this->theme.'.css', array('title'=>$this->getIdentifier().'-'.$this->theme));
	}

	/**
	* Adds script references to the HTML head element.
	* @param string $selector A CSS selector.
	* @param SigPlusNovoGalleryParameters $params Gallery parameters.
	*/
	public function addScripts(string $selector, SigPlusNovoGalleryParameters $params): void {
		// add main script
		parent::addScripts($selector, $params);

		// build lightbox engine options
		$js_params = array();
		$js_params['autocenter'] = $params->lightbox_autocenter;
		$js_params = array_merge($js_params, $params->lightbox_params);

		// add document loaded event script with parameters
		$script = 'hoverplus.bind(document.getElements('.json_encode($selector).'), '.json_encode($js_params, JSON_FORCE_OBJECT).');';
		$instance = SigPlusNovoEngineServices::instance();
		$instance->addOnReadyScript($script);
	}
}
