-- Require every existing helper account to accept the current helper contract version.
-- Preserve prior acceptance records; they remain in the audit history but do not activate version 1.1.
INSERT IGNORE INTO legal_documents(document_key, version, title, body, is_active)
SELECT document_key, '1.1', title, body, 1
FROM legal_documents
WHERE document_key = 'helper_contract' AND version = '1.0'
ORDER BY id DESC
LIMIT 1;

UPDATE legal_documents
SET is_active = CASE WHEN version = '1.1' THEN 1 ELSE 0 END
WHERE document_key = 'helper_contract';
