-- Paracham Sorkh native PHP backend schema
-- Target: MySQL/MariaDB with InnoDB and utf8mb4.
-- This file is a reviewed schema draft. Do NOT import on a live database until the host DB version,
-- backup policy, and final business rules have been confirmed.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    mobile VARCHAR(20) NOT NULL,
    national_code CHAR(10) NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    account_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    blocked_at DATETIME NULL,
    blocked_reason VARCHAR(500) NULL,
    blocked_by BIGINT UNSIGNED NULL,
    mobile_verified_at DATETIME NULL,
    approved_at DATETIME NULL,
    approved_by BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_mobile (mobile),
    UNIQUE KEY uq_users_national_code (national_code),
    KEY idx_users_status (account_status),
    CONSTRAINT fk_users_blocked_by FOREIGN KEY (blocked_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_users_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_key VARCHAR(40) NOT NULL,
    title VARCHAR(80) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_key (role_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_roles (
    user_id BIGINT UNSIGNED NOT NULL,
    role_id SMALLINT UNSIGNED NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    assigned_by BIGINT UNSIGNED NULL,
    PRIMARY KEY (user_id, role_id),
    KEY idx_user_roles_role (role_id),
    CONSTRAINT fk_user_roles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_user_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_user_roles_assigner FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_verification_codes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    mobile VARCHAR(20) NOT NULL,
    purpose ENUM('registration','login','password_reset','mobile_change') NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    consumed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sms_codes_mobile_purpose (mobile, purpose, created_at),
    KEY idx_sms_codes_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_vehicles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    vehicle_type VARCHAR(40) NOT NULL,
    manufacturer VARCHAR(80) NOT NULL,
    model VARCHAR(100) NOT NULL,
    model_year SMALLINT UNSIGNED NULL,
    color VARCHAR(50) NULL,
    plate_part_1 VARCHAR(8) NOT NULL,
    plate_part_2 VARCHAR(4) NOT NULL,
    plate_part_3 VARCHAR(5) NOT NULL,
    plate_region VARCHAR(4) NOT NULL,
    seat_capacity TINYINT UNSIGNED NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vehicle_plate (plate_part_1, plate_part_2, plate_part_3, plate_region),
    KEY idx_vehicles_user (user_id),
    CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS driver_verifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    documents_sent_via ENUM('bale','other') NOT NULL DEFAULT 'bale',
    external_reference VARCHAR(190) NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at DATETIME NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    review_note VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_driver_verifications_user_status (user_id, status),
    CONSTRAINT fk_driver_verifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_driver_verifications_vehicle FOREIGN KEY (vehicle_id) REFERENCES user_vehicles(id) ON DELETE RESTRICT,
    CONSTRAINT fk_driver_verifications_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accompaniment_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_code VARCHAR(30) NOT NULL,
    requester_id BIGINT UNSIGNED NOT NULL,
    notes VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accompaniment_request_code (request_code),
    KEY idx_accompaniment_requests_requester (requester_id, created_at),
    CONSTRAINT fk_accompaniment_requests_requester FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accompaniment_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id BIGINT UNSIGNED NOT NULL,
    direction ENUM('out','back') NOT NULL,
    origin_label VARCHAR(255) NOT NULL,
    destination_label VARCHAR(255) NOT NULL,
    departure_at DATETIME NOT NULL,
    people_count TINYINT UNSIGNED NOT NULL,
    status ENUM('open','awaiting_confirmation','agreed','in_progress','completed','cancelled','expired') NOT NULL DEFAULT 'open',
    expires_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_request_direction (request_id, direction),
    KEY idx_movements_open_departure (status, departure_at),
    KEY idx_movements_expiry (status, expires_at),
    CONSTRAINT fk_movements_request FOREIGN KEY (request_id) REFERENCES accompaniment_requests(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS movement_interests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    movement_id BIGINT UNSIGNED NOT NULL,
    helper_id BIGINT UNSIGNED NOT NULL,
    vehicle_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','accepted','declined','withdrawn','expired') NOT NULL DEFAULT 'pending',
    reservation_expires_at DATETIME NULL,
    message VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_movement_helper_interest (movement_id, helper_id),
    KEY idx_interests_movement_status (movement_id, status),
    KEY idx_interests_helper (helper_id, created_at),
    CONSTRAINT fk_interests_movement FOREIGN KEY (movement_id) REFERENCES accompaniment_movements(id) ON DELETE RESTRICT,
    CONSTRAINT fk_interests_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_interests_vehicle FOREIGN KEY (vehicle_id) REFERENCES user_vehicles(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accompaniment_agreements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    movement_id BIGINT UNSIGNED NOT NULL,
    interest_id BIGINT UNSIGNED NOT NULL,
    requester_id BIGINT UNSIGNED NOT NULL,
    helper_id BIGINT UNSIGNED NOT NULL,
    status ENUM('agreed','in_progress','completed','cancelled') NOT NULL DEFAULT 'agreed',
    agreed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    started_at DATETIME NULL,
    completed_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    received_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_currency CHAR(3) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_agreement_interest (interest_id),
    KEY idx_agreements_movement_status (movement_id, status),
    KEY idx_agreements_requester (requester_id, created_at),
    KEY idx_agreements_helper (helper_id, created_at),
    CONSTRAINT fk_agreements_movement FOREIGN KEY (movement_id) REFERENCES accompaniment_movements(id) ON DELETE RESTRICT,
    CONSTRAINT fk_agreements_interest FOREIGN KEY (interest_id) REFERENCES movement_interests(id) ON DELETE RESTRICT,
    CONSTRAINT fk_agreements_requester FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_agreements_helper FOREIGN KEY (helper_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accompaniment_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    agreement_id BIGINT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL,
    reviewee_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_review_agreement_reviewer (agreement_id, reviewer_id),
    KEY idx_reviews_reviewee (reviewee_id, created_at),
    CONSTRAINT fk_reviews_agreement FOREIGN KEY (agreement_id) REFERENCES accompaniment_agreements(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reviews_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_reviews_reviewee FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id BIGINT UNSIGNED NOT NULL,
    action_key VARCHAR(80) NOT NULL,
    target_type VARCHAR(80) NOT NULL,
    target_id BIGINT UNSIGNED NOT NULL,
    description VARCHAR(1000) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_admin_audit_admin (admin_id, created_at),
    KEY idx_admin_audit_target (target_type, target_id),
    CONSTRAINT fk_admin_audit_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (role_key, title) VALUES
('seeker', 'همراه‌جو'),
('helper', 'همراه‌یار'),
('admin', 'مدیر');


CREATE TABLE IF NOT EXISTS notifications (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 notification_key VARCHAR(80) NOT NULL,
 title VARCHAR(190) NOT NULL,
 body VARCHAR(1000) NOT NULL,
 related_type VARCHAR(80) NULL,
 related_id BIGINT UNSIGNED NULL,
 read_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),KEY idx_notifications_user_read(user_id,read_at,created_at),
 CONSTRAINT fk_notifications_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS legal_documents (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 document_key VARCHAR(60) NOT NULL,
 version VARCHAR(30) NOT NULL,
 title VARCHAR(190) NOT NULL,
 body LONGTEXT NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_legal_version(document_key,version), KEY idx_legal_active(document_key,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_legal_acceptances (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 legal_document_id BIGINT UNSIGNED NOT NULL,
 accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(255) NULL,
 PRIMARY KEY(id), UNIQUE KEY uq_user_legal_acceptance(user_id,legal_document_id),
 CONSTRAINT fk_acceptance_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_acceptance_document FOREIGN KEY(legal_document_id) REFERENCES legal_documents(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO legal_documents(document_key,version,title,body,is_active) VALUES
('seeker_terms','1.0','شرایط استفاده همراه‌جو','همراه‌جو تأیید می‌کند که اطلاعات درخواست صحیح است؛ ثبت درخواست به معنی تضمین یافتن همراه‌یار نیست؛ اطلاعات تماس فقط پس از توافق همان حرکت آشکار می‌شود؛ رعایت احترام، قوانین و ایمنی الزامی است؛ پرداخت هیچ مبلغی اجباری نیست.',1),
('helper_contract','1.0','قرارداد همکاری همراه‌یار','همراه‌یار با میل و اختیار خود برای همراهی اعلام آمادگی می‌کند؛ حق درخواست، پیشنهاد اجباری یا مطالبه مبلغ مشخص از همراه‌جو را ندارد؛ مسئولیت رعایت قوانین راهنمایی و رانندگی و ایمنی بر عهده اوست؛ مدارک خودرو و هویت از طریق بله برای بررسی مدیریت ارسال می‌شود و در سایت ذخیره نمی‌گردد.',1);

SET FOREIGN_KEY_CHECKS = 1;
