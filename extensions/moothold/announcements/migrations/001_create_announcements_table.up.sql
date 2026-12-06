CREATE TABLE IF NOT EXISTS agora_announcements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(255) NOT NULL,
    body TEXT,
    start_date DATETIME,
    end_date DATETIME,
    group_id INTEGER DEFAULT 0,
    created_by INTEGER,
    dismissed_by INTEGER DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
