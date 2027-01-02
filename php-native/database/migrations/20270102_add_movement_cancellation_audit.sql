-- Preserve who cancelled a movement and why for admin audit/reporting.
-- Run once on the Demo database after taking a backup.
ALTER TABLE accompaniment_movements
    ADD COLUMN IF NOT EXISTS cancelled_by_role ENUM('seeker','helper','system') NULL AFTER status,
    ADD COLUMN IF NOT EXISTS cancellation_reason VARCHAR(255) NULL AFTER cancelled_by_role;
