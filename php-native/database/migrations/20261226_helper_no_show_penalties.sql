-- Track missed pickups and suspend a helper after a repeated no-show.
ALTER TABLE users
    MODIFY COLUMN account_status ENUM('pending','approved','rejected','suspended','blocked')
    NOT NULL DEFAULT 'pending';

CREATE TABLE IF NOT EXISTS helper_no_show_strikes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    agreement_id BIGINT UNSIGNED NOT NULL,
    helper_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_helper_no_show_agreement (agreement_id),
    KEY idx_helper_no_show_helper (helper_id, created_at),
    CONSTRAINT fk_helper_no_show_agreement FOREIGN KEY (agreement_id) REFERENCES accompaniment_agreements(id) ON DELETE RESTRICT,
    CONSTRAINT fk_helper_no_show_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
