-- Additive pickup coordinates and private chat support.
-- Run after a database backup on the Native PHP database.
ALTER TABLE accompaniment_movements
    ADD COLUMN IF NOT EXISTS origin_latitude DECIMAL(10,7) NULL AFTER destination_label,
    ADD COLUMN IF NOT EXISTS origin_longitude DECIMAL(10,7) NULL AFTER origin_latitude;

CREATE TABLE IF NOT EXISTS accompaniment_chat_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    agreement_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    message VARCHAR(1000) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_chat_agreement_created (agreement_id, created_at),
    CONSTRAINT fk_chat_agreement FOREIGN KEY (agreement_id) REFERENCES accompaniment_agreements(id) ON DELETE CASCADE,
    CONSTRAINT fk_chat_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
