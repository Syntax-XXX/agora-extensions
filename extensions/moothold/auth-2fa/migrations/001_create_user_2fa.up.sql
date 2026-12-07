CREATE TABLE IF NOT EXISTS user_2fa (
    user_id INTEGER PRIMARY KEY,
    secret VARCHAR(64) NOT NULL,
    enabled INTEGER NOT NULL DEFAULT 0,
    last_counter INTEGER NOT NULL DEFAULT 0,
    backup_codes TEXT NOT NULL DEFAULT '[]',
    created_at DATETIME
);
