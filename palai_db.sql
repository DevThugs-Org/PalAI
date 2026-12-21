DROP DATABASE IF EXISTS palai_db;
CREATE DATABASE palai_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE palai_db;

-- =====================================================================
-- FILE: palai_db.sql
-- PROJECT: PalAI
-- DATABASE: MySQL 8.0
-- FRAMEWORK: Laravel 12
-- FRONTEND: React
-- CHARACTER SET: utf8mb4
-- STORAGE ENGINE: InnoDB
-- CURRENCY: Philippine Peso (PHP)
-- AREA MEASUREMENT: Hectares (ha)
-- WEIGHT MEASUREMENT: Kilograms (kg)
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS=1;

-- =====================================================================
-- MODULE 01: AUTHENTICATION AND USER MANAGEMENT
-- =====================================================================

-- ---------------------------------------------------------------------
-- 01. Roles
-- ---------------------------------------------------------------------

CREATE TABLE `roles` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `display_name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(500) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB
COMMENT='System roles for farmers, association presidents and DA administrators';

-- ---------------------------------------------------------------------
-- 02. Users
-- ---------------------------------------------------------------------

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `email_verified_at` TIMESTAMP NULL,
    `phone` VARCHAR(25) NULL,
    `password` VARCHAR(255) NOT NULL,
    `preferred_language` ENUM('ceb','fil','en') NOT NULL DEFAULT 'ceb',
    `profile_photo_path` VARCHAR(500) NULL,
    `status` ENUM('pending','active','inactive','suspended')
        NOT NULL DEFAULT 'pending',
    `last_login_at` TIMESTAMP NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_id_role` (`id`,`role_id`),

    KEY `idx_users_role_id` (`role_id`),
    KEY `idx_users_name` (`name`),
    KEY `idx_users_phone` (`phone`),
    KEY `idx_users_status` (`status`),
    KEY `idx_users_language` (`preferred_language`),
    KEY `idx_users_role_status` (`role_id`,`status`),
    KEY `idx_users_last_login_at` (`last_login_at`),
    KEY `idx_users_created_at` (`created_at`),
    KEY `idx_users_deleted_at` (`deleted_at`),

    CONSTRAINT `fk_users_role`
        FOREIGN KEY (`role_id`)
        REFERENCES `roles` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Registered PalAI users with authentication and language preferences';

-- ---------------------------------------------------------------------
-- 03. Password Reset Tokens
-- ---------------------------------------------------------------------

CREATE TABLE `password_reset_tokens` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_password_reset_tokens_email` (`email`),
    KEY `idx_password_reset_tokens_created_at` (`created_at`)
) ENGINE=InnoDB
COMMENT='Laravel password recovery and reset tokens';

-- ---------------------------------------------------------------------
-- 04. Sessions
-- A custom database session handler must use session_key because
-- Laravel's default database session handler expects a string id.
-- ---------------------------------------------------------------------

CREATE TABLE `sessions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `session_key` VARCHAR(255)
        CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `user_id` BIGINT UNSIGNED NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_sessions_session_key` (`session_key`),

    KEY `idx_sessions_user_id` (`user_id`),
    KEY `idx_sessions_last_activity` (`last_activity`),

    CONSTRAINT `fk_sessions_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Authenticated and guest application sessions';

-- ---------------------------------------------------------------------
-- 05. Personal Access Tokens
-- Polymorphic references are resolved by Laravel Sanctum.
-- ---------------------------------------------------------------------

CREATE TABLE `personal_access_tokens` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `tokenable_type` VARCHAR(255) NOT NULL,
    `tokenable_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `token` VARCHAR(64)
        CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `abilities` TEXT NULL,
    `last_used_at` TIMESTAMP NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_personal_access_tokens_token` (`token`),

    KEY `idx_personal_access_tokens_tokenable`
        (`tokenable_type`,`tokenable_id`),
    KEY `idx_personal_access_tokens_tokenable_id` (`tokenable_id`),
    KEY `idx_personal_access_tokens_last_used_at` (`last_used_at`),
    KEY `idx_personal_access_tokens_expires_at` (`expires_at`)
) ENGINE=InnoDB
COMMENT='Laravel Sanctum API tokens and granted abilities';

-- =====================================================================
-- MODULE 02: PHILIPPINE GEOGRAPHIC LOCATIONS AND FARMER PROFILES
-- =====================================================================

-- ---------------------------------------------------------------------
-- 06. Regions
-- ---------------------------------------------------------------------

CREATE TABLE `regions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `psgc_code` VARCHAR(10) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `short_name` VARCHAR(50) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_regions_psgc_code` (`psgc_code`),

    KEY `idx_regions_name` (`name`),
    KEY `idx_regions_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Philippine administrative regions identified by PSGC codes';

-- ---------------------------------------------------------------------
-- 07. Provinces
-- ---------------------------------------------------------------------

CREATE TABLE `provinces` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `region_id` BIGINT UNSIGNED NOT NULL,
    `psgc_code` VARCHAR(10) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_provinces_psgc_code` (`psgc_code`),
    UNIQUE KEY `uq_provinces_id_region` (`id`,`region_id`),

    KEY `idx_provinces_region_id` (`region_id`),
    KEY `idx_provinces_name` (`name`),
    KEY `idx_provinces_is_active` (`is_active`),

    CONSTRAINT `fk_provinces_region`
        FOREIGN KEY (`region_id`)
        REFERENCES `regions` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Philippine provinces and their administrative regions';

-- ---------------------------------------------------------------------
-- 08. Municipalities and Cities
-- Nullable province_id supports cities outside provincial jurisdiction.
-- ---------------------------------------------------------------------

CREATE TABLE `municipalities` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `region_id` BIGINT UNSIGNED NOT NULL,
    `province_id` BIGINT UNSIGNED NULL,
    `psgc_code` VARCHAR(10) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `municipality_type` ENUM('municipality','city')
        NOT NULL DEFAULT 'municipality',
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_municipalities_psgc_code` (`psgc_code`),

    KEY `idx_municipalities_region_id` (`region_id`),
    KEY `idx_municipalities_province_id` (`province_id`),
    KEY `idx_municipalities_province_region`
        (`province_id`,`region_id`),
    KEY `idx_municipalities_name` (`name`),
    KEY `idx_municipalities_type` (`municipality_type`),
    KEY `idx_municipalities_is_active` (`is_active`),

    CONSTRAINT `fk_municipalities_region`
        FOREIGN KEY (`region_id`)
        REFERENCES `regions` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_municipalities_province_region`
        FOREIGN KEY (`province_id`,`region_id`)
        REFERENCES `provinces` (`id`,`region_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_municipalities_latitude`
        CHECK (`latitude` IS NULL OR `latitude` BETWEEN -90 AND 90),

    CONSTRAINT `chk_municipalities_longitude`
        CHECK (`longitude` IS NULL OR `longitude` BETWEEN -180 AND 180)
) ENGINE=InnoDB
COMMENT='Philippine cities and municipalities with geographic coordinates';

-- ---------------------------------------------------------------------
-- 09. Barangays
-- ---------------------------------------------------------------------

CREATE TABLE `barangays` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `municipality_id` BIGINT UNSIGNED NOT NULL,
    `psgc_code` VARCHAR(10) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_barangays_psgc_code` (`psgc_code`),
    UNIQUE KEY `uq_barangays_id_municipality`
        (`id`,`municipality_id`),

    KEY `idx_barangays_municipality_id` (`municipality_id`),
    KEY `idx_barangays_name` (`name`),
    KEY `idx_barangays_is_active` (`is_active`),

    CONSTRAINT `fk_barangays_municipality`
        FOREIGN KEY (`municipality_id`)
        REFERENCES `municipalities` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_barangays_latitude`
        CHECK (`latitude` IS NULL OR `latitude` BETWEEN -90 AND 90),

    CONSTRAINT `chk_barangays_longitude`
        CHECK (`longitude` IS NULL OR `longitude` BETWEEN -180 AND 180)
) ENGINE=InnoDB
COMMENT='Barangay locations based on official Philippine PSGC records';

-- ---------------------------------------------------------------------
-- 10. Farmer Profiles
-- Reserved role ID 1 represents farmers.
-- ---------------------------------------------------------------------

CREATE TABLE `farmer_profiles` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `farmer_role_id` BIGINT UNSIGNED
        GENERATED ALWAYS AS (1) STORED,
    `rsbsa_number` VARCHAR(100) NULL,
    `gender` ENUM('male','female','other','prefer_not_to_say') NULL,
    `birthdate` DATE NULL,
    `barangay_id` BIGINT UNSIGNED NOT NULL,
    `address` VARCHAR(500) NULL,
    `years_farming` SMALLINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_farmer_profiles_user_id` (`user_id`),
    UNIQUE KEY `uq_farmer_profiles_rsbsa_number` (`rsbsa_number`),

    KEY `idx_farmer_profiles_user_role` (`user_id`,`farmer_role_id`),
    KEY `idx_farmer_profiles_farmer_role_id` (`farmer_role_id`),
    KEY `idx_farmer_profiles_barangay_id` (`barangay_id`),
    KEY `idx_farmer_profiles_birthdate` (`birthdate`),

    CONSTRAINT `fk_farmer_profiles_farmer`
        FOREIGN KEY (`user_id`,`farmer_role_id`)
        REFERENCES `users` (`id`,`role_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farmer_profiles_barangay`
        FOREIGN KEY (`barangay_id`)
        REFERENCES `barangays` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_farmer_profiles_years_farming`
        CHECK (`years_farming` IS NULL OR `years_farming` <= 120)
) ENGINE=InnoDB
COMMENT='Individual farmer details and optional RSBSA registration information';

-- =====================================================================
-- MODULE 03: RICE FARMER ASSOCIATION MANAGEMENT
-- =====================================================================

-- ---------------------------------------------------------------------
-- 11. Associations
-- Reserved role ID 2 represents association presidents.
-- ---------------------------------------------------------------------

CREATE TABLE `associations` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `registration_no` VARCHAR(100) NULL,
    `barangay_id` BIGINT UNSIGNED NOT NULL,
    `president_user_id` BIGINT UNSIGNED NOT NULL,
    `president_role_id` BIGINT UNSIGNED
        GENERATED ALWAYS AS (2) STORED,
    `contact_number` VARCHAR(25) NULL,
    `email` VARCHAR(255) NULL,
    `address` VARCHAR(500) NULL,
    `status` ENUM('pending','active','inactive','suspended')
        NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_associations_registration_no` (`registration_no`),
    UNIQUE KEY `uq_associations_president_user_id` (`president_user_id`),

    KEY `idx_associations_president_role`
        (`president_user_id`,`president_role_id`),
    KEY `idx_associations_president_role_id` (`president_role_id`),
    KEY `idx_associations_barangay_id` (`barangay_id`),
    KEY `idx_associations_name` (`name`),
    KEY `idx_associations_status` (`status`),
    KEY `idx_associations_created_at` (`created_at`),
    KEY `idx_associations_deleted_at` (`deleted_at`),

    CONSTRAINT `fk_associations_barangay`
        FOREIGN KEY (`barangay_id`)
        REFERENCES `barangays` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_associations_president`
        FOREIGN KEY (`president_user_id`,`president_role_id`)
        REFERENCES `users` (`id`,`role_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Rice farmer associations with one designated president each';

-- ---------------------------------------------------------------------
-- 12. Association Members
-- A farmer can have only one pending or active membership.
-- Historical inactive and removed memberships remain available.
-- ---------------------------------------------------------------------

CREATE TABLE `association_members` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `association_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `farmer_role_id` BIGINT UNSIGNED
        GENERATED ALWAYS AS (1) STORED,
    `member_no` VARCHAR(100) NULL,
    `joined_at` DATE NULL,
    `left_at` DATE NULL,
    `status` ENUM('pending','active','inactive','removed')
        NOT NULL DEFAULT 'pending',
    `current_farmer_id` BIGINT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN `status` IN ('pending','active') THEN `user_id`
                ELSE NULL
            END
        ) STORED,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_association_members_pair`
        (`association_id`,`user_id`),
    UNIQUE KEY `uq_association_members_member_no`
        (`association_id`,`member_no`),
    UNIQUE KEY `uq_association_members_current_farmer`
        (`current_farmer_id`),

    KEY `idx_association_members_user_id` (`user_id`),
    KEY `idx_association_members_user_role`
        (`user_id`,`farmer_role_id`),
    KEY `idx_association_members_farmer_role_id` (`farmer_role_id`),
    KEY `idx_association_members_status` (`status`),
    KEY `idx_association_members_association_status`
        (`association_id`,`status`),
    KEY `idx_association_members_joined_at` (`joined_at`),
    KEY `idx_association_members_left_at` (`left_at`),

    CONSTRAINT `fk_association_members_association`
        FOREIGN KEY (`association_id`)
        REFERENCES `associations` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_association_members_farmer`
        FOREIGN KEY (`user_id`,`farmer_role_id`)
        REFERENCES `users` (`id`,`role_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_association_members_dates`
        CHECK (
            `left_at` IS NULL
            OR `joined_at` IS NULL
            OR `left_at` >= `joined_at`
        )
) ENGINE=InnoDB
COMMENT='Association membership records with one current association per farmer';

-- =====================================================================
-- MODULE 04: FARM MANAGEMENT AND GEOSPATIAL MAPPING
-- =====================================================================

-- ---------------------------------------------------------------------
-- 13. Farms
-- ---------------------------------------------------------------------

CREATE TABLE `farms` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `farmer_role_id` BIGINT UNSIGNED
        GENERATED ALWAYS AS (1) STORED,
    `association_id` BIGINT UNSIGNED NULL,
    `name` VARCHAR(150) NOT NULL,
    `barangay_id` BIGINT UNSIGNED NOT NULL,
    `tenure_type` ENUM('owner','tenant','lessee','other')
        NOT NULL DEFAULT 'owner',
    `declared_area_ha` DECIMAL(10,4) NOT NULL,
    `description` TEXT NULL,
    `status` ENUM('pending','active','inactive','rejected')
        NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,

    KEY `idx_farms_user_id` (`user_id`),
    KEY `idx_farms_user_role` (`user_id`,`farmer_role_id`),
    KEY `idx_farms_farmer_role_id` (`farmer_role_id`),
    KEY `idx_farms_association_id` (`association_id`),
    KEY `idx_farms_association_user` (`association_id`,`user_id`),
    KEY `idx_farms_barangay_id` (`barangay_id`),
    KEY `idx_farms_name` (`name`),
    KEY `idx_farms_tenure_type` (`tenure_type`),
    KEY `idx_farms_status` (`status`),
    KEY `idx_farms_user_status` (`user_id`,`status`),
    KEY `idx_farms_created_at` (`created_at`),
    KEY `idx_farms_deleted_at` (`deleted_at`),

    CONSTRAINT `fk_farms_farmer`
        FOREIGN KEY (`user_id`,`farmer_role_id`)
        REFERENCES `users` (`id`,`role_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farms_association_membership`
        FOREIGN KEY (`association_id`,`user_id`)
        REFERENCES `association_members` (`association_id`,`user_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farms_barangay`
        FOREIGN KEY (`barangay_id`)
        REFERENCES `barangays` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_farms_declared_area`
        CHECK (`declared_area_ha` > 0)
) ENGINE=InnoDB
COMMENT='Registered rice farms, farmer ownership and association affiliation';

-- ---------------------------------------------------------------------
-- 14. Farm Plots
-- Geographic reference system: WGS 84, SRID 4326.
-- Longitude-latitude WKT input:
-- ST_GeomFromText(wkt,4326,'axis-order=long-lat')
-- Geographic area in hectares:
-- ST_Area(boundary) / 10000
-- ---------------------------------------------------------------------

CREATE TABLE `farm_plots` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farm_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `boundary` POLYGON NOT NULL SRID 4326,
    `computed_area_ha` DECIMAL(10,4) NOT NULL,
    `verified_area_ha` DECIMAL(10,4) NULL,
    `verified_by` BIGINT UNSIGNED NULL,
    `verified_at` TIMESTAMP NULL,
    `irrigation_type` ENUM('rainfed','gravity','pump','mixed','other')
        NOT NULL DEFAULT 'rainfed',
    `verification_status` ENUM('pending','verified','rejected')
        NOT NULL DEFAULT 'pending',
    `verification_notes` TEXT NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,

    SPATIAL INDEX `spx_farm_plots_boundary` (`boundary`),

    KEY `idx_farm_plots_farm_id` (`farm_id`),
    KEY `idx_farm_plots_verified_by` (`verified_by`),
    KEY `idx_farm_plots_verified_at` (`verified_at`),
    KEY `idx_farm_plots_irrigation_type` (`irrigation_type`),
    KEY `idx_farm_plots_verification_status` (`verification_status`),
    KEY `idx_farm_plots_status` (`status`),
    KEY `idx_farm_plots_created_at` (`created_at`),
    KEY `idx_farm_plots_deleted_at` (`deleted_at`),

    CONSTRAINT `fk_farm_plots_farm`
        FOREIGN KEY (`farm_id`)
        REFERENCES `farms` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farm_plots_verifier`
        FOREIGN KEY (`verified_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_farm_plots_computed_area`
        CHECK (`computed_area_ha` > 0),

    CONSTRAINT `chk_farm_plots_verified_area`
        CHECK (`verified_area_ha` IS NULL OR `verified_area_ha` > 0),

    CONSTRAINT `chk_farm_plots_verification`
        CHECK (
            `verification_status` <> 'verified'
            OR (
                `verified_area_ha` IS NOT NULL
                AND `verified_at` IS NOT NULL
            )
        )
) ENGINE=InnoDB
COMMENT='Mapped rice farm polygons with computed and verified land areas';

-- =====================================================================
-- MODULE 05: CROP SEASONS AND AGRICULTURAL RECORDS
-- =====================================================================

-- ---------------------------------------------------------------------
-- 15. Rice Varieties
-- ---------------------------------------------------------------------

CREATE TABLE `rice_varieties` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(100) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `maturity_days` SMALLINT UNSIGNED NULL,
    `reference_yield_kg_per_ha` DECIMAL(12,2) NULL,
    `source` VARCHAR(500) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_rice_varieties_code` (`code`),

    KEY `idx_rice_varieties_name` (`name`),
    KEY `idx_rice_varieties_is_active` (`is_active`),

    CONSTRAINT `chk_rice_varieties_maturity_days`
        CHECK (`maturity_days` IS NULL OR `maturity_days` > 0),

    CONSTRAINT `chk_rice_varieties_reference_yield`
        CHECK (
            `reference_yield_kg_per_ha` IS NULL
            OR `reference_yield_kg_per_ha` >= 0
        )
) ENGINE=InnoDB
COMMENT='Rice variety catalog with reference maturity and yield information';

-- ---------------------------------------------------------------------
-- 16. Crop Seasons
-- ---------------------------------------------------------------------

CREATE TABLE `crop_seasons` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `farm_plot_id` BIGINT UNSIGNED NOT NULL,
    `season` ENUM('wet','dry') NOT NULL,
    `year` SMALLINT UNSIGNED NOT NULL,
    `variety_id` BIGINT UNSIGNED NOT NULL,
    `planting_method` ENUM(
        'manual_transplanting',
        'mechanical_transplanting',
        'wet_direct_seeding',
        'dry_direct_seeding',
        'other'
    ) NOT NULL,
    `planted_area_ha` DECIMAL(10,4) NOT NULL,
    `planting_date` DATE NOT NULL,
    `expected_harvest_date` DATE NULL,
    `actual_harvest_date` DATE NULL,
    `status` ENUM('planned','ongoing','harvested','failed','cancelled')
        NOT NULL DEFAULT 'planned',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_crop_seasons_farm_plot_id` (`farm_plot_id`),
    KEY `idx_crop_seasons_variety_id` (`variety_id`),
    KEY `idx_crop_seasons_season` (`season`),
    KEY `idx_crop_seasons_year` (`year`),
    KEY `idx_crop_seasons_year_season` (`year`,`season`),
    KEY `idx_crop_seasons_plot_year_season`
        (`farm_plot_id`,`year`,`season`),
    KEY `idx_crop_seasons_planting_method` (`planting_method`),
    KEY `idx_crop_seasons_planting_date` (`planting_date`),
    KEY `idx_crop_seasons_expected_harvest_date` (`expected_harvest_date`),
    KEY `idx_crop_seasons_actual_harvest_date` (`actual_harvest_date`),
    KEY `idx_crop_seasons_status` (`status`),

    CONSTRAINT `fk_crop_seasons_farm_plot`
        FOREIGN KEY (`farm_plot_id`)
        REFERENCES `farm_plots` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_crop_seasons_rice_variety`
        FOREIGN KEY (`variety_id`)
        REFERENCES `rice_varieties` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_crop_seasons_year`
        CHECK (`year` BETWEEN 1900 AND 2200),

    CONSTRAINT `chk_crop_seasons_planted_area`
        CHECK (`planted_area_ha` > 0),

    CONSTRAINT `chk_crop_seasons_expected_harvest`
        CHECK (
            `expected_harvest_date` IS NULL
            OR `expected_harvest_date` >= `planting_date`
        ),

    CONSTRAINT `chk_crop_seasons_actual_harvest`
        CHECK (
            `actual_harvest_date` IS NULL
            OR `actual_harvest_date` >= `planting_date`
        )
) ENGINE=InnoDB
COMMENT='Seasonal rice production cycles associated with mapped farm plots';

-- ---------------------------------------------------------------------
-- 17. Activity Types
-- ---------------------------------------------------------------------

CREATE TABLE `activity_types` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(500) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_activity_types_name` (`name`),
    KEY `idx_activity_types_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Configurable agricultural activity classifications';

-- ---------------------------------------------------------------------
-- 18. Farm Activities
-- ---------------------------------------------------------------------

CREATE TABLE `farm_activities` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `activity_type_id` BIGINT UNSIGNED NOT NULL,
    `activity_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `recorded_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_farm_activities_crop_season_id` (`crop_season_id`),
    KEY `idx_farm_activities_activity_type_id` (`activity_type_id`),
    KEY `idx_farm_activities_activity_date` (`activity_date`),
    KEY `idx_farm_activities_recorded_by` (`recorded_by`),
    KEY `idx_farm_activities_season_date`
        (`crop_season_id`,`activity_date`),

    CONSTRAINT `fk_farm_activities_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farm_activities_activity_type`
        FOREIGN KEY (`activity_type_id`)
        REFERENCES `activity_types` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_farm_activities_recorder`
        FOREIGN KEY (`recorded_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Chronological farming activities recorded for each crop season';

-- ---------------------------------------------------------------------
-- 19. Input Records
-- ---------------------------------------------------------------------

CREATE TABLE `input_records` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `input_type` ENUM('fertilizer','pesticide','herbicide','seed','other')
        NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `quantity` DECIMAL(12,2) NOT NULL,
    `unit` VARCHAR(30) NOT NULL,
    `cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `application_date` DATE NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_input_records_id_season` (`id`,`crop_season_id`),

    KEY `idx_input_records_crop_season_id` (`crop_season_id`),
    KEY `idx_input_records_input_type` (`input_type`),
    KEY `idx_input_records_application_date` (`application_date`),
    KEY `idx_input_records_season_date`
        (`crop_season_id`,`application_date`),

    CONSTRAINT `fk_input_records_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_input_records_quantity`
        CHECK (`quantity` > 0),

    CONSTRAINT `chk_input_records_cost`
        CHECK (`cost` >= 0)
) ENGINE=InnoDB
COMMENT='Agricultural input quantities, application dates and purchase costs';

-- ---------------------------------------------------------------------
-- 20. Expense Categories
-- ---------------------------------------------------------------------

CREATE TABLE `expense_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(500) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_expense_categories_name` (`name`),
    KEY `idx_expense_categories_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Categories for agricultural production and operating expenses';

-- ---------------------------------------------------------------------
-- 21. Expenses
-- Use expenses as the production cost ledger.
-- An input purchase may be linked to one corresponding expense.
-- ---------------------------------------------------------------------

CREATE TABLE `expenses` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `expense_category_id` BIGINT UNSIGNED NOT NULL,
    `input_record_id` BIGINT UNSIGNED NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `expense_date` DATE NOT NULL,
    `description` TEXT NULL,
    `receipt_path` VARCHAR(500) NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_expenses_input_record_id` (`input_record_id`),

    KEY `idx_expenses_crop_season_id` (`crop_season_id`),
    KEY `idx_expenses_expense_category_id` (`expense_category_id`),
    KEY `idx_expenses_input_season` (`input_record_id`,`crop_season_id`),
    KEY `idx_expenses_expense_date` (`expense_date`),
    KEY `idx_expenses_season_date` (`crop_season_id`,`expense_date`),

    CONSTRAINT `fk_expenses_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_expenses_category`
        FOREIGN KEY (`expense_category_id`)
        REFERENCES `expense_categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_expenses_input_season`
        FOREIGN KEY (`input_record_id`,`crop_season_id`)
        REFERENCES `input_records` (`id`,`crop_season_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_expenses_amount`
        CHECK (`amount` >= 0)
) ENGINE=InnoDB
COMMENT='Seasonal production expense ledger and supporting receipts';

-- ---------------------------------------------------------------------
-- 22. Harvests
-- ---------------------------------------------------------------------

CREATE TABLE `harvests` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `harvest_date` DATE NOT NULL,
    `yield_kg` DECIMAL(12,2) NOT NULL,
    `sacks` INT UNSIGNED NULL,
    `moisture_pct` DECIMAL(5,2) NULL,
    `selling_price_per_kg` DECIMAL(12,2) NULL,
    `sold_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `buyer` VARCHAR(255) NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_harvests_crop_season_id` (`crop_season_id`),
    KEY `idx_harvests_harvest_date` (`harvest_date`),
    KEY `idx_harvests_season_date` (`crop_season_id`,`harvest_date`),

    CONSTRAINT `fk_harvests_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_harvests_yield`
        CHECK (`yield_kg` > 0),

    CONSTRAINT `chk_harvests_moisture`
        CHECK (
            `moisture_pct` IS NULL
            OR `moisture_pct` BETWEEN 0 AND 100
        ),

    CONSTRAINT `chk_harvests_selling_price`
        CHECK (
            `selling_price_per_kg` IS NULL
            OR `selling_price_per_kg` >= 0
        ),

    CONSTRAINT `chk_harvests_sold_weight`
        CHECK (`sold_kg` >= 0 AND `sold_kg` <= `yield_kg`),

    CONSTRAINT `chk_harvests_sale_price_required`
        CHECK (`sold_kg` = 0 OR `selling_price_per_kg` IS NOT NULL)
) ENGINE=InnoDB
COMMENT='Harvest quantities, rice moisture, sold weight and selling prices';

-- =====================================================================
-- MODULE 06: AI-ASSISTED RICE DISEASE ASSESSMENT
-- =====================================================================

-- ---------------------------------------------------------------------
-- 23. Disease Classes
-- ---------------------------------------------------------------------

CREATE TABLE `disease_classes` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(100) NOT NULL,
    `name_en` VARCHAR(150) NOT NULL,
    `name_fil` VARCHAR(150) NOT NULL,
    `name_ceb` VARCHAR(150) NOT NULL,
    `is_healthy` BOOLEAN NOT NULL DEFAULT FALSE,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_disease_classes_code` (`code`),

    KEY `idx_disease_classes_name_en` (`name_en`),
    KEY `idx_disease_classes_is_healthy` (`is_healthy`),
    KEY `idx_disease_classes_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Multilingual rice disease and healthy classification labels';

-- ---------------------------------------------------------------------
-- 24. Disease Assessments
-- ---------------------------------------------------------------------

CREATE TABLE `disease_assessments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `farm_plot_id` BIGINT UNSIGNED NULL,
    `image_path` VARCHAR(500) NOT NULL,
    `model_version` VARCHAR(100) NOT NULL,
    `predicted_class_id` BIGINT UNSIGNED NOT NULL,
    `confidence` DECIMAL(5,4) NOT NULL,
    `top_predictions` JSON NULL,
    `status` ENUM(
        'ai_predicted',
        'needs_verification',
        'expert_confirmed',
        'expert_rejected'
    ) NOT NULL DEFAULT 'ai_predicted',
    `verified_by` BIGINT UNSIGNED NULL,
    `verified_class_id` BIGINT UNSIGNED NULL,
    `verified_at` TIMESTAMP NULL,
    `verification_notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_disease_assessments_user_id` (`user_id`),
    KEY `idx_disease_assessments_farm_plot_id` (`farm_plot_id`),
    KEY `idx_disease_assessments_predicted_class_id` (`predicted_class_id`),
    KEY `idx_disease_assessments_verified_class_id` (`verified_class_id`),
    KEY `idx_disease_assessments_verified_by` (`verified_by`),
    KEY `idx_disease_assessments_model_version` (`model_version`),
    KEY `idx_disease_assessments_confidence` (`confidence`),
    KEY `idx_disease_assessments_status` (`status`),
    KEY `idx_disease_assessments_verified_at` (`verified_at`),
    KEY `idx_disease_assessments_created_at` (`created_at`),
    KEY `idx_disease_assessments_user_date` (`user_id`,`created_at`),

    CONSTRAINT `fk_disease_assessments_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_disease_assessments_farm_plot`
        FOREIGN KEY (`farm_plot_id`)
        REFERENCES `farm_plots` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_disease_assessments_predicted_class`
        FOREIGN KEY (`predicted_class_id`)
        REFERENCES `disease_classes` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_disease_assessments_verifier`
        FOREIGN KEY (`verified_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_disease_assessments_verified_class`
        FOREIGN KEY (`verified_class_id`)
        REFERENCES `disease_classes` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_disease_assessments_confidence`
        CHECK (`confidence` BETWEEN 0.0000 AND 1.0000),

    CONSTRAINT `chk_disease_assessments_verification_date`
        CHECK (
            `status` NOT IN ('expert_confirmed','expert_rejected')
            OR `verified_at` IS NOT NULL
        )
) ENGINE=InnoDB
COMMENT='AI-generated rice disease predictions and expert verification results';

-- ---------------------------------------------------------------------
-- 25. Management Guidance
-- ---------------------------------------------------------------------

CREATE TABLE `management_guidance` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `disease_class_id` BIGINT UNSIGNED NOT NULL,
    `language` ENUM('ceb','fil','en') NOT NULL DEFAULT 'ceb',
    `content` LONGTEXT NOT NULL,
    `source` VARCHAR(500) NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL,
    `status` ENUM('draft','published','archived')
        NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_management_guidance_class_language`
        (`disease_class_id`,`language`),

    KEY `idx_management_guidance_language` (`language`),
    KEY `idx_management_guidance_reviewed_by` (`reviewed_by`),
    KEY `idx_management_guidance_reviewed_at` (`reviewed_at`),
    KEY `idx_management_guidance_status` (`status`),

    CONSTRAINT `fk_management_guidance_disease_class`
        FOREIGN KEY (`disease_class_id`)
        REFERENCES `disease_classes` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_management_guidance_reviewer`
        FOREIGN KEY (`reviewed_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Multilingual disease management and prevention guidance';

-- =====================================================================
-- MODULE 07: KNOWLEDGE HUB AND INFORMATION MATERIALS
-- =====================================================================

-- ---------------------------------------------------------------------
-- 26. Information Categories
-- ---------------------------------------------------------------------

CREATE TABLE `info_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_info_categories_name` (`name`),
    KEY `idx_info_categories_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Categories for agricultural information and learning resources';

-- ---------------------------------------------------------------------
-- 27. Information Materials
-- ---------------------------------------------------------------------

CREATE TABLE `info_materials` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `body` LONGTEXT NOT NULL,
    `language` ENUM('ceb','fil','en') NOT NULL DEFAULT 'ceb',
    `source` VARCHAR(500) NULL,
    `cover_image_path` VARCHAR(500) NULL,
    `attachment_path` VARCHAR(500) NULL,
    `published_by` BIGINT UNSIGNED NULL,
    `status` ENUM('draft','published','archived')
        NOT NULL DEFAULT 'draft',
    `published_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,
    `deleted_at` TIMESTAMP NULL,

    KEY `idx_info_materials_category_id` (`category_id`),
    KEY `idx_info_materials_published_by` (`published_by`),
    KEY `idx_info_materials_language` (`language`),
    KEY `idx_info_materials_status` (`status`),
    KEY `idx_info_materials_published_at` (`published_at`),
    KEY `idx_info_materials_created_at` (`created_at`),
    KEY `idx_info_materials_deleted_at` (`deleted_at`),
    KEY `idx_info_materials_feed` (`status`,`language`,`published_at`),

    FULLTEXT KEY `ft_info_materials_search` (`title`,`body`),

    CONSTRAINT `fk_info_materials_category`
        FOREIGN KEY (`category_id`)
        REFERENCES `info_categories` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_info_materials_publisher`
        FOREIGN KEY (`published_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_info_materials_publication_date`
        CHECK (`status` <> 'published' OR `published_at` IS NOT NULL)
) ENGINE=InnoDB
COMMENT='Multilingual rice farming articles, guides and downloadable materials';

-- =====================================================================
-- MODULE 08: WEATHER MONITORING AND AGRICULTURAL ADVISORIES
-- =====================================================================

-- ---------------------------------------------------------------------
-- 28. Weather Snapshots
-- Municipality is the primary forecast area.
-- Barangay is an optional, more specific location.
-- ---------------------------------------------------------------------

CREATE TABLE `weather_snapshots` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `municipality_id` BIGINT UNSIGNED NOT NULL,
    `barangay_id` BIGINT UNSIGNED NULL,
    `source` VARCHAR(150) NOT NULL,
    `forecast_date` DATE NOT NULL,
    `temp_min` DECIMAL(5,2) NULL,
    `temp_max` DECIMAL(5,2) NULL,
    `rainfall_mm` DECIMAL(10,2) NULL,
    `humidity` DECIMAL(5,2) NULL,
    `wind_kph` DECIMAL(8,2) NULL,
    `raw` JSON NULL,
    `fetched_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_weather_snapshots_municipality_id` (`municipality_id`),
    KEY `idx_weather_snapshots_barangay_id` (`barangay_id`),
    KEY `idx_weather_snapshots_barangay_municipality`
        (`barangay_id`,`municipality_id`),
    KEY `idx_weather_snapshots_source` (`source`),
    KEY `idx_weather_snapshots_forecast_date` (`forecast_date`),
    KEY `idx_weather_snapshots_fetched_at` (`fetched_at`),
    KEY `idx_weather_snapshots_barangay_forecast`
        (`barangay_id`,`forecast_date`,`fetched_at`),
    KEY `idx_weather_snapshots_municipality_forecast`
        (`municipality_id`,`forecast_date`,`fetched_at`),

    CONSTRAINT `fk_weather_snapshots_municipality`
        FOREIGN KEY (`municipality_id`)
        REFERENCES `municipalities` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_weather_snapshots_barangay_municipality`
        FOREIGN KEY (`barangay_id`,`municipality_id`)
        REFERENCES `barangays` (`id`,`municipality_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_weather_snapshots_temperature`
        CHECK (
            `temp_min` IS NULL
            OR `temp_max` IS NULL
            OR `temp_min` <= `temp_max`
        ),

    CONSTRAINT `chk_weather_snapshots_rainfall`
        CHECK (`rainfall_mm` IS NULL OR `rainfall_mm` >= 0),

    CONSTRAINT `chk_weather_snapshots_humidity`
        CHECK (`humidity` IS NULL OR `humidity` BETWEEN 0 AND 100),

    CONSTRAINT `chk_weather_snapshots_wind`
        CHECK (`wind_kph` IS NULL OR `wind_kph` >= 0)
) ENGINE=InnoDB
COMMENT='Historical weather forecasts and raw weather provider responses';

-- ---------------------------------------------------------------------
-- 29. Advisories
-- ---------------------------------------------------------------------

CREATE TABLE `advisories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `body` LONGTEXT NOT NULL,
    `language` ENUM('ceb','fil','en') NOT NULL DEFAULT 'ceb',
    `severity` ENUM('info','watch','warning') NOT NULL DEFAULT 'info',
    `area_scope` ENUM(
        'national',
        'region',
        'province',
        'municipality',
        'barangay'
    ) NOT NULL DEFAULT 'national',
    `region_id` BIGINT UNSIGNED NULL,
    `province_id` BIGINT UNSIGNED NULL,
    `municipality_id` BIGINT UNSIGNED NULL,
    `barangay_id` BIGINT UNSIGNED NULL,
    `source` VARCHAR(500) NULL,
    `issued_by` BIGINT UNSIGNED NOT NULL,
    `valid_from` DATETIME NOT NULL,
    `valid_to` DATETIME NOT NULL,
    `status` ENUM('draft','published','cancelled','expired')
        NOT NULL DEFAULT 'draft',
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_advisories_region_id` (`region_id`),
    KEY `idx_advisories_province_id` (`province_id`),
    KEY `idx_advisories_municipality_id` (`municipality_id`),
    KEY `idx_advisories_barangay_id` (`barangay_id`),
    KEY `idx_advisories_issued_by` (`issued_by`),
    KEY `idx_advisories_language` (`language`),
    KEY `idx_advisories_severity` (`severity`),
    KEY `idx_advisories_area_scope` (`area_scope`),
    KEY `idx_advisories_valid_from` (`valid_from`),
    KEY `idx_advisories_valid_to` (`valid_to`),
    KEY `idx_advisories_status` (`status`),
    KEY `idx_advisories_active_period`
        (`status`,`valid_from`,`valid_to`),

    CONSTRAINT `fk_advisories_region`
        FOREIGN KEY (`region_id`)
        REFERENCES `regions` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_advisories_province`
        FOREIGN KEY (`province_id`)
        REFERENCES `provinces` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_advisories_municipality`
        FOREIGN KEY (`municipality_id`)
        REFERENCES `municipalities` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_advisories_barangay`
        FOREIGN KEY (`barangay_id`)
        REFERENCES `barangays` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_advisories_issuer`
        FOREIGN KEY (`issued_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_advisories_validity`
        CHECK (`valid_to` >= `valid_from`)
) ENGINE=InnoDB
COMMENT='Location-specific agricultural advisories and weather warnings';

-- =====================================================================
-- MODULE 09: DEPARTMENT OF AGRICULTURE ASSISTANCE
-- =====================================================================

-- ---------------------------------------------------------------------
-- 30. Assistance Programs
-- ---------------------------------------------------------------------

CREATE TABLE `assistance_programs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` LONGTEXT NOT NULL,
    `eligibility_notes` LONGTEXT NULL,
    `requirements` JSON NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NULL,
    `status` ENUM('draft','open','closed','suspended','archived')
        NOT NULL DEFAULT 'draft',
    `created_by` BIGINT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_assistance_programs_created_by` (`created_by`),
    KEY `idx_assistance_programs_name` (`name`),
    KEY `idx_assistance_programs_start_date` (`start_date`),
    KEY `idx_assistance_programs_end_date` (`end_date`),
    KEY `idx_assistance_programs_status` (`status`),
    KEY `idx_assistance_programs_availability`
        (`status`,`start_date`,`end_date`),

    CONSTRAINT `fk_assistance_programs_creator`
        FOREIGN KEY (`created_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_assistance_programs_dates`
        CHECK (`end_date` IS NULL OR `end_date` >= `start_date`)
) ENGINE=InnoDB
COMMENT='Proposed agricultural assistance programs and eligibility requirements';

-- ---------------------------------------------------------------------
-- 31. Assistance Applications
-- ---------------------------------------------------------------------

CREATE TABLE `assistance_applications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `program_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `application_no` VARCHAR(100) NOT NULL,
    `status` ENUM('submitted','under_review','approved','rejected')
        NOT NULL DEFAULT 'submitted',
    `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL,
    `remarks` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_assistance_applications_application_no`
        (`application_no`),
    UNIQUE KEY `uq_assistance_applications_program_user`
        (`program_id`,`user_id`),

    KEY `idx_assistance_applications_user_id` (`user_id`),
    KEY `idx_assistance_applications_reviewed_by` (`reviewed_by`),
    KEY `idx_assistance_applications_status` (`status`),
    KEY `idx_assistance_applications_submitted_at` (`submitted_at`),
    KEY `idx_assistance_applications_reviewed_at` (`reviewed_at`),
    KEY `idx_assistance_applications_program_status`
        (`program_id`,`status`),

    CONSTRAINT `fk_assistance_applications_program`
        FOREIGN KEY (`program_id`)
        REFERENCES `assistance_programs` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_assistance_applications_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_assistance_applications_reviewer`
        FOREIGN KEY (`reviewed_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_assistance_applications_review`
        CHECK (
            `status` NOT IN ('approved','rejected')
            OR `reviewed_at` IS NOT NULL
        )
) ENGINE=InnoDB
COMMENT='Farmer assistance applications and administrative review decisions';

-- ---------------------------------------------------------------------
-- 32. Application Documents
-- ---------------------------------------------------------------------

CREATE TABLE `application_documents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `assistance_application_id` BIGINT UNSIGNED NOT NULL,
    `document_type` VARCHAR(150) NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `mime_type` VARCHAR(150) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL,
    `uploaded_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_application_documents_application_id`
        (`assistance_application_id`),
    KEY `idx_application_documents_uploaded_by` (`uploaded_by`),
    KEY `idx_application_documents_document_type` (`document_type`),
    KEY `idx_application_documents_created_at` (`created_at`),

    CONSTRAINT `fk_application_documents_application`
        FOREIGN KEY (`assistance_application_id`)
        REFERENCES `assistance_applications` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_application_documents_uploader`
        FOREIGN KEY (`uploaded_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_application_documents_file_size`
        CHECK (`file_size_bytes` > 0)
) ENGINE=InnoDB
COMMENT='Private supporting documents submitted for assistance applications';

-- ---------------------------------------------------------------------
-- 33. Announcements
-- NULL association_id represents a platform-wide announcement.
-- RESTRICT preserves the original intended audience.
-- ---------------------------------------------------------------------

CREATE TABLE `announcements` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `association_id` BIGINT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `body` LONGTEXT NOT NULL,
    `language` ENUM('ceb','fil','en') NOT NULL DEFAULT 'ceb',
    `posted_by` BIGINT UNSIGNED NOT NULL,
    `status` ENUM('draft','published','archived')
        NOT NULL DEFAULT 'draft',
    `published_at` TIMESTAMP NULL,
    `expires_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_announcements_association_id` (`association_id`),
    KEY `idx_announcements_posted_by` (`posted_by`),
    KEY `idx_announcements_language` (`language`),
    KEY `idx_announcements_status` (`status`),
    KEY `idx_announcements_published_at` (`published_at`),
    KEY `idx_announcements_expires_at` (`expires_at`),
    KEY `idx_announcements_association_feed`
        (`association_id`,`status`,`published_at`),

    CONSTRAINT `fk_announcements_association`
        FOREIGN KEY (`association_id`)
        REFERENCES `associations` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_announcements_poster`
        FOREIGN KEY (`posted_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_announcements_publication`
        CHECK (`status` <> 'published' OR `published_at` IS NOT NULL),

    CONSTRAINT `chk_announcements_expiration`
        CHECK (
            `expires_at` IS NULL
            OR `published_at` IS NULL
            OR `expires_at` >= `published_at`
        )
) ENGINE=InnoDB
COMMENT='Platform-wide and association-specific announcements';

-- =====================================================================
-- MODULE 10: DIGITAL TWIN AND YIELD FORECASTING
-- =====================================================================

-- ---------------------------------------------------------------------
-- 34. Yield Forecasts
-- ---------------------------------------------------------------------

CREATE TABLE `yield_forecasts` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `method` ENUM('baseline_calc','ml_model') NOT NULL,
    `model_version` VARCHAR(100) NULL,
    `estimated_yield_kg` DECIMAL(12,2) NOT NULL,
    `low_kg` DECIMAL(12,2) NULL,
    `high_kg` DECIMAL(12,2) NULL,
    `estimated_cost` DECIMAL(12,2) NOT NULL,
    `estimated_revenue` DECIMAL(12,2) NOT NULL,
    `estimated_profit` DECIMAL(12,2) NOT NULL,
    `assumptions` JSON NOT NULL,
    `recommendations` JSON NULL,
    `generated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_yield_forecasts_crop_season_id` (`crop_season_id`),
    KEY `idx_yield_forecasts_method` (`method`),
    KEY `idx_yield_forecasts_model_version` (`model_version`),
    KEY `idx_yield_forecasts_generated_at` (`generated_at`),
    KEY `idx_yield_forecasts_season_generated`
        (`crop_season_id`,`generated_at`),

    CONSTRAINT `fk_yield_forecasts_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_yield_forecasts_yield`
        CHECK (`estimated_yield_kg` >= 0),

    CONSTRAINT `chk_yield_forecasts_low`
        CHECK (
            `low_kg` IS NULL
            OR (`low_kg` >= 0 AND `low_kg` <= `estimated_yield_kg`)
        ),

    CONSTRAINT `chk_yield_forecasts_high`
        CHECK (
            `high_kg` IS NULL
            OR `high_kg` >= `estimated_yield_kg`
        ),

    CONSTRAINT `chk_yield_forecasts_cost`
        CHECK (`estimated_cost` >= 0),

    CONSTRAINT `chk_yield_forecasts_revenue`
        CHECK (`estimated_revenue` >= 0),

    CONSTRAINT `chk_yield_forecasts_profit`
        CHECK (
            `estimated_profit` = `estimated_revenue` - `estimated_cost`
        )
) ENGINE=InnoDB
COMMENT='Historical rice yield, revenue, cost and profitability forecasts';

-- ---------------------------------------------------------------------
-- 35. Forecast Scenarios
-- input_price is the assumed total input cost in PHP.
-- selling_price is the assumed price in PHP per kilogram.
-- yield_assumption is the assumed harvest weight in kilograms.
-- ---------------------------------------------------------------------

CREATE TABLE `forecast_scenarios` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `yield_forecast_id` BIGINT UNSIGNED NOT NULL,
    `label` VARCHAR(150) NOT NULL,
    `input_price` DECIMAL(12,2) NOT NULL,
    `selling_price` DECIMAL(12,2) NOT NULL,
    `yield_assumption` DECIMAL(12,2) NOT NULL,
    `result_profit` DECIMAL(12,2) NOT NULL,
    `assumptions` JSON NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_forecast_scenarios_forecast_label`
        (`yield_forecast_id`,`label`),

    KEY `idx_forecast_scenarios_created_at` (`created_at`),

    CONSTRAINT `fk_forecast_scenarios_yield_forecast`
        FOREIGN KEY (`yield_forecast_id`)
        REFERENCES `yield_forecasts` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_forecast_scenarios_input_price`
        CHECK (`input_price` >= 0),

    CONSTRAINT `chk_forecast_scenarios_selling_price`
        CHECK (`selling_price` >= 0),

    CONSTRAINT `chk_forecast_scenarios_yield`
        CHECK (`yield_assumption` >= 0)
) ENGINE=InnoDB
COMMENT='Alternative Digital Twin yield and financial simulation scenarios';

-- =====================================================================
-- MODULE 11: FARM INCOME, LOSS AND DAMAGE REPORTING
-- =====================================================================

-- ---------------------------------------------------------------------
-- 36. Income and Loss Reports
-- ---------------------------------------------------------------------

CREATE TABLE `income_loss_reports` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `crop_season_id` BIGINT UNSIGNED NOT NULL,
    `report_type` ENUM('income','loss','damage') NOT NULL,
    `cause` ENUM('typhoon','flood','drought','pest','disease','other') NULL,
    `report_date` DATE NOT NULL,
    `affected_area_ha` DECIMAL(10,4) NULL,
    `total_revenue` DECIMAL(12,2) NULL,
    `total_expenses` DECIMAL(12,2) NULL,
    `net_income` DECIMAL(12,2) NULL,
    `estimated_loss_amount` DECIMAL(12,2) NULL,
    `description` LONGTEXT NULL,
    `status` ENUM('draft','submitted','reviewed')
        NOT NULL DEFAULT 'draft',
    `shared_with_da` BOOLEAN NOT NULL DEFAULT FALSE,
    `shared_at` TIMESTAMP NULL,
    `submitted_at` TIMESTAMP NULL,
    `reviewed_by` BIGINT UNSIGNED NULL,
    `reviewed_at` TIMESTAMP NULL,
    `review_remarks` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_income_loss_reports_user_id` (`user_id`),
    KEY `idx_income_loss_reports_crop_season_id` (`crop_season_id`),
    KEY `idx_income_loss_reports_reviewed_by` (`reviewed_by`),
    KEY `idx_income_loss_reports_report_type` (`report_type`),
    KEY `idx_income_loss_reports_cause` (`cause`),
    KEY `idx_income_loss_reports_report_date` (`report_date`),
    KEY `idx_income_loss_reports_status` (`status`),
    KEY `idx_income_loss_reports_shared_with_da` (`shared_with_da`),
    KEY `idx_income_loss_reports_shared_at` (`shared_at`),
    KEY `idx_income_loss_reports_submitted_at` (`submitted_at`),
    KEY `idx_income_loss_reports_reviewed_at` (`reviewed_at`),
    KEY `idx_income_loss_reports_da_queue`
        (`shared_with_da`,`status`,`submitted_at`),

    CONSTRAINT `fk_income_loss_reports_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_income_loss_reports_crop_season`
        FOREIGN KEY (`crop_season_id`)
        REFERENCES `crop_seasons` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_income_loss_reports_reviewer`
        FOREIGN KEY (`reviewed_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_income_loss_reports_area`
        CHECK (`affected_area_ha` IS NULL OR `affected_area_ha` >= 0),

    CONSTRAINT `chk_income_loss_reports_revenue`
        CHECK (`total_revenue` IS NULL OR `total_revenue` >= 0),

    CONSTRAINT `chk_income_loss_reports_expenses`
        CHECK (`total_expenses` IS NULL OR `total_expenses` >= 0),

    CONSTRAINT `chk_income_loss_reports_loss`
        CHECK (
            `estimated_loss_amount` IS NULL
            OR `estimated_loss_amount` >= 0
        ),

    CONSTRAINT `chk_income_loss_reports_net_income`
        CHECK (
            `net_income` IS NULL
            OR `total_revenue` IS NULL
            OR `total_expenses` IS NULL
            OR `net_income` = `total_revenue` - `total_expenses`
        ),

    CONSTRAINT `chk_income_loss_reports_sharing_flag`
        CHECK (`shared_with_da` IN (0,1)),

    CONSTRAINT `chk_income_loss_reports_sharing_date`
        CHECK (`shared_with_da` = FALSE OR `shared_at` IS NOT NULL),

    CONSTRAINT `chk_income_loss_reports_submission`
        CHECK (`status` = 'draft' OR `submitted_at` IS NOT NULL),

    CONSTRAINT `chk_income_loss_reports_review`
        CHECK (`status` <> 'reviewed' OR `reviewed_at` IS NOT NULL)
) ENGINE=InnoDB
COMMENT='Farmer income, loss and damage reports with optional DA sharing';

-- ---------------------------------------------------------------------
-- 37. Report Attachments
-- ---------------------------------------------------------------------

CREATE TABLE `report_attachments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `income_loss_report_id` BIGINT UNSIGNED NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(500) NOT NULL,
    `mime_type` VARCHAR(150) NOT NULL,
    `file_size_bytes` BIGINT UNSIGNED NOT NULL,
    `description` VARCHAR(500) NULL,
    `uploaded_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_report_attachments_report_id` (`income_loss_report_id`),
    KEY `idx_report_attachments_uploaded_by` (`uploaded_by`),
    KEY `idx_report_attachments_created_at` (`created_at`),

    CONSTRAINT `fk_report_attachments_report`
        FOREIGN KEY (`income_loss_report_id`)
        REFERENCES `income_loss_reports` (`id`)
        ON DELETE CASCADE
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_report_attachments_uploader`
        FOREIGN KEY (`uploaded_by`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_report_attachments_file_size`
        CHECK (`file_size_bytes` > 0)
) ENGINE=InnoDB
COMMENT='Private photographs and supporting documents for farmer reports';

-- =====================================================================
-- MODULE 12: DIGITAL TWIN SUBSCRIPTIONS AND BILLING
-- =====================================================================

-- ---------------------------------------------------------------------
-- 38. Subscription Plans
-- The proposed starting rate is PHP 99.00 per enrolled hectare.
-- The seasonal billing period remains configurable.
-- ---------------------------------------------------------------------

CREATE TABLE `subscription_plans` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `price_per_ha` DECIMAL(10,2) NOT NULL DEFAULT 99.00,
    `billing_period` ENUM('season','year','month')
        NOT NULL DEFAULT 'season',
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_subscription_plans_name_period`
        (`name`,`billing_period`),

    KEY `idx_subscription_plans_billing_period` (`billing_period`),
    KEY `idx_subscription_plans_is_active` (`is_active`),

    CONSTRAINT `chk_subscription_plans_price`
        CHECK (`price_per_ha` >= 0)
) ENGINE=InnoDB
COMMENT='Configurable Digital Twin subscription plans and hectare-based pricing';

-- ---------------------------------------------------------------------
-- 39. Subscriptions
-- Pricing and billing periods are retained as historical snapshots.
-- ---------------------------------------------------------------------

CREATE TABLE `subscriptions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `association_id` BIGINT UNSIGNED NOT NULL,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `enrolled_ha` DECIMAL(10,4) NOT NULL,
    `price_per_ha` DECIMAL(10,2) NOT NULL DEFAULT 99.00,
    `billing_period` ENUM('season','year','month') NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `status` ENUM(
        'pending',
        'active',
        'expired',
        'cancelled',
        'suspended'
    ) NOT NULL DEFAULT 'pending',
    `activated_at` TIMESTAMP NULL,
    `cancelled_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_subscriptions_association_id` (`association_id`),
    KEY `idx_subscriptions_plan_id` (`plan_id`),
    KEY `idx_subscriptions_billing_period` (`billing_period`),
    KEY `idx_subscriptions_start_date` (`start_date`),
    KEY `idx_subscriptions_end_date` (`end_date`),
    KEY `idx_subscriptions_status` (`status`),
    KEY `idx_subscriptions_activated_at` (`activated_at`),
    KEY `idx_subscriptions_cancelled_at` (`cancelled_at`),
    KEY `idx_subscriptions_association_status`
        (`association_id`,`status`,`end_date`),

    CONSTRAINT `fk_subscriptions_association`
        FOREIGN KEY (`association_id`)
        REFERENCES `associations` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_subscriptions_plan`
        FOREIGN KEY (`plan_id`)
        REFERENCES `subscription_plans` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_subscriptions_enrolled_area`
        CHECK (`enrolled_ha` > 0),

    CONSTRAINT `chk_subscriptions_price`
        CHECK (`price_per_ha` >= 0),

    CONSTRAINT `chk_subscriptions_dates`
        CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB
COMMENT='Association subscriptions with enrolled hectares and historical pricing';

-- ---------------------------------------------------------------------
-- 40. Subscription Plots
-- ---------------------------------------------------------------------

CREATE TABLE `subscription_plots` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `subscription_id` BIGINT UNSIGNED NOT NULL,
    `farm_plot_id` BIGINT UNSIGNED NOT NULL,
    `enrolled_area_ha` DECIMAL(10,4) NOT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_subscription_plots_pair`
        (`subscription_id`,`farm_plot_id`),

    KEY `idx_subscription_plots_farm_plot_id` (`farm_plot_id`),
    KEY `idx_subscription_plots_created_at` (`created_at`),

    CONSTRAINT `fk_subscription_plots_subscription`
        FOREIGN KEY (`subscription_id`)
        REFERENCES `subscriptions` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_subscription_plots_farm_plot`
        FOREIGN KEY (`farm_plot_id`)
        REFERENCES `farm_plots` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_subscription_plots_area`
        CHECK (`enrolled_area_ha` > 0)
) ENGINE=InnoDB
COMMENT='Mapped rice plots enrolled in Digital Twin subscriptions';

-- ---------------------------------------------------------------------
-- 41. Invoices
-- ---------------------------------------------------------------------

CREATE TABLE `invoices` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `subscription_id` BIGINT UNSIGNED NOT NULL,
    `invoice_no` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `issue_date` DATE NOT NULL,
    `due_date` DATE NOT NULL,
    `status` ENUM(
        'draft',
        'unpaid',
        'partially_paid',
        'paid',
        'overdue',
        'void'
    ) NOT NULL DEFAULT 'unpaid',
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_invoices_invoice_no` (`invoice_no`),

    KEY `idx_invoices_subscription_id` (`subscription_id`),
    KEY `idx_invoices_issue_date` (`issue_date`),
    KEY `idx_invoices_due_date` (`due_date`),
    KEY `idx_invoices_status` (`status`),
    KEY `idx_invoices_status_due_date` (`status`,`due_date`),

    CONSTRAINT `fk_invoices_subscription`
        FOREIGN KEY (`subscription_id`)
        REFERENCES `subscriptions` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_invoices_amount`
        CHECK (`amount` >= 0),

    CONSTRAINT `chk_invoices_dates`
        CHECK (`due_date` >= `issue_date`)
) ENGINE=InnoDB
COMMENT='Digital Twin subscription invoices and outstanding obligations';

-- ---------------------------------------------------------------------
-- 42. Payments
-- ---------------------------------------------------------------------

CREATE TABLE `payments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `method` ENUM('cash','bank_transfer','gcash','maya','other') NOT NULL,
    `reference_no` VARCHAR(150) NULL,
    `paid_at` DATETIME NOT NULL,
    `status` ENUM('pending','confirmed','failed','refunded')
        NOT NULL DEFAULT 'pending',
    `proof_path` VARCHAR(500) NULL,
    `verified_by` BIGINT UNSIGNED NULL,
    `verified_at` TIMESTAMP NULL,
    `remarks` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_payments_method_reference`
        (`method`,`reference_no`),

    KEY `idx_payments_invoice_id` (`invoice_id`),
    KEY `idx_payments_reference_no` (`reference_no`),
    KEY `idx_payments_paid_at` (`paid_at`),
    KEY `idx_payments_status` (`status`),
    KEY `idx_payments_verified_by` (`verified_by`),
    KEY `idx_payments_verified_at` (`verified_at`),
    KEY `idx_payments_invoice_status` (`invoice_id`,`status`),

    CONSTRAINT `fk_payments_invoice`
        FOREIGN KEY (`invoice_id`)
        REFERENCES `invoices` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_payments_verifier`
        FOREIGN KEY (`verified_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_payments_amount`
        CHECK (`amount` > 0)
) ENGINE=InnoDB
COMMENT='Subscription payments, transaction references and verification records';

-- =====================================================================
-- MODULE 13: DATA PRIVACY, CONSENT AND AUDIT MANAGEMENT
-- =====================================================================

-- ---------------------------------------------------------------------
-- 43. Consent Types
-- ---------------------------------------------------------------------

CREATE TABLE `consent_types` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `code` VARCHAR(100) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_consent_types_code` (`code`),
    KEY `idx_consent_types_is_active` (`is_active`)
) ENGINE=InnoDB
COMMENT='Configurable purposes for personal and agricultural data consent';

-- ---------------------------------------------------------------------
-- 44. Consents
-- ---------------------------------------------------------------------

CREATE TABLE `consents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `consent_type_id` BIGINT UNSIGNED NOT NULL,
    `version` VARCHAR(50) NOT NULL,
    `granted` BOOLEAN NOT NULL DEFAULT FALSE,
    `granted_at` TIMESTAMP NULL,
    `revoked_at` TIMESTAMP NULL,
    `notice_text` LONGTEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_consents_id_user` (`id`,`user_id`),

    KEY `idx_consents_user_id` (`user_id`),
    KEY `idx_consents_consent_type_id` (`consent_type_id`),
    KEY `idx_consents_version` (`version`),
    KEY `idx_consents_granted` (`granted`),
    KEY `idx_consents_granted_at` (`granted_at`),
    KEY `idx_consents_revoked_at` (`revoked_at`),
    KEY `idx_consents_created_at` (`created_at`),
    KEY `idx_consents_user_type_version`
        (`user_id`,`consent_type_id`,`version`,`created_at`),

    CONSTRAINT `fk_consents_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_consents_type`
        FOREIGN KEY (`consent_type_id`)
        REFERENCES `consent_types` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_consents_granted`
        CHECK (`granted` IN (0,1)),

    CONSTRAINT `chk_consents_grant_date`
        CHECK (
            `granted` = FALSE
            OR (
                `granted_at` IS NOT NULL
                AND `revoked_at` IS NULL
            )
        ),

    CONSTRAINT `chk_consents_revocation`
        CHECK (
            `revoked_at` IS NULL
            OR (
                `granted` = FALSE
                AND `granted_at` IS NOT NULL
                AND `revoked_at` >= `granted_at`
            )
        )
) ENGINE=InnoDB
COMMENT='Versioned consent decisions and user withdrawal history';

-- ---------------------------------------------------------------------
-- 45. Data Sharing Requests
-- ---------------------------------------------------------------------

CREATE TABLE `data_sharing_requests` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `requested_by` BIGINT UNSIGNED NOT NULL,
    `association_id` BIGINT UNSIGNED NULL,
    `consent_id` BIGINT UNSIGNED NULL,
    `purpose` TEXT NOT NULL,
    `requested_data` JSON NOT NULL,
    `recipient` VARCHAR(255) NOT NULL,
    `status` ENUM(
        'pending',
        'approved',
        'rejected',
        'revoked',
        'expired',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',
    `requested_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `responded_at` TIMESTAMP NULL,
    `expires_at` TIMESTAMP NULL,
    `revoked_at` TIMESTAMP NULL,
    `remarks` TEXT NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    KEY `idx_data_sharing_requests_user_id` (`user_id`),
    KEY `idx_data_sharing_requests_requested_by` (`requested_by`),
    KEY `idx_data_sharing_requests_association_id` (`association_id`),
    KEY `idx_data_sharing_requests_consent_id` (`consent_id`),
    KEY `idx_data_sharing_requests_consent_user`
        (`consent_id`,`user_id`),
    KEY `idx_data_sharing_requests_status` (`status`),
    KEY `idx_data_sharing_requests_requested_at` (`requested_at`),
    KEY `idx_data_sharing_requests_responded_at` (`responded_at`),
    KEY `idx_data_sharing_requests_expires_at` (`expires_at`),
    KEY `idx_data_sharing_requests_revoked_at` (`revoked_at`),
    KEY `idx_data_sharing_requests_user_status` (`user_id`,`status`),

    CONSTRAINT `fk_data_sharing_requests_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_data_sharing_requests_requester`
        FOREIGN KEY (`requested_by`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_data_sharing_requests_association`
        FOREIGN KEY (`association_id`)
        REFERENCES `associations` (`id`)
        ON DELETE SET NULL
        ON UPDATE RESTRICT,

    CONSTRAINT `fk_data_sharing_requests_consent_user`
        FOREIGN KEY (`consent_id`,`user_id`)
        REFERENCES `consents` (`id`,`user_id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT,

    CONSTRAINT `chk_data_sharing_requests_response`
        CHECK (
            `status` NOT IN ('approved','rejected')
            OR `responded_at` IS NOT NULL
        ),

    CONSTRAINT `chk_data_sharing_requests_expiry`
        CHECK (`expires_at` IS NULL OR `expires_at` > `requested_at`),

    CONSTRAINT `chk_data_sharing_requests_revocation`
        CHECK (`status` <> 'revoked' OR `revoked_at` IS NOT NULL)
) ENGINE=InnoDB
COMMENT='Requests and decisions for authorized agricultural data sharing';

-- ---------------------------------------------------------------------
-- 46. Audit Logs
-- Append-only records with created_at as the only timestamp.
-- ---------------------------------------------------------------------

CREATE TABLE `audit_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NULL,
    `action` VARCHAR(150) NOT NULL,
    `auditable_type` VARCHAR(255) NOT NULL,
    `auditable_id` BIGINT UNSIGNED NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY `idx_audit_logs_user_id` (`user_id`),
    KEY `idx_audit_logs_action` (`action`),
    KEY `idx_audit_logs_auditable` (`auditable_type`,`auditable_id`),
    KEY `idx_audit_logs_auditable_id` (`auditable_id`),
    KEY `idx_audit_logs_created_at` (`created_at`),
    KEY `idx_audit_logs_user_date` (`user_id`,`created_at`),

    CONSTRAINT `fk_audit_logs_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE RESTRICT
        ON UPDATE RESTRICT
) ENGINE=InnoDB
COMMENT='Append-only audit trail of important platform and data access events';

-- ---------------------------------------------------------------------
-- 47. Notifications
-- A custom Laravel notification model or channel must use
-- notification_uuid alongside the required numeric primary key.
-- ---------------------------------------------------------------------

CREATE TABLE `notifications` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `notification_uuid` CHAR(36)
        CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `type` VARCHAR(255) NOT NULL,
    `notifiable_type` VARCHAR(255) NOT NULL,
    `notifiable_id` BIGINT UNSIGNED NOT NULL,
    `data` JSON NOT NULL,
    `read_at` TIMESTAMP NULL,
    `created_at` TIMESTAMP NULL,
    `updated_at` TIMESTAMP NULL,

    UNIQUE KEY `uq_notifications_uuid` (`notification_uuid`),

    KEY `idx_notifications_notifiable`
        (`notifiable_type`,`notifiable_id`),
    KEY `idx_notifications_notifiable_id` (`notifiable_id`),
    KEY `idx_notifications_type` (`type`),
    KEY `idx_notifications_read_at` (`read_at`),
    KEY `idx_notifications_created_at` (`created_at`),
    KEY `idx_notifications_inbox`
        (`notifiable_type`,`notifiable_id`,`read_at`,`created_at`)
) ENGINE=InnoDB
COMMENT='In-application notifications and individual read status';

-- =====================================================================
-- MODULE 14: DATABASE INTEGRITY TRIGGERS
-- =====================================================================

-- Prevent modification of existing audit records.

CREATE TRIGGER `trg_audit_logs_prevent_update`
BEFORE UPDATE ON `audit_logs`
FOR EACH ROW
SIGNAL SQLSTATE '45000'
SET MESSAGE_TEXT = 'Audit log records cannot be updated';

-- Prevent deletion of existing audit records.

CREATE TRIGGER `trg_audit_logs_prevent_delete`
BEFORE DELETE ON `audit_logs`
FOR EACH ROW
SIGNAL SQLSTATE '45000'
SET MESSAGE_TEXT = 'Audit log records cannot be deleted';

-- =====================================================================
-- APPLICATION INTEGRATION NOTES
-- =====================================================================

-- Use Laravel policies and middleware for role-based authorization.
-- Preserve role identifiers 1, 2 and 3 used by generated role columns.
-- Validate active membership before assigning an association to a farm.
-- Validate plot ownership before accepting agricultural records.
-- Validate polygon geometry and calculate its geographic area.
-- Match advisory area_scope with the corresponding location.
-- Validate expert and DA permissions before administrative actions.
-- Record input purchases in the expense ledger within one transaction.
-- Avoid counting input costs twice in production expense calculations.
-- Calculate actual revenue using sold_kg multiplied by selling_price_per_kg.
-- Reconcile enrolled hectares with subscription plot area snapshots.
-- Prevent overlapping subscriptions for the same enrolled plot.
-- Calculate invoice amounts using ROUND(enrolled_ha * price_per_ha, 2).
-- Reconcile confirmed payments against invoices using transactions.
-- Validate data-sharing permissions, purpose and consent withdrawal.
-- Keep private document uploads outside publicly accessible directories.
-- Exclude passwords, access tokens and secrets from audit JSON values.
-- Apply appropriate retention, privacy and access-control measures.
-- This schema supports privacy controls but cannot independently
-- establish compliance with the Philippine Data Privacy Act.
-- Import verified PSGC and rice variety reference data separately.

-- =====================================================================
-- MODULE 15: INITIAL SEED DATA
-- =====================================================================

START TRANSACTION;

-- ---------------------------------------------------------------------
-- 15.1. User Roles
-- ---------------------------------------------------------------------

INSERT INTO `roles`
(
    `id`,
    `name`,
    `display_name`,
    `description`,
    `created_at`,
    `updated_at`
)
VALUES
(
    1,
    'farmer',
    'Farmer',
    'Manages personal rice farms, crop records, assessments and reports.',
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    2,
    'association_president',
    'Association President',
    'Manages one rice farmer association and its authorized member services.',
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    3,
    'da_admin',
    'DA Administrator',
    'Manages authorized agricultural services, information and assistance programs.',
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 15.2. Rice Disease Classes
-- Localized labels are initial interface translations.
-- ---------------------------------------------------------------------

INSERT INTO `disease_classes`
(
    `id`,
    `code`,
    `name_en`,
    `name_fil`,
    `name_ceb`,
    `is_healthy`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    1,
    'bacterial_leaf_blight',
    'Bacterial Leaf Blight',
    'Pagkalanta ng Dahon dahil sa Bakterya',
    'Pagkalaya sa Dahon Tungod sa Bakterya',
    FALSE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    2,
    'rice_blast',
    'Rice Blast',
    'Blast ng Palay',
    'Blast sa Humay',
    FALSE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    3,
    'brown_spot',
    'Brown Spot',
    'Kayumangging Batik sa Dahon',
    'Kapehon nga Mantsa sa Dahon',
    FALSE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    4,
    'tungro',
    'Tungro',
    'Tungro ng Palay',
    'Tungro sa Humay',
    FALSE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    5,
    'sheath_blight',
    'Sheath Blight',
    'Pagkasira ng Balot ng Dahon',
    'Pagkadaot sa Sakoban sa Dahon',
    FALSE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
),
(
    6,
    'healthy',
    'Healthy',
    'Malusog na Palay',
    'Himsog nga Humay',
    TRUE,
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 15.3. Expense Categories
-- ---------------------------------------------------------------------

INSERT INTO `expense_categories`
(
    `id`,
    `name`,
    `description`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    1,
    'Seeds',
    'Purchase of rice seeds and planting materials.',
    TRUE,
    NOW(),
    NOW()
),
(
    2,
    'Fertilizer',
    'Purchase of organic and inorganic fertilizers.',
    TRUE,
    NOW(),
    NOW()
),
(
    3,
    'Pesticide',
    'Purchase of pesticides and crop protection products.',
    TRUE,
    NOW(),
    NOW()
),
(
    4,
    'Labor',
    'Payments for agricultural workers and farm labor.',
    TRUE,
    NOW(),
    NOW()
),
(
    5,
    'Land Preparation',
    'Plowing, harrowing, leveling and related preparation costs.',
    TRUE,
    NOW(),
    NOW()
),
(
    6,
    'Irrigation',
    'Water supply, pumping and irrigation-related expenses.',
    TRUE,
    NOW(),
    NOW()
),
(
    7,
    'Harvesting',
    'Harvesting, threshing and agricultural machinery charges.',
    TRUE,
    NOW(),
    NOW()
),
(
    8,
    'Hauling',
    'Transportation of harvested rice and agricultural materials.',
    TRUE,
    NOW(),
    NOW()
),
(
    9,
    'Other',
    'Other documented rice production expenses.',
    TRUE,
    NOW(),
    NOW()
);

-- ---------------------------------------------------------------------
-- 15.4. Farm Activity Types
-- ---------------------------------------------------------------------

INSERT INTO `activity_types`
(
    `name`,
    `description`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    'Land Preparation',
    'Preparation of agricultural fields.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Seed Preparation',
    'Preparation of rice seeds and seedlings.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Planting',
    'Rice planting and crop establishment.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Irrigation',
    'Water supply and field water management.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Fertilization',
    'Application of crop nutrients.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Weed Management',
    'Monitoring and management of agricultural weeds.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Pest Management',
    'Monitoring and management of agricultural pests.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Disease Monitoring',
    'Observation and documentation of possible rice diseases.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Harvesting',
    'Collection of mature rice crops.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Post-Harvest',
    'Drying, storage and post-harvest handling.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Other',
    'Other recorded rice farming activities.',
    TRUE,
    NOW(),
    NOW()
);

-- ---------------------------------------------------------------------
-- 15.5. Information Categories
-- ---------------------------------------------------------------------

INSERT INTO `info_categories`
(
    `name`,
    `description`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    'Rice Production',
    'Rice production and cultivation resources.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Rice Diseases',
    'Rice disease identification and management resources.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Pest Management',
    'Agricultural pest monitoring and management resources.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Soil and Fertilizer',
    'Soil health and nutrient management information.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Irrigation',
    'Agricultural water management resources.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Weather and Climate',
    'Weather preparedness and climate information.',
    TRUE,
    NOW(),
    NOW()
),
(
    'DA Assistance',
    'Information about agricultural assistance programs.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Farm Management',
    'Farm planning and agricultural record-keeping resources.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Post-Harvest',
    'Rice drying, handling and storage information.',
    TRUE,
    NOW(),
    NOW()
),
(
    'Other',
    'Other agricultural information and learning materials.',
    TRUE,
    NOW(),
    NOW()
);

-- ---------------------------------------------------------------------
-- 15.6. Digital Twin Subscription Plan
-- Proposed rate: PHP 99.00 per enrolled hectare.
-- Billing period: Season, subject to final business approval.
-- ---------------------------------------------------------------------

INSERT INTO `subscription_plans`
(
    `id`,
    `name`,
    `description`,
    `price_per_ha`,
    `billing_period`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    1,
    'PalAI Digital Twin',
    'Association-based access to enrolled farm plot monitoring, yield forecasting and income simulations. Seasonal billing is provisional.',
    99.00,
    'season',
    TRUE,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 15.7. Consent Types
-- No individual consent is granted automatically.
-- ---------------------------------------------------------------------

INSERT INTO `consent_types`
(
    `code`,
    `name`,
    `description`,
    `is_active`,
    `created_at`,
    `updated_at`
)
VALUES
(
    'personal_data_processing',
    'Personal Data Processing',
    'Processing personal information for disclosed platform purposes.',
    TRUE,
    NOW(),
    NOW()
),
(
    'farm_location_processing',
    'Farm Location Processing',
    'Collection and processing of mapped farm boundaries and locations.',
    TRUE,
    NOW(),
    NOW()
),
(
    'disease_image_processing',
    'Disease Image Processing',
    'Processing submitted rice images for disease assessment.',
    TRUE,
    NOW(),
    NOW()
),
(
    'association_data_sharing',
    'Association Data Sharing',
    'Sharing authorized farmer information with the designated association.',
    TRUE,
    NOW(),
    NOW()
),
(
    'da_data_sharing',
    'DA Data Sharing',
    'Sharing authorized agricultural records with the Department of Agriculture.',
    TRUE,
    NOW(),
    NOW()
),
(
    'research_and_model_training',
    'Research and Model Training',
    'Optional use of authorized agricultural data for research and model development.',
    TRUE,
    NOW(),
    NOW()
),
(
    'digital_twin_processing',
    'Digital Twin Processing',
    'Processing farm records for yield forecasting and income simulations.',
    TRUE,
    NOW(),
    NOW()
);

-- ---------------------------------------------------------------------
-- 15.8. Demo DA Administrator Account
-- DEMONSTRATION ACCOUNT ONLY.
-- The account is intentionally inactive.
-- The bcrypt value is a placeholder and must be replaced.
-- Generate a new password hash through Laravel Hash::make().
-- Remove this demo account before production deployment.
-- ---------------------------------------------------------------------

INSERT INTO `users`
(
    `role_id`,
    `name`,
    `email`,
    `email_verified_at`,
    `phone`,
    `password`,
    `preferred_language`,
    `status`,
    `remember_token`,
    `created_at`,
    `updated_at`
)
VALUES
(
    3,
    'DEMO DA Administrator',
    'demo.da.admin@palai.test',
    NULL,
    NULL,
    '$2y$12$.....................................................',
    'en',
    'inactive',
    NULL,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
);

COMMIT;

-- =====================================================================
-- END OF palai_db.sql
-- =====================================================================

SET FOREIGN_KEY_CHECKS=1;

-- TOTAL NUMBER OF TABLES: 47