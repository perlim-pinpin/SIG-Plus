--
-- install.mysql.utf8.sql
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

CREATE TABLE `#__perlimpinpingallery_language` (
	`langid` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
	-- language ISO code such as hu or en
	`lang` CHAR(2) NOT NULL,
	PRIMARY KEY (`langid`),
	UNIQUE (`lang`)
) AUTO_INCREMENT=1, DEFAULT CHARSET=ascii, ENGINE=InnoDB;

CREATE TABLE `#__perlimpinpingallery_country` (
	`countryid` SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
	-- country ISO code such as HU or US
	`country` CHAR(2) NOT NULL,
	PRIMARY KEY (`countryid`),
	UNIQUE (`country`)
) AUTO_INCREMENT=1, DEFAULT CHARSET=ascii, ENGINE=InnoDB;

--
-- Metadata property names.
--
CREATE TABLE `#__perlimpinpingallery_property` (
	`propertyid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`propertyname` VARCHAR(255) CHARACTER SET ascii NOT NULL,
	PRIMARY KEY (`propertyid`),
	UNIQUE (`propertyname`)
) AUTO_INCREMENT=1, DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Image gallery folders.
--
CREATE TABLE `#__perlimpinpingallery_folder` (
	`folderid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	-- relative path w.r.t. Joomla root, absolute path, or URL
	`folderurl` VARCHAR(767) CHARACTER SET binary NOT NULL,
	-- last modified time for folder
	`foldertime` DATETIME,
	-- HTTP ETag
	`entitytag` VARCHAR(255) CHARACTER SET ascii,
	PRIMARY KEY (`folderid`),
	UNIQUE (`folderurl`)
) AUTO_INCREMENT=1, DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Folder caption filters
--
CREATE TABLE `#__perlimpinpingallery_foldercaption` (
	`folderid` INT UNSIGNED NOT NULL,
	-- pattern to match labels against
	`pattern` VARCHAR(128) NOT NULL,
	-- language associated with caption filter
	`langid` SMALLINT UNSIGNED NOT NULL,
	-- country associated with caption filter
	`countryid` SMALLINT UNSIGNED NOT NULL,
	-- pattern priority
	`priority` SMALLINT UNSIGNED NOT NULL,
	-- title for images that match pattern in folder as an HTML string
	`title` TEXT,
	-- summary text for images that match pattern in folder as an HTML string
	`summary` TEXT,
	PRIMARY KEY (`folderid`,`pattern`,`langid`,`countryid`),
	CONSTRAINT `#__FK_perlimpinpingallery_foldercaption_language` FOREIGN KEY (`langid`) REFERENCES `#__perlimpinpingallery_language`(`langid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_foldercaption_country` FOREIGN KEY (`countryid`) REFERENCES `#__perlimpinpingallery_country`(`countryid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_foldercaption_folder` FOREIGN KEY (`folderid`) REFERENCES `#__perlimpinpingallery_folder`(`folderid`) ON DELETE CASCADE,
	INDEX `#__IX_perlimpinpingallery_foldercaption_priority` (`priority`)
) DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Ancestor-descendant relationships for image gallery folders.
--
CREATE TABLE `#__perlimpinpingallery_hierarchy` (
	`ancestorid` INT UNSIGNED NOT NULL,
	`descendantid` INT UNSIGNED NOT NULL,
	`depthnum` SMALLINT UNSIGNED NOT NULL,
	PRIMARY KEY (`ancestorid`,`descendantid`),
	CONSTRAINT `#__FK_perlimpinpingallery_hierarchy_ancestor` FOREIGN KEY (`ancestorid`) REFERENCES `#__perlimpinpingallery_folder`(`folderid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_hierarchy_descendant` FOREIGN KEY (`descendantid`) REFERENCES `#__perlimpinpingallery_folder`(`folderid`) ON DELETE CASCADE,
	INDEX `#__IX_perlimpinpingallery_hierarchy_depthnum` (`depthnum`)
) DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Folder views.
--
CREATE TABLE `#__perlimpinpingallery_view` (
	`viewid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	-- unique value computed from preview width, height, cropping and watermarking settings
	`hash` BINARY(16) NOT NULL,
	-- folder identifier
	`folderid` INT UNSIGNED NOT NULL,
	-- preview width for images in gallery
	`preview_width` SMALLINT UNSIGNED NOT NULL,
	-- preview height for images in gallery
	`preview_height` SMALLINT UNSIGNED NOT NULL,
	-- cropping mode for images in gallery
	`preview_crop` BOOLEAN NOT NULL,
	-- HTTP ETag
	`entitytag` VARCHAR(255) CHARACTER SET ascii,
	PRIMARY KEY (`viewid`),
	UNIQUE (`hash`),
	CONSTRAINT `#__FK_perlimpinpingallery_view_folder` FOREIGN KEY (`folderid`) REFERENCES `#__perlimpinpingallery_folder`(`folderid`) ON DELETE CASCADE
) AUTO_INCREMENT=1, DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Image data (excluding metadata).
--
CREATE TABLE `#__perlimpinpingallery_image` (
	`imageid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`folderid` INT UNSIGNED,
	`fileurl` VARCHAR(767) CHARACTER SET binary NOT NULL,
	`filename` VARCHAR(255) NOT NULL,
	`filetime` DATETIME,
	`filesize` INT UNSIGNED NOT NULL,
	`width` SMALLINT UNSIGNED NOT NULL,
	`height` SMALLINT UNSIGNED NOT NULL,
	PRIMARY KEY (`imageid`),
	UNIQUE (`fileurl`),
	CONSTRAINT `#__FK_perlimpinpingallery_image_folder` FOREIGN KEY (`folderid`) REFERENCES `#__perlimpinpingallery_folder`(`folderid`) ON DELETE CASCADE
) AUTO_INCREMENT=1, DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Image captions.
--

CREATE TABLE `#__perlimpinpingallery_caption` (
	`imageid` INT UNSIGNED NOT NULL,
	`langid` SMALLINT UNSIGNED NOT NULL,
	`countryid` SMALLINT UNSIGNED NOT NULL,
	`ordnum` SMALLINT UNSIGNED,
	-- image title HTML string
	`title` TEXT,
	-- image description HTML string
	`summary` TEXT,
	`last_modified` TIMESTAMP,
	PRIMARY KEY (`imageid`,`langid`,`countryid`),
	INDEX `#__IX_perlimpinpingallery_caption_ordnum` (`ordnum`),
	CONSTRAINT `#__FK_perlimpinpingallery_caption_language` FOREIGN KEY (`langid`) REFERENCES `#__perlimpinpingallery_language`(`langid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_caption_country` FOREIGN KEY (`countryid`) REFERENCES `#__perlimpinpingallery_country`(`countryid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_caption_image` FOREIGN KEY (`imageid`) REFERENCES `#__perlimpinpingallery_image`(`imageid`) ON DELETE CASCADE
) DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Image views that associate images with preview sizes.
--
CREATE TABLE `#__perlimpinpingallery_imageview` (
	`imageid` INT UNSIGNED NOT NULL,
	`viewid` INT UNSIGNED NOT NULL,
	`thumb_fileurl` VARCHAR(767) CHARACTER SET binary,
	`thumb_filetime` DATETIME,
	`thumb_width` SMALLINT UNSIGNED NOT NULL,
	`thumb_height` SMALLINT UNSIGNED NOT NULL,
	`preview_fileurl` VARCHAR(767) CHARACTER SET binary,
	`preview_filetime` DATETIME,
	`preview_width` SMALLINT UNSIGNED NOT NULL,
	`preview_height` SMALLINT UNSIGNED NOT NULL,
	`retina_fileurl` VARCHAR(767) CHARACTER SET binary,
	`retina_filetime` DATETIME,
	`retina_width` SMALLINT UNSIGNED NOT NULL,
	`retina_height` SMALLINT UNSIGNED NOT NULL,
	`watermark_fileurl` VARCHAR(767) CHARACTER SET binary,
	`watermark_filetime` DATETIME,
	PRIMARY KEY (`imageid`,`viewid`),
	CONSTRAINT `#__FK_perlimpinpingallery_imageview_image` FOREIGN KEY (`imageid`) REFERENCES `#__perlimpinpingallery_image`(`imageid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_imageview_view` FOREIGN KEY (`viewid`) REFERENCES `#__perlimpinpingallery_view`(`viewid`) ON DELETE CASCADE
) DEFAULT CHARSET=utf8, ENGINE=InnoDB;

--
-- Image metadata.
--
CREATE TABLE `#__perlimpinpingallery_data` (
	`imageid` INT UNSIGNED NOT NULL,
	`propertyid` INT UNSIGNED NOT NULL,
	-- metadata property value as an HTML string
	`textvalue` TEXT,
	PRIMARY KEY (`imageid`, `propertyid`),
	CONSTRAINT `#__FK_perlimpinpingallery_data_image` FOREIGN KEY (`imageid`) REFERENCES `#__perlimpinpingallery_image`(`imageid`) ON DELETE CASCADE,
	CONSTRAINT `#__FK_perlimpinpingallery_data_property` FOREIGN KEY (`propertyid`) REFERENCES `#__perlimpinpingallery_property`(`propertyid`) ON DELETE CASCADE
) DEFAULT CHARSET=utf8, ENGINE=InnoDB;
