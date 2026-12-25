-- One-time helper contract acceptance before accepting any accompaniment request.
CREATE TABLE IF NOT EXISTS legal_documents (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 document_key VARCHAR(60) NOT NULL,
 version VARCHAR(30) NOT NULL,
 title VARCHAR(190) NOT NULL,
 body LONGTEXT NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 UNIQUE KEY uq_legal_version(document_key,version),
 KEY idx_legal_active(document_key,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_legal_acceptances (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 user_id BIGINT UNSIGNED NOT NULL,
 legal_document_id BIGINT UNSIGNED NOT NULL,
 accepted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 ip_address VARCHAR(45) NULL,
 user_agent VARCHAR(255) NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uq_user_legal_acceptance(user_id,legal_document_id),
 CONSTRAINT fk_acceptance_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
 CONSTRAINT fk_acceptance_document FOREIGN KEY(legal_document_id) REFERENCES legal_documents(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO legal_documents(document_key,version,title,body,is_active)
VALUES('helper_contract','1.0','قرارداد همکاری همراه‌یار','قرارداد همکاری همراه‌یار در سامانه پرچم سرخ

۱. ماهیت خدمت: همراه‌یار آگاه است که پرچم سرخ سامانه‌ای برای هماهنگی همراهی داوطلبانه میان شهروندان است و فعالیت آن به معنی استخدام، رابطه کارگری، تاکسی‌رانی یا تضمین انجام سفر نیست.

۲. اختیار و رضایت: همراه‌یار با میل و اختیار خود درخواست را می‌پذیرد و می‌تواند پیش از ایجاد توافق از پذیرش آن صرف‌نظر کند. پس از پذیرش، متعهد است هماهنگی انجام‌شده را محترم بشمارد و در صورت بروز مشکل، از مسیرهای پیش‌بینی‌شده اطلاع دهد.

۳. ممنوعیت مطالبه وجه: همراه‌یار حق درخواست، پیشنهاد اجباری، تعیین نرخ، شرط‌گذاری مالی یا مطالبه هرگونه مبلغ در برابر همراهی را ندارد. هرگونه پرداخت احتمالی صرفاً داوطلبانه، با اختیار کامل همراه‌جو و بدون درخواست یا فشار همراه‌یار است؛ مبلغ می‌تواند صفر باشد.

۴. ایمنی و قوانین: همراه‌یار متعهد به رعایت قوانین راهنمایی و رانندگی، مقررات جاری کشور، اصول ایمنی، ظرفیت مجاز خودرو و پرهیز از رانندگی در وضعیت نامناسب است. حمل اقلام غیرقانونی، فعالیت خلاف قانون، تهدید، آزار، توهین و رفتار تبعیض‌آمیز ممنوع است.

۵. خودرو و مدارک: همراه‌یار تأیید می‌کند اطلاعات هویتی و مشخصات خودرو صحیح است، خودرو از نظر قانونی و فنی مجاز و ایمن است و مدارک لازم را برای بررسی مدیریت از مسیر اعلام‌شده ارائه می‌کند. هرگونه تغییر مؤثر در وضعیت خودرو یا مدارک باید اعلام شود.

۶. احترام و حریم خصوصی: همراه‌یار موظف به رعایت احترام، حفظ حریم خصوصی، محرمانگی اطلاعات تماس و نشانی طرف مقابل و استفاده از این اطلاعات صرفاً برای هماهنگی همان همراهی است. انتشار یا استفاده خارج از این هدف بدون رضایت ممنوع است.

۷. مسئولیت شخصی: همراه‌یار مسئول رفتار و تصمیم‌های خود در طول مسیر و رعایت مقررات مربوط است. سامانه صرفاً ابزار ارتباط و هماهنگی است و جایگزین بررسی شخصی شرایط، توافق طرفین یا مسئولیت‌های قانونی آنان نیست.

۸. پذیرش الکترونیکی: با انتخاب گزینه «امضا می‌کنم و می‌پذیرم»، همراه‌یار اعلام می‌کند متن را مطالعه کرده، مفاد آن را فهمیده و می‌پذیرد. زمان ثبت، شناسه حساب و اطلاعات فنی لازم برای ثبت پذیرش در سامانه نگهداری می‌شود. این پذیرش برای حساب همراه‌یار یک‌بار ثبت می‌شود و برای پذیرش درخواست‌های بعدی نیز معتبر خواهد بود.',1)
ON DUPLICATE KEY UPDATE title=VALUES(title),body=VALUES(body),is_active=1;
