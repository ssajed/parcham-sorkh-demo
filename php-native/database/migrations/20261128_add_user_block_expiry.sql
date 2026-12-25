-- Add optional end time for temporary account blocks. Run once on the live database.
ALTER TABLE users ADD COLUMN blocked_until DATETIME NULL AFTER blocked_at;
