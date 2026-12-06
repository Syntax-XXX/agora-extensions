CREATE TABLE agora_drafts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    thread_id INTEGER,
    title VARCHAR(255),
    body TEXT,
    created_at DATETIME,
    updated_at DATETIME,
    INDEX idx_drafts_user(user_id)
);
