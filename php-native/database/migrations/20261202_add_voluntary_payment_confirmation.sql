-- Payment choice and helper-side receipt confirmation for voluntary contributions.
-- Take a full database backup before running on production.
ALTER TABLE accompaniment_agreements
    ADD COLUMN IF NOT EXISTS requester_payment_status ENUM('paid','not_paid') NULL AFTER amount_currency,
    ADD COLUMN IF NOT EXISTS payment_confirmation_status ENUM('pending','confirmed','disputed') NULL AFTER requester_payment_status,
    ADD COLUMN IF NOT EXISTS payment_confirmed_at DATETIME NULL AFTER payment_confirmation_status,
    ADD COLUMN IF NOT EXISTS payment_reported_at DATETIME NULL AFTER payment_confirmed_at;
