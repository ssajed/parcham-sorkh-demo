-- Run once on the existing database after taking a full backup.
ALTER TABLE accompaniment_requests
    ADD COLUMN closed_at DATETIME NULL AFTER notes;

ALTER TABLE accompaniment_reviews
    ADD COLUMN good_manner TINYINT(1) NOT NULL DEFAULT 0 AFTER comment,
    ADD COLUMN clean_vehicle TINYINT(1) NOT NULL DEFAULT 0 AFTER good_manner,
    ADD COLUMN punctual TINYINT(1) NOT NULL DEFAULT 0 AFTER clean_vehicle,
    ADD COLUMN trustworthy TINYINT(1) NOT NULL DEFAULT 0 AFTER punctual,
    ADD COLUMN kind_companion TINYINT(1) NOT NULL DEFAULT 0 AFTER trustworthy,
    ADD COLUMN comfortable_temperature TINYINT(1) NOT NULL DEFAULT 0 AFTER kind_companion;
