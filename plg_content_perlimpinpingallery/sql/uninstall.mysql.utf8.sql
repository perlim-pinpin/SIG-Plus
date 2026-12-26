--
-- uninstall.mysql.utf8.sql
-- @package   Perlimpinpin Gallery (plg_content_perlimpinpingallery)
-- @version   2.0.0
-- @author    Levente Hunyadi (original work)
-- @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
-- @copyright (C) 2009-2026 Levente Hunyadi (original work)
-- @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
-- @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
-- @see       https://hunyadi.info.hu/projects/sigplus (original project)
-- @link      https://github.com/perlim-pinpin/Perlimpinpin-Gallery
-- @link      https://www.perlimpinpin.fr/software/perlimpinpin-gallery
--

SET @PERLIMPINPINGALLERY_OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS
	`#__perlimpinpingallery_data`,
	`#__perlimpinpingallery_imageview`,
	`#__perlimpinpingallery_caption`,
	`#__perlimpinpingallery_image`,
	`#__perlimpinpingallery_view`,
	`#__perlimpinpingallery_hierarchy`,
	`#__perlimpinpingallery_foldercaption`,
	`#__perlimpinpingallery_folder`,
	`#__perlimpinpingallery_property`,
	`#__perlimpinpingallery_country`,
	`#__perlimpinpingallery_language`;
SET FOREIGN_KEY_CHECKS = @PERLIMPINPINGALLERY_OLD_FOREIGN_KEY_CHECKS;
