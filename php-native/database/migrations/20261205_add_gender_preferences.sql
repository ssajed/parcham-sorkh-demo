-- Gender identity and companion-gender preferences for both sides.
-- Take a full production database backup before running this migration.
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS gender ENUM('male','female') NULL AFTER last_name,
    ADD COLUMN IF NOT EXISTS helper_companion_gender_preference ENUM('male','female','any') NOT NULL DEFAULT 'any' AFTER gender;

ALTER TABLE accompaniment_movements
    ADD COLUMN IF NOT EXISTS desired_companion_gender ENUM('male','female','any') NOT NULL DEFAULT 'any' AFTER people_count;
