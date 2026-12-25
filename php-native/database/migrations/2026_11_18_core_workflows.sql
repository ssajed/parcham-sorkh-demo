-- Additive Native PHP workflow migration.
-- Run only against the dedicated Native PHP database after taking a backup.
-- Safe to execute more than once on MySQL/MariaDB.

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
