-- Add five independent review attributes for passenger medals.
-- Take a full database backup before running on production.
-- MariaDB 10.6 supports ADD COLUMN IF NOT EXISTS.
ALTER TABLE accompaniment_reviews
    ADD COLUMN IF NOT EXISTS passenger_punctual TINYINT(1) NOT NULL DEFAULT 0 AFTER comfortable_temperature,
    ADD COLUMN IF NOT EXISTS passenger_respectful TINYINT(1) NOT NULL DEFAULT 0 AFTER passenger_punctual,
    ADD COLUMN IF NOT EXISTS passenger_responsive TINYINT(1) NOT NULL DEFAULT 0 AFTER passenger_respectful,
    ADD COLUMN IF NOT EXISTS passenger_accurate_request TINYINT(1) NOT NULL DEFAULT 0 AFTER passenger_responsive,
    ADD COLUMN IF NOT EXISTS passenger_grateful TINYINT(1) NOT NULL DEFAULT 0 AFTER passenger_accurate_request;
