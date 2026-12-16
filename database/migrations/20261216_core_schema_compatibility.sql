-- MariaDB 10.4+; apply once to an existing database after taking a backup.
-- This migration only adds nullable compatibility fields or widens email; it does not delete rows.
ALTER TABLE iuesrs MODIFY COLUMN email VARCHAR(254) NOT NULL;
ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(255) DEFAULT NULL;
ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS test_results TEXT DEFAULT NULL;
ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL;
ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL;
ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL;
ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS manager_notes TEXT DEFAULT NULL;

-- Retain multiple historical attempts; this is deliberately non-unique.
CREATE INDEX idx_iapplications_user_job ON iapplications (user_id, job_id);
