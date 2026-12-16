-- Google OpenID Connect account linking for MariaDB 10.4+.
-- Apply after backing up the database. This stores only Google's stable subject and
-- verified email; it never stores Google passwords, access tokens, or ID tokens.
CREATE TABLE IF NOT EXISTS google_identities (
    identity_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    provider VARCHAR(20) NOT NULL DEFAULT 'google',
    subject VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    email VARCHAR(254) NOT NULL,
    linked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (identity_id),
    UNIQUE KEY uq_google_provider_subject (provider, subject),
    UNIQUE KEY uq_google_user_provider (user_id, provider),
    CONSTRAINT fk_google_identity_user FOREIGN KEY (user_id) REFERENCES iuesrs(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
