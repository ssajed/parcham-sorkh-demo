-- Add coordinates for both ends of an accompaniment movement.
-- Back up the production database before running this migration.
ALTER TABLE accompaniment_movements
    ADD COLUMN destination_latitude DECIMAL(10,7) NULL AFTER origin_longitude,
    ADD COLUMN destination_longitude DECIMAL(10,7) NULL AFTER destination_latitude;
