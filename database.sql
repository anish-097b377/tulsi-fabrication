-- ============================================================
-- Tulsi Fabrication - Website & CMS Database
-- MySQL 8 / MariaDB 10.4+  |  charset: utf8mb4
-- Import via phpMyAdmin or: mysql -u USER -p DBNAME < database.sql
--
-- IMPORTANT: this file does NOT create the database.
-- 1. Create the database first (e.g. "tulsi_fabrication") in phpMyAdmin.
-- 2. Click the database in the left sidebar so it is SELECTED.
-- 3. Then import this file.  (#1046 "No database selected" means step 2 was missed.)
-- For XAMPP you can use database-xampp.sql instead - it creates and
-- selects the database itself, no manual steps needed.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- Admin users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`                 VARCHAR(120) NOT NULL,
  `email`                VARCHAR(190) NOT NULL,
  `password_hash`        VARCHAR(255) NOT NULL,
  `role`                 ENUM('admin','editor') NOT NULL DEFAULT 'admin',
  `must_change_password` TINYINT(1) NOT NULL DEFAULT 1,
  `failed_attempts`      INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until`         DATETIME NULL DEFAULT NULL,
  `last_login`           DATETIME NULL DEFAULT NULL,
  `created_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- No seeded user: create the first admin from /admin/setup.php on first run.

-- ------------------------------------------------------------
-- Categories (shared by products and projects)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`        ENUM('product','project') NOT NULL DEFAULT 'product',
  `name`        VARCHAR(150) NOT NULL,
  `slug`        VARCHAR(190) NOT NULL,
  `description` TEXT NULL,
  `image`       VARCHAR(255) NULL,
  `status`      ENUM('published','draft') NOT NULL DEFAULT 'published',
  `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`  DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_type_status` (`type`, `status`, `deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Products
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`       INT UNSIGNED NULL DEFAULT NULL,
  `name`              VARCHAR(190) NOT NULL,
  `slug`              VARCHAR(220) NOT NULL,
  `short_description` VARCHAR(500) NULL,
  `description`       LONGTEXT NULL,
  `specifications`    TEXT NULL COMMENT 'One "Label: Value" per line',
  `price`             DECIMAL(12,2) NULL DEFAULT NULL,
  `price_on_request`  TINYINT(1) NOT NULL DEFAULT 1,
  `featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `status`            ENUM('published','draft') NOT NULL DEFAULT 'published',
  `meta_title`        VARCHAR(190) NULL,
  `meta_description`  VARCHAR(300) NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`        DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_listing` (`status`, `deleted_at`, `featured`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `product_images`;
CREATE TABLE `product_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image`      VARCHAR(255) NOT NULL,
  `is_main`    TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_images_product` (`product_id`, `is_main`, `sort_order`),
  CONSTRAINT `fk_product_images_product` FOREIGN KEY (`product_id`)
    REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Services
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`             VARCHAR(190) NOT NULL,
  `slug`              VARCHAR(220) NOT NULL,
  `icon`              VARCHAR(64) NULL COMMENT 'Bootstrap Icons class, e.g. bi-hammer',
  `short_description` VARCHAR(500) NULL,
  `description`       LONGTEXT NULL,
  `image`             VARCHAR(255) NULL,
  `featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `status`            ENUM('published','draft') NOT NULL DEFAULT 'published',
  `meta_title`        VARCHAR(190) NULL,
  `meta_description`  VARCHAR(300) NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`        DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_listing` (`status`, `deleted_at`, `featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Projects / Portfolio
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`       INT UNSIGNED NULL DEFAULT NULL,
  `title`             VARCHAR(190) NOT NULL,
  `slug`              VARCHAR(220) NOT NULL,
  `client_name`       VARCHAR(190) NULL,
  `location`          VARCHAR(190) NULL,
  `completion_date`   DATE NULL DEFAULT NULL,
  `short_description` VARCHAR(500) NULL,
  `description`       LONGTEXT NULL,
  `featured`          TINYINT(1) NOT NULL DEFAULT 0,
  `status`            ENUM('published','draft') NOT NULL DEFAULT 'published',
  `meta_title`        VARCHAR(190) NULL,
  `meta_description`  VARCHAR(300) NULL,
  `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`        DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_slug` (`slug`),
  KEY `idx_projects_listing` (`status`, `deleted_at`, `featured`),
  KEY `idx_projects_category` (`category_id`),
  CONSTRAINT `fk_projects_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `project_images`;
CREATE TABLE `project_images` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `image`      VARCHAR(255) NOT NULL,
  `is_main`    TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_images_project` (`project_id`, `is_main`, `sort_order`),
  CONSTRAINT `fk_project_images_project` FOREIGN KEY (`project_id`)
    REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Editable pages (About Us etc.)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`            VARCHAR(190) NOT NULL,
  `slug`             VARCHAR(220) NOT NULL,
  `content`          LONGTEXT NULL,
  `meta_title`       VARCHAR(190) NULL,
  `meta_description` VARCHAR(300) NULL,
  `status`           ENUM('published','draft') NOT NULL DEFAULT 'published',
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`),
  KEY `idx_pages_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Settings (key/value: branding, contact, homepage, SEO)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `setting_key`   VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT NULL,
  `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Contact messages
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `email`      VARCHAR(190) NOT NULL,
  `phone`      VARCHAR(30) NULL,
  `company`    VARCHAR(190) NULL,
  `message`    TEXT NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `is_read`    TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_messages_read_created` (`is_read`, `created_at`, `deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Leads (captured from every enquiry form)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `leads`;
CREATE TABLE `leads` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(150) NOT NULL,
  `email`           VARCHAR(190) NULL,
  `phone`           VARCHAR(30) NULL,
  `company`         VARCHAR(190) NULL,
  `message`         TEXT NULL,
  `source`          VARCHAR(50) NOT NULL DEFAULT 'contact_form'
                    COMMENT 'contact_form|product_enquiry|quote_request|service_enquiry|project_enquiry',
  `reference_type`  VARCHAR(20) NULL COMMENT 'product|service|project',
  `reference_id`    INT UNSIGNED NULL,
  `reference_title` VARCHAR(220) NULL,
  `status`          ENUM('new','contacted','in_progress','quotation_sent','converted','lost','archived')
                    NOT NULL DEFAULT 'new',
  `ip_address`      VARCHAR(45) NULL,
  `created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`      DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_leads_status` (`status`, `deleted_at`),
  KEY `idx_leads_source` (`source`),
  KEY `idx_leads_created` (`created_at`),
  KEY `idx_leads_email` (`email`),
  KEY `idx_leads_reference` (`reference_type`, `reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `lead_notes`;
CREATE TABLE `lead_notes` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lead_id`    INT UNSIGNED NOT NULL,
  `note`       TEXT NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lead_notes_lead` (`lead_id`, `created_at`),
  CONSTRAINT `fk_lead_notes_lead` FOREIGN KEY (`lead_id`)
    REFERENCES `leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `lead_activity`;
CREATE TABLE `lead_activity` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lead_id`    INT UNSIGNED NOT NULL,
  `activity`   VARCHAR(255) NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lead_activity_lead` (`lead_id`, `created_at`),
  CONSTRAINT `fk_lead_activity_lead` FOREIGN KEY (`lead_id`)
    REFERENCES `leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Seed data
-- ============================================================

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'Tulsi Fabrication'),
('site_tagline', 'Precision Metal Fabrication'),
('logo', ''),
('favicon', ''),
('brand_color', '#0E7A4B'),
('contact_email', 'info@tulsifabrication.com'),
('contact_phone', '+91 90000 00000'),
('whatsapp_number', '919000000000'),
('office_address', 'Plot 12, Industrial Estate, Your City, State - 000000'),
('social_facebook', ''),
('social_instagram', ''),
('social_linkedin', ''),
('social_twitter', ''),
('google_maps_embed', ''),
('seo_default_title', 'Tulsi Fabrication | Precision Metal Fabrication & Industrial Works'),
('seo_default_description', 'Tulsi Fabrication delivers precision structural steel fabrication, industrial sheds, gates, railings and custom metal works with uncompromising quality.'),
('footer_about', 'Tulsi Fabrication is a trusted name in structural and industrial metal fabrication, delivering precision-built solutions for commercial and industrial clients.'),
('footer_copyright', '© {year} Tulsi Fabrication. All rights reserved.'),
('hero_title', 'Fabrication, engineered to outlast.'),
('hero_subtitle', 'From structural steel to bespoke metalwork — we design, fabricate and install with millimetre precision for industrial and commercial clients.'),
('hero_cta_text', 'Start a project'),
('hero_image', ''),
('home_intro_title', 'Built on steel. Trusted for decades.'),
('home_intro_text', 'Tulsi Fabrication combines skilled craftsmanship with modern machinery to deliver fabrication that meets the toughest industrial standards — on time, every time.'),
('why_choose_us_title', 'Why businesses choose Tulsi'),
('why_choose_us_content', '<p>In-house design and fabrication under one roof.</p><p>Premium-grade raw materials with full traceability.</p><p>Strict quality checks at every production stage.</p><p>On-time delivery, install and after-sales support.</p>'),
('cta_title', 'Have a project in mind?'),
('cta_text', 'Tell us what you need — we will get back with a clear, competitive quote within one business day.'),
('home_testimonials', '<p><strong>Rajesh M., Plant Manager</strong> — “Tulsi Fabrication built our warehouse shed ahead of schedule. The welding quality is exceptional.”</p><p><strong>Priya S., Architect</strong> — “Their custom railing work finished our project beautifully. Precise, clean and reliable.”</p><p><strong>Amit K., Contractor</strong> — “Straightforward quotes, honest timelines, solid work. Our go-to fabrication partner.”</p>'),
('stat_years', '15+'),
('stat_projects', '500+'),
('stat_clients', '200+');

INSERT INTO `categories` (`type`, `name`, `slug`, `description`, `status`) VALUES
('product', 'Structural Steel', 'structural-steel', 'Beams, columns, trusses and load-bearing steel structures.', 'published'),
('product', 'Industrial Sheds', 'industrial-sheds', 'Prefabricated sheds, warehouses and factory roofing structures.', 'published'),
('product', 'Gates & Railings', 'gates-railings', 'Premium gates, grills, handrails and balcony railings.', 'published'),
('project', 'Industrial', 'industrial-projects', 'Factories, warehouses and industrial installations.', 'published'),
('project', 'Commercial', 'commercial-projects', 'Commercial buildings, showrooms and retail spaces.', 'published'),
('project', 'Residential', 'residential-projects', 'Homes, apartments and residential complexes.', 'published');

INSERT INTO `products` (`category_id`, `name`, `slug`, `short_description`, `description`, `specifications`, `price_on_request`, `featured`, `status`) VALUES
(1, 'MS Beam & Column Structures', 'ms-beam-column-structures', 'Load-bearing mild steel beam and column assemblies fabricated to IS 800 standards.', '<p>Heavy-duty beam-column assemblies for industrial buildings, mezzanine floors and equipment platforms. Cut, drilled, welded and primer-coated in-house with full dimensional QA.</p>', 'Material: IS 2062 E250 MS\nSections: ISMB / ISMC 100–600\nWelding: SMAW / MIG, certified welders\nFinish: Red-oxide primer, optional PU topcoat\nTolerance: ±2 mm on assembled spans', 1, 1, 'published'),
(2, 'Prefabricated Industrial Shed', 'prefabricated-industrial-shed', 'Turnkey prefab sheds with tapered columns, purlins and sheeting — engineered for span and wind load.', '<p>Complete design-to-installation of prefabricated sheds: tapered/webbed columns, rafters, Z-purlins, roofing and cladding. Optimised for your span, wind zone and crane provision.</p>', 'Span: Up to 40 m clear\nHeight: 4–12 m eave\nRoof: Galvanised / colour-coated sheets\nWind load: Designed per IS 875\nAdd-ons: Turbo vents, gutters, crane beams', 1, 1, 'published'),
(3, 'SS Main Gate (Custom)', 'ss-main-gate-custom', 'Stainless steel designer main gates with laser-cut panels and premium hardware.', '<p>Custom stainless steel main gates combining laser-cut motifs, box-section frames and hydraulic or sliding operation. Hand-finished seams and marine-grade hardware options.</p>', 'Material: SS 304 / 316\nThickness: 1.2–3 mm panels\nFinish: Mirror / hairline / matte\nOperation: Manual, sliding or hydraulic\nWarranty: 2 years on hardware', 1, 1, 'published'),
(3, 'Balcony SS Railing with Glass', 'balcony-ss-railing-glass', 'Glass-infill stainless steel railings for balconies, stairs and terraces.', '<p>Modern glass-infill railings using 8–12 mm toughened glass with SS 304 posts and handrails. Concealed base plates, leak-proof anchoring and child-safe gaps.</p>', 'Glass: 8–12 mm toughened, clear/tinted\nPosts: SS 304 50×25 / 40×40 mm\nHandrail: Ø 50.8 mm SS 304\nAnchoring: Chemical/MEP anchor fasteners\nHeight: 1050–1200 mm', 1, 0, 'published'),
(1, 'Steel Staircase Fabrication', 'steel-staircase-fabrication', 'Structural steel staircases with stringers, treads and railing — fabricated to site dimensions.', '<p>Straight, L-shaped and spiral steel staircases. Mill-cut stringers, MS grating or chequered-plate treads, shop-welded and site-assembled with precision anchoring.</p>', 'Stringer: MS channel / plate girder\nTreads: Chequered plate / grating\nRailing: MS or SS options\nCoating: Epoxy primer + enamel\nDesign: Per IS 875 live loads', 1, 0, 'published'),
(2, 'Warehouse Purlins & Trusses', 'warehouse-purlins-trusses', 'Hot-rolled and built-up purlins, trusses and bracing systems for wide-span warehouses.', '<p>Roof trusses, purlins and bracing systems engineered for wide-span warehouses. Value-engineered sections reduce steel weight without sacrificing safety.</p>', 'Truss type: Fink / Howe / built-up\nPurlins: C & Z galvanised\nBracing: Rod / angle systems\nCoating: Hot-dip galvanised option\nDocumentation: Shop drawings included', 1, 0, 'published');

INSERT INTO `product_images` (`product_id`, `image`, `is_main`, `sort_order`) VALUES
(1, '', 1, 0), (2, '', 1, 0), (3, '', 1, 0), (4, '', 1, 0), (5, '', 1, 0), (6, '', 1, 0);

INSERT INTO `services` (`title`, `slug`, `icon`, `short_description`, `description`, `featured`, `status`) VALUES
('Structural Fabrication', 'structural-fabrication', 'bi-buildings', 'Beams, columns, trusses and platforms fabricated to IS standards with certified welders.', '<p>End-to-end structural fabrication: shop drawings, cutting, drilling, welding, assembly and erection. We work from your drawings or develop shop drawings from site measurements, with stage-wise quality inspection.</p>', 1, 'published'),
('Industrial Sheds & Roofing', 'industrial-sheds-roofing', 'bi-house-gear', 'Design, supply and erection of prefab sheds, roofing and cladding systems.', '<p>Turnkey industrial sheds: site survey, structural design, fabrication and complete erection with roofing, cladding, gutters and ventilation. Engineered for your wind zone and crane loads.</p>', 1, 'published'),
('Custom Gates & Railings', 'custom-gates-railings', 'bi-door-open', 'Designer gates, grills, handrails and glass railings in MS and stainless steel.', '<p>Bespoke gates, window grills, staircases and glass railings. Laser cutting, CNC bending and hand-finishing deliver clean lines and long-lasting finishes in SS 304/316 and MS.</p>', 1, 'published'),
('On-Site Erection & Installation', 'on-site-erection-installation', 'bi-truck', 'Safe, scheduled on-site erection with trained crews and lifting arrangements.', '<p>Our erection teams handle unloading, assembly, alignment and final anchoring on site — with safety protocols, lifting equipment and minimal disruption to your operations.</p>', 0, 'published'),
('Repair & Modification Works', 'repair-modification-works', 'bi-tools', 'Structural repairs, strengthening, modifications and re-fabrication of existing structures.', '<p>From column jacketing and truss repairs to layout modifications and additional bays — we assess, propose and execute structural changes with engineering oversight.</p>', 0, 'published');

INSERT INTO `projects` (`category_id`, `title`, `slug`, `client_name`, `location`, `completion_date`, `short_description`, `description`, `featured`, `status`) VALUES
(4, 'Warehouse Shed — 12,000 sq.ft', 'warehouse-shed-12000-sqft', 'Confidential Client', 'Peenya, Bengaluru', '2024-08-15', 'Turnkey prefab warehouse with 24 m clear span and 5 T crane provision.', '<p>A complete design-and-build warehouse: 24 m clear-span tapered columns, Z-purlin roofing with turbo vents, crane beams for a 5 T EOT crane and full drainage. Handed over 10 days ahead of schedule.</p>', 1, 'published'),
(5, 'Showroom Facade & Canopy', 'showroom-facade-canopy', 'Confidential Client', 'MG Road, Bengaluru', '2024-03-20', 'Steel facade framework and entrance canopy with glass infill panels.', '<p>Structural steel facade framing with an 8 m cantilevered entrance canopy, ACP and glass infills, and concealed fixings. Executed nights to keep the showroom trading.</p>', 1, 'published'),
(6, 'Villa SS Railings & Gate', 'villa-ss-railings-gate', 'Private Villa', 'Whitefield, Bengaluru', '2023-11-05', 'Hairline-finish SS railings across three floors plus a sliding main gate.', '<p>Three floors of glass-infill SS 304 railings with a matching 5.5 m sliding main gate, all in matching hairline finish with concealed anchoring.</p>', 0, 'published'),
(4, 'Factory Mezzanine Floor', 'factory-mezzanine-floor', 'Confidential Client', 'Hoskote, Bengaluru', '2024-06-10', '4,500 sq.ft bolted mezzanine with chequered-plate decking and stair access.', '<p>A bolted (weld-free-on-site) mezzanine of 4,500 sq.ft at 4 m height with chequered-plate decking, stair towers and safety gates — installed in 21 days without stopping factory production.</p>', 1, 'published');

INSERT INTO `project_images` (`project_id`, `image`, `is_main`, `sort_order`) VALUES
(1, '', 1, 0), (2, '', 1, 0), (3, '', 1, 0), (4, '', 1, 0);

INSERT INTO `pages` (`title`, `slug`, `content`, `meta_title`, `meta_description`, `status`) VALUES
('About Us', 'about',
'<h2>Who we are</h2><p>Tulsi Fabrication is a full-service metal fabrication workshop serving industrial, commercial and residential clients. From one-off custom gates to multi-thousand-square-foot warehouse structures, we bring the same discipline to every job: accurate drawings, honest timelines and welds that last.</p><h2>Our strengths</h2><p>In-house design and shop-floor fabrication, certified welders, modern cutting and bending machinery, and a QA checklist on every stage of production.</p><h2>How we work</h2><p>Every project starts with a site visit and a clear written quote. You approve drawings before we cut steel, and you get progress photos as work proceeds.</p>',
'About Tulsi Fabrication | Metal Fabrication Company',
'Learn about Tulsi Fabrication — in-house design, certified welders and precision metal fabrication for industrial, commercial and residential projects.',
'published');
