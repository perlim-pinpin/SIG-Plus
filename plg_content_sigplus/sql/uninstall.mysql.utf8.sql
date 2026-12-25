--
-- uninstall.mysql.utf8.sql
-- @package   SIG-Plus (plg_content_sigplus)
-- @version   1.50.1
-- @author    Levente Hunyadi (original work)
-- @author    perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
-- @copyright (C) 2009-2026 Levente Hunyadi (original work)
-- @copyright (C) 2026 perlimpinpin.fr (further development, maintenance and Joomla 5/6 adaptation)
-- @license   GNU General Public License version 3 or later; see LICENSE.txt and https://www.gnu.org/licenses/gpl-3.0.html
-- @see       https://hunyadi.info.hu/projects/sigplus (original project)
-- @link      https://github.com/perlim-pinpin/SIG-Plus
-- @link      https://www.perlimpinpin.fr/software/sig-plus
--

SET @SIGPLUS_OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS
	`#__sigplus_data`,
	`#__sigplus_imageview`,
	`#__sigplus_caption`,
	`#__sigplus_image`,
	`#__sigplus_view`,
	`#__sigplus_hierarchy`,
	`#__sigplus_foldercaption`,
	`#__sigplus_folder`,
	`#__sigplus_property`,
	`#__sigplus_country`,
	`#__sigplus_language`;
SET FOREIGN_KEY_CHECKS = @SIGPLUS_OLD_FOREIGN_KEY_CHECKS;
