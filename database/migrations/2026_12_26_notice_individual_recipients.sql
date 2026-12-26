-- Run once on an existing database before using individual notice recipients.
ALTER TABLE notices ADD COLUMN audience_scope ENUM('everyone','restricted') NOT NULL DEFAULT 'everyone';

-- Preserve the audience of existing role-targeted notices.
UPDATE notices n SET audience_scope = 'restricted'
WHERE EXISTS (SELECT 1 FROM notice_roles nr WHERE nr.notice_id = n.id);

CREATE TABLE IF NOT EXISTS notice_recipients (
    notice_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (notice_id, user_id),
    CONSTRAINT notice_recipients_notice_fk FOREIGN KEY (notice_id) REFERENCES notices (id) ON DELETE CASCADE,
    CONSTRAINT notice_recipients_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
