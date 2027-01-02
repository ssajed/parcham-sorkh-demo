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
    avatar_path VARCHAR(255) NULL,
    password_hash VARCHAR(255) NOT NULL,
    account_status ENUM('pending','approved','rejected','suspended','blocked') NOT NULL DEFAULT 'pending',
    blocked_at DATETIME NULL,
    blocked_until DATETIME NULL,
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
    closed_at DATETIME NULL,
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
    origin_latitude DECIMAL(10,7) NULL,
    origin_longitude DECIMAL(10,7) NULL,
    destination_latitude DECIMAL(10,7) NULL,
    destination_longitude DECIMAL(10,7) NULL,
    departure_at DATETIME NOT NULL,
    people_count TINYINT UNSIGNED NOT NULL,
    status ENUM('open','awaiting_confirmation','agreed','in_progress','completed','cancelled','expired') NOT NULL DEFAULT 'open',
    cancelled_by_role ENUM('seeker','helper','system') NULL,
    cancellation_reason VARCHAR(255) NULL,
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
    requester_payment_status ENUM('paid','not_paid') NULL,
    payment_confirmation_status ENUM('pending','confirmed','disputed') NULL,
    payment_confirmed_at DATETIME NULL,
    payment_reported_at DATETIME NULL,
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

CREATE TABLE IF NOT EXISTS accompaniment_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    agreement_id BIGINT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL,
    reviewee_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(1000) NULL,
    good_manner TINYINT(1) NOT NULL DEFAULT 0,
    clean_vehicle TINYINT(1) NOT NULL DEFAULT 0,
    punctual TINYINT(1) NOT NULL DEFAULT 0,
    trustworthy TINYINT(1) NOT NULL DEFAULT 0,
    kind_companion TINYINT(1) NOT NULL DEFAULT 0,
    comfortable_temperature TINYINT(1) NOT NULL DEFAULT 0,
    passenger_punctual TINYINT(1) NOT NULL DEFAULT 0,
    passenger_respectful TINYINT(1) NOT NULL DEFAULT 0,
    passenger_responsive TINYINT(1) NOT NULL DEFAULT 0,
    passenger_accurate_request TINYINT(1) NOT NULL DEFAULT 0,
    passenger_grateful TINYINT(1) NOT NULL DEFAULT 0,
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
('helper_contract','1.1','قرارداد همکاری همراه‌یار','قرارداد همکاری همراه‌یار در سامانه پرچم سرخ

۱. ماهیت خدمت: همراه‌یار آگاه است که پرچم سرخ سامانه‌ای برای هماهنگی همراهی داوطلبانه میان شهروندان است و فعالیت آن به معنی استخدام، رابطه کارگری، تاکسی‌رانی یا تضمین انجام سفر نیست.

۲. اختیار و رضایت: همراه‌یار با میل و اختیار خود درخواست را می‌پذیرد و می‌تواند پیش از ایجاد توافق از پذیرش آن صرف‌نظر کند. پس از پذیرش، متعهد است هماهنگی انجام‌شده را محترم بشمارد و در صورت بروز مشکل، از مسیرهای پیش‌بینی‌شده اطلاع دهد.

۳. ممنوعیت مطالبه وجه: همراه‌یار حق درخواست، پیشنهاد اجباری، تعیین نرخ، شرط‌گذاری مالی یا مطالبه هرگونه مبلغ در برابر همراهی را ندارد. هرگونه پرداخت احتمالی صرفاً داوطلبانه، با اختیار کامل همراه‌جو و بدون درخواست یا فشار همراه‌یار است؛ مبلغ می‌تواند صفر باشد.

۴. ایمنی و قوانین: همراه‌یار متعهد به رعایت قوانین راهنمایی و رانندگی، مقررات جاری کشور، اصول ایمنی، ظرفیت مجاز خودرو و پرهیز از رانندگی در وضعیت نامناسب است. حمل اقلام غیرقانونی، فعالیت خلاف قانون، تهدید، آزار، توهین و رفتار تبعیض‌آمیز ممنوع است.

۵. خودرو و مدارک: همراه‌یار تأیید می‌کند اطلاعات هویتی و مشخصات خودرو صحیح است، خودرو از نظر قانونی و فنی مجاز و ایمن است و مدارک لازم را برای بررسی مدیریت از مسیر اعلام‌شده ارائه می‌کند. هرگونه تغییر مؤثر در وضعیت خودرو یا مدارک باید اعلام شود.

۶. احترام و حریم خصوصی: همراه‌یار موظف به رعایت احترام، حفظ حریم خصوصی، محرمانگی اطلاعات تماس و نشانی طرف مقابل و استفاده از این اطلاعات صرفاً برای هماهنگی همان همراهی است. انتشار یا استفاده خارج از این هدف بدون رضایت ممنوع است.

۷. مسئولیت شخصی: همراه‌یار مسئول رفتار و تصمیم‌های خود در طول مسیر و رعایت مقررات مربوط است. سامانه صرفاً ابزار ارتباط و هماهنگی است و جایگزین بررسی شخصی شرایط، توافق طرفین یا مسئولیت‌های قانونی آنان نیست.

۸. پذیرش الکترونیکی: با انتخاب گزینه «امضا می‌کنم و می‌پذیرم»، همراه‌یار اعلام می‌کند متن را مطالعه کرده، مفاد آن را فهمیده و می‌پذیرد. زمان ثبت، شناسه حساب و اطلاعات فنی لازم برای ثبت پذیرش در سامانه نگهداری می‌شود. این پذیرش برای حساب همراه‌یار یک‌بار ثبت می‌شود و برای پذیرش درخواست‌های بعدی نیز معتبر خواهد بود.',1);



-- Keep fresh installations aligned with the current helper agreement.
-- Publish the complete user-supplied helper agreement as version 1.2.
-- Existing 1.1 signatures remain in the audit history but do not accept this new text.
INSERT IGNORE INTO legal_documents (document_key, version, title, body, is_active)
VALUES (
 'helper_contract',
 '1.2',
 'توافقنامه همراه‌یار (راننده)',
 'توافقنامه همراه‌یار (راننده)

سامانه پرچم سرخ

نسخه کامل با لحاظ شرایط حقوقی

با ثبت‌نام، فعال‌سازی حساب کاربری و یا استفاده از امکانات سامانه پرچم سرخ به عنوان «همراه‌یار»، شخص استفاده‌کننده (که از این پس «همراه‌یار» نامیده می‌شود) تأیید می‌کند که مفاد این توافقنامه را به‌طور کامل مطالعه کرده، فهمیده و می‌پذیرد.

ماده ۱ – تعاریف

در این توافقنامه، اصطلاحات زیر دارای معانی مشروح هستند:

سامانه / پرچم سرخ: بستر نرم‌افزاری متعلق به مالک سامانه که امکان ثبت مسیر و ایجاد ارتباط بین همراه‌یار و همراه‌جو را فراهم می‌کند.

همراه‌یار: شخص حقیقی دارنده حساب کاربری راننده که مسیر خود را در سامانه ثبت می‌کند.

همراه‌جو: شخص حقیقی که درخواست همراهی در مسیر را از طریق سامانه ثبت می‌کند.

سفر / همراهی: جابه‌جایی که در نتیجه تطبیق مسیر از طریق سامانه انجام می‌شود.

پرداخت داوطلبانه: هرگونه وجهی که همراه‌جو به تشخیص و اراده خود به همراه‌یار پرداخت می‌کند و هیچ الزامی برای آن وجود ندارد.

ماده ۲ – ماهیت حقوقی سامانه

۲-۱. پرچم سرخ یک سامانه هم‌مسیری داوطلبانه است و تحت هیچ شرایطی به عنوان شرکت حمل‌ونقل، آژانس تاکسی، یا ارائه‌دهنده خدمات حمل مسافر محسوب نمی‌شود.

۲-۲. سامانه صرفاً نقش واسطه‌گری اطلاعاتی و ایجاد امکان ارتباط را بر عهده دارد و هیچ‌گونه قراردادی از جانب خود با همراه‌جو یا همراه‌یار منعقد نمی‌کند.

۲-۳. رابطه حقوقی ناشی از سفر، صرفاً بین همراه‌یار و همراه‌جو برقرار می‌شود و سامانه طرف این رابطه نیست.

۲-۴. سامانه هیچ تعهدی در قبال تأمین مسافر، میزان درآمد، تعداد سفر یا تداوم فعالیت همراه‌یار ندارد.

ماده ۳ – شرایط عضویت و احراز هویت

۳-۱. همراه‌یار موظف است اطلاعات هویتی، مشخصات خودرو، شماره پلاک و مدارک مورد درخواست سامانه را به‌صورت صحیح، کامل و به‌روز ارائه دهد.

۳-۲. ارائه اطلاعات نادرست، ناقص یا جعلی، تخلف محسوب شده و می‌تواند منجر به تعلیق یا حذف حساب کاربری شود.

۳-۳. سامانه حق دارد در هر زمان نسبت به بررسی مجدد مدارک و احراز هویت اقدام کند.

۳-۴. همراه‌یار موظف است در صورت تغییر مشخصات خودرو یا اطلاعات تماس، مراتب را ظرف ۴۸ ساعت در سامانه به‌روزرسانی کند.

ماده ۴ – تعهدات همراه‌یار

همراه‌یار متعهد می‌شود:

۴-۱. با رفتار مؤدبانه، محترمانه و بدون تبعیض با همراه‌جو برخورد کند.

۴-۲. از هرگونه درخواست، اصرار، تهدید، اجبار یا ایجاد محدودیت برای دریافت وجه از همراه‌جو خودداری کند.

۴-۳. ظرفیت مجاز خودرو را رعایت کرده و از سوار کردن تعداد بیش از حد مجاز خودداری نماید.

۴-۴. قوانین راهنمایی و رانندگی و مقررات جاری کشور را در طول سفر رعایت کند.

۴-۵. از انجام هرگونه فعالیت غیرقانونی یا مغایر با نظم عمومی در ارتباط با استفاده از سامانه خودداری کند.

۴-۶. در صورت بروز هرگونه مشکل یا گزارش، با پشتیبانی سامانه همکاری نماید.

ماده ۵ – پرداخت و امور مالی

۵-۱. هرگونه پرداخت از سوی همراه‌جو کاملاً داوطلبانه است و همراه‌یار تحت هیچ عنوانی حق مطالبه، درخواست یا اجبار به پرداخت وجه را ندارد.

۵-۲. در صورتی که همراه‌جو هیچ مبلغی پرداخت نکند، همراه‌یار حق اعتراض، قطع سفر، پیاده کردن مسافر یا رفتار نامناسب را ندارد.

۵-۳. سامانه هیچ‌گونه دخالتی در دریافت، نگهداری یا انتقال وجوه ندارد و مسئولیت هرگونه توافق یا اختلاف مالی صرفاً بر عهده طرفین سفر است.

۵-۴. همراه‌یار حق ندارد از طریق سامانه یا خارج از آن، مبلغی را به عنوان کرایه ثابت یا اجباری تعیین و مطالبه کند.

ماده ۶ – مسئولیت‌ها و محدودیت مسئولیت سامانه

۶-۱. مسئولیت کامل ایمنی سفر، وضعیت فنی خودرو، مهارت رانندگی و رعایت قوانین بر عهده همراه‌یار است.

۶-۲. همراه‌یار موظف است از داشتن بیمه شخص ثالث معتبر و در صورت امکان بیمه حوادث سرنشین اطمینان حاصل کند.

۶-۳. سامانه هیچ‌گونه مسئولیتی در قبال خسارات جانی، مالی، معنوی یا هرگونه حادثه رخ‌داده در جریان سفر ندارد.

۶-۴. سامانه هیچ تضمینی در خصوص صحت هویت، رفتار یا نیت همراه‌جو ارائه نمی‌دهد.

۶-۵. استفاده از سامانه و انجام سفر کاملاً با مسئولیت و تشخیص شخص همراه‌یار انجام می‌شود.

ماده ۷ – حریم خصوصی و اطلاعات

۷-۱. همراه‌یار موافقت می‌کند که اطلاعات لازم برای ارائه خدمات سامانه، مطابق با سیاست حریم خصوصی سامانه پردازش شود.

۷-۲. اطلاعات تماس طرفین صرفاً پس از توافق برای انجام سفر در اختیار یکدیگر قرار می‌گیرد.

۷-۳. همراه‌یار حق ندارد اطلاعات همراه‌جو را برای مقاصد غیرمرتبط با سفر ذخیره، منتشر یا مورد سوءاستفاده قرار دهد.

ماده ۸ – تعلیق و خاتمه فعالیت

۸-۱. سامانه می‌تواند در موارد زیر نسبت به تعلیق موقت یا دائم حساب همراه‌یار اقدام کند:

• درخواست یا اجبار به دریافت وجه از همراه‌جو

• رفتار نامناسب، توهین‌آمیز یا گزارش‌های مکرر منفی

• ارائه اطلاعات نادرست یا جعلی

• نقض مفاد این توافقنامه یا قوانین جاری کشور

• هرگونه سوءاستفاده از سامانه

۸-۲. همراه‌یار می‌تواند در هر زمان با غیرفعال‌سازی حساب کاربری، به فعالیت خود خاتمه دهد.

۸-۳. تعلیق یا حذف حساب، مانع از پیگیری حقوقی تخلفات احتمالی توسط سامانه یا اشخاص ذی‌نفع نخواهد بود.

ماده ۹ – تغییرات توافقنامه

۹-۱. سامانه حق دارد مفاد این توافقنامه را در هر زمان اصلاح یا تکمیل کند.

۹-۲. نسخه به‌روزشده از طریق سامانه اعلام می‌شود و ادامه فعالیت همراه‌یار پس از اعلام تغییرات، به منزله پذیرش نسخه جدید محسوب می‌شود.

ماده ۱۰ – قانون حاکم و حل اختلاف

۱۰-۱. این توافقنامه تابع قوانین جمهوری اسلامی ایران است.

۱۰-۲. در صورت بروز اختلاف، طرفین ابتدا از طریق مذاکره و پشتیبانی سامانه برای حل آن اقدام می‌کنند.

۱۰-۳. در صورت عدم حصول توافق، مراجع صالح قضایی محل اقامتگاه قانونی مالک سامانه صلاحیت رسیدگی خواهند داشت.

ماده ۱۱ – پذیرش توافقنامه

ثبت‌نام در سامانه، فعال‌سازی حساب همراه‌یار، یا استفاده از امکانات مربوط به رانندگان، به منزله مطالعه کامل، درک و پذیرش بدون قید و شرط تمام مفاد این توافقنامه است.',
 1
);

UPDATE legal_documents
SET is_active = CASE WHEN version = '1.2' THEN 1 ELSE 0 END
WHERE document_key = 'helper_contract';

SET FOREIGN_KEY_CHECKS = 1;
