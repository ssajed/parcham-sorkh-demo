-- Run once on the existing production database before deploying the user editor.
ALTER TABLE users ADD COLUMN avatar_path VARCHAR(255) NULL AFTER last_name;
