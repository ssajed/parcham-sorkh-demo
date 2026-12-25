-- Safe, repeatable migration for the six driver-review attributes.
-- Take a full database backup before running this file on production.
-- MariaDB 10.6 supports ADD COLUMN IF NOT EXISTS.
ALTER TABLE accompaniment_reviews
    ADD COLUMN IF NOT EXISTS good_manner TINYINT(1) NOT NULL DEFAULT 0 AFTER comment,
    ADD COLUMN IF NOT EXISTS clean_vehicle TINYINT(1) NOT NULL DEFAULT 0 AFTER good_manner,
    ADD COLUMN IF NOT EXISTS punctual TINYINT(1) NOT NULL DEFAULT 0 AFTER clean_vehicle,
    ADD COLUMN IF NOT EXISTS trustworthy TINYINT(1) NOT NULL DEFAULT 0 AFTER punctual,
    ADD COLUMN IF NOT EXISTS kind_companion TINYINT(1) NOT NULL DEFAULT 0 AFTER trustworthy,
    ADD COLUMN IF NOT EXISTS comfortable_temperature TINYINT(1) NOT NULL DEFAULT 0 AFTER kind_companion;
