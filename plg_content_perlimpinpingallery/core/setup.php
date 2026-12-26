<?php
/**
* @file
* @brief     sigplus Image Gallery Plus installation and update utilities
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

require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'database.php';

use Joomla\CMS\Factory;

class PerlimpinpinGalleryDatabaseSetup {
	/**
	* @return \Joomla\Database\DatabaseInterface
	*/
	public static function getDriver(): object {
		if (version_compare(JVERSION, '4.0') >= 0) {
			/** @var Joomla\Database\DatabaseInterface */
			$db = Factory::getContainer()->get(Joomla\Database\DatabaseInterface::class);
		} else {
			/** @var Joomla\Database\DatabaseInterface */
			$db = Factory::getDBO();
		}
		return $db;
	}

	/**
	* Drops and re-creates all tables in the database.
	*/
	public static function update(): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = self::getDriver();
		self::executeQueryInFile(dirname(__FILE__).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'sql'.DIRECTORY_SEPARATOR.'uninstall.'.$db->getServerType().'.utf8.sql');
		self::executeQueryInFile(dirname(__FILE__).DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'sql'.DIRECTORY_SEPARATOR.'install.'.$db->getServerType().'.utf8.sql');
	}

	private static function executeQueryInFile(string $file): void {
		/** @var \Joomla\Database\Driver */
		$db = self::getDriver();  // @phpstan-ignore class.notFound
		$contents = file_get_contents($file);
		if ($contents !== false) {
			$queries = $db->splitSql($contents);  // @phpstan-ignore class.notFound
			if (!is_array($queries)) {
				return;
			}
			foreach ($queries as $query) {
				if (!is_string($query)) {
					continue;
				}
				$query = trim($query);
				if ($query) {  // skip empty queries
					$db->setQuery($query);  // @phpstan-ignore class.notFound
					$db->execute();  // @phpstan-ignore class.notFound
				}
			}
		}
	}

	/**
	* Populates the database.
	*/
	public static function populate(): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = self::getDriver();

		// language codes
		$languages = array(
			1 => 'aa','ab','ae','af','ak','am','an','ar','as','av','ay','az','ba','be','bg','bh','bi','bm','bn','bo',
			'br','bs','ca','ce','ch','co','cr','cs','cu','cv','cy','da','de','dv','dz','ee','el','en','eo','es',
			'et','eu','fa','ff','fi','fj','fo','fr','fy','ga','gd','gl','gn','gu','gv','ha','he','hi','ho','hr',
			'ht','hu','hy','hz','ia','id','ie','ig','ii','ik','io','is','it','iu','ja','jv','ka','kg','ki','kj',
			'kk','kl','km','kn','ko','kr','ks','ku','kv','kw','ky','la','lb','lg','li','ln','lo','lt','lu','lv',
			'mg','mh','mi','mk','ml','mn','mr','ms','mt','my','na','nb','nd','ne','ng','nl','nn','no','nr','nv',
			'ny','oc','oj','om','or','os','pa','pi','pl','ps','pt','qu','rm','rn','ro','ru','rw','sa','sc','sd',
			'se','sg','si','sk','sl','sm','sn','so','sq','sr','ss','st','su','sv','sw','sy','ta','te','tg','th',
			'ti','tk','tl','tn','to','tr','ts','tt','tw','ty','ug','uk','ur','uz','ve','vi','vo','wa','wo','xh',
			'yi','yo','za','zh','zu'
		);
		self::populateTable($languages, '#__perlimpinpingallery_language', 'langid', 'lang');  // spellchecker: disable-line

		// country codes
		$countries = array(
			1 => 'AA','AD','AE','AF','AG','AL','AM','AO','AQ','AR','AT','AU','AW','AZ','BA','BB','BD','BE','BF','BG',
			'BH','BI','BJ','BM','BN','BO','BR','BS','BT','BW','BY','BZ','CA','CD','CF','CG','CH','CI','CL','CM',
			'CN','CO','CR','CU','CV','CY','CZ','DE','DJ','DK','DM','DO','DZ','EC','EE','EG','EH','ER','ES','ET',
			'FI','FJ','FM','FO','FR','GA','GB','GD','GE','GF','GH','GM','GN','GP','GQ','GR','GT','GW','GY','HN',
			'HR','HT','HU','ID','IE','IL','IN','IO','IQ','IR','IS','IT','JE','JM','JO','JP','KE','KG','KH','KI',
			'KM','KN','KP','KR','KW','KZ','LA','LB','LC','LI','LK','LR','LS','LT','LU','LV','LY','MA','MC','MD',
			'ME','MG','MK','ML','MM','MN','MO','MQ','MR','MS','MU','MV','MW','MX','MY','MZ','NA','NE','NG','NI',
			'NL','NO','NP','NZ','OM','PA','PE','PG','PH','PK','PL','PS','PT','PW','PY','QA','RE','RO','RS','RU',
			'RW','SA','SB','SC','SD','SE','SH','SI','SK','SL','SM','SN','SO','SR','ST','SV','SY','SZ','TD','TF',
			'TG','TH','TJ','TL','TM','TN','TR','TT','TW','TZ','UA','UG','US','UY','UZ','VC','VE','VN','VU','XX',
			'YE','YU','ZA','ZM','ZW'
		);
		self::populateTable($countries, '#__perlimpinpingallery_country', 'countryid', 'country');  // spellchecker: disable-line

		// discard existing metadata
		/** @var string */
		$quoted_data = $db->quoteName('#__perlimpinpingallery_data');
		$db->setQuery('DELETE FROM '.$quoted_data);
		$db->execute();
		/** @var string */
		$quoted_property = $db->quoteName('#__perlimpinpingallery_property');
		$db->setQuery('DELETE FROM '.$quoted_property);  // make sure there are no FOREIGN KEY references
		$db->execute();

		// populate metadata store with properties
		require_once dirname(__FILE__).DIRECTORY_SEPARATOR.'metadata.php';
		$properties = PerlimpinpinGalleryMetadataServices::getProperties();
		self::populateTable($properties, '#__perlimpinpingallery_property', 'propertyid', 'propertyname');  // spellchecker: disable-line
	}

	/**
	* Populates a database table with pairs of index and value.
	* @param array<int,string> $values Array of values to insert.
	* @param string $table Name of the database table.
	* @param string $key_field Name of the key field.
	* @param string $value_field Name of the value field.
	*/
	private static function populateTable(array $values, string $table, string $key_field, string $value_field): void {
		/** @var \Joomla\Database\DatabaseInterface */
		$db = self::getDriver();
		foreach ($values as $index => &$item) {
			/** @var string $quoted */
			$quoted = $db->quote($item);
			$item = '('.$index.','.$quoted.')';  // e.g. (1,'Title')
		}
		/** @var string */
		$quoted_table = $db->quoteName($table);
		/** @var string */
		$quoted_key_field = $db->quoteName($key_field);
		/** @var string */
		$quoted_value_field = $db->quoteName($value_field);
		$db->setQuery('INSERT INTO '.$quoted_table.' ('.$quoted_key_field.','.$quoted_value_field.') VALUES '.implode(',', $values));
		$db->execute();
	}

	/**
	* Updates old plug-in and module configuration settings to their new equivalents.
	* @param array<string,mixed> $old_params Old extension parameters.
	* @return array<string,mixed> New extension parameters.
	*/
	public static function migrateExtensionConfiguration(array $old_params): array {
		$new_params = $old_params;

		$new_params['maxcount']             = $old_params['thumb_count'];  // spellchecker: disable-line
		$new_params['preview_width']        = $old_params['thumb_width'];
		$new_params['preview_height']       = $old_params['thumb_height'];
		$new_params['preview_crop']         = $old_params['thumb_crop'];
		$new_params['thumb_width']          = 60;  // cannot set value in older version
		$new_params['thumb_height']         = 60;  // cannot set value in older version

		switch ($old_params['lightbox']) {
			case 'boxplus/darksquare':  // spellchecker: disable-line
			case 'boxplus/darkrounded':  // spellchecker: disable-line
				$new_params['lightbox'] = 'boxplus/dark';
				break;
			case 'boxplus/lightsquare':  // spellchecker: disable-line
			case 'boxplus/lightrounded':  // spellchecker: disable-line
				$new_params['lightbox'] = 'boxplus/light';
				break;
			default:
				$new_params['lightbox'] = $old_params['lightbox'];
		}

		$new_params['rotator_orientation']  = $old_params['slider_orientation'];
		$new_params['rotator_buttons']      = $old_params['slider_buttons'];
		$new_params['rotator_navigation']   = $old_params['slider_navigation'];
		$new_params['rotator_links']        = $old_params['slider_links'];
		$new_params['rotator_duration']     = $old_params['slider_duration'];
		$new_params['rotator_delay']        = $old_params['slider_animation'];

		$new_params['preview_margin']       = $old_params['margin'];
		$new_params['preview_border_style'] = $old_params['border_style'];
		$new_params['preview_border_width'] = $old_params['border_width'];
		$new_params['preview_border_color'] = $old_params['border_color'];
		$new_params['preview_padding']      = $old_params['padding'];

		if (!empty($old_params['labels'])) {
			$new_params['caption_source'] = $old_params['labels'] . '.txt';  // @phpstan-ignore binaryOp.invalid
		}
		$new_params['caption_summary']      = $old_params['caption_description'];

		$new_params['folder_thumb']         = $old_params['thumb_folder'];
		$new_params['folder_preview']       = $old_params['preview_folder'];
		$new_params['folder_fullsize']      = $old_params['fullsize_folder'];

		$new_params['quality']              = $old_params['thumb_quality'];
		$new_params['library_image']        = $old_params['library'];

		if (isset($old_params['activationtag'])) {  // applicable to plug-in only  // spellchecker: disable-line
			$new_params['tag_gallery'] = $old_params['activationtag'];  // spellchecker: disable-line
		}

		if (isset($old_params['images_folder'])) {  // applicable to module only
			$new_params['source'] = $old_params['images_folder'];
		}

		return $new_params;
	}
}
