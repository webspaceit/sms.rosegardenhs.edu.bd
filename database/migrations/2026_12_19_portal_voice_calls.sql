-- Run once on an existing database to enable portal voice calls.
CREATE TABLE IF NOT EXISTS portal_voice_calls (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    branch_id BIGINT UNSIGNED NOT NULL,
    caller_user_id BIGINT UNSIGNED NOT NULL,
    recipient_user_id BIGINT UNSIGNED NOT NULL,
    student_id BIGINT UNSIGNED NULL,
    status ENUM('ringing','accepted','declined','ended','missed') NOT NULL DEFAULT 'ringing',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    accepted_at DATETIME NULL,
    ended_at DATETIME NULL,
    last_activity_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY portal_voice_calls_recipient_status_index (branch_id, recipient_user_id, status, created_at),
    KEY portal_voice_calls_participant_status_index (branch_id, caller_user_id, recipient_user_id, status),
    CONSTRAINT portal_voice_calls_branch_fk FOREIGN KEY (branch_id) REFERENCES branches (id) ON DELETE CASCADE,
    CONSTRAINT portal_voice_calls_caller_fk FOREIGN KEY (caller_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT portal_voice_calls_recipient_fk FOREIGN KEY (recipient_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT portal_voice_calls_student_fk FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portal_voice_signals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    call_id BIGINT UNSIGNED NOT NULL,
    sender_user_id BIGINT UNSIGNED NOT NULL,
    recipient_user_id BIGINT UNSIGNED NOT NULL,
    signal_type ENUM('offer','answer','ice') NOT NULL,
    payload MEDIUMTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY portal_voice_signals_delivery_index (call_id, recipient_user_id, id),
    CONSTRAINT portal_voice_signals_call_fk FOREIGN KEY (call_id) REFERENCES portal_voice_calls (id) ON DELETE CASCADE,
    CONSTRAINT portal_voice_signals_sender_fk FOREIGN KEY (sender_user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT portal_voice_signals_recipient_fk FOREIGN KEY (recipient_user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
