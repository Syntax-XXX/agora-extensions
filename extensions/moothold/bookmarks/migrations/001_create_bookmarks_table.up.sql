-- Create bookmarks, thread_watches, and category_follows tables
CREATE TABLE IF NOT EXISTS agora_bookmarks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    post_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(user_id, post_id)
);

CREATE TABLE IF NOT EXISTS agora_thread_watches (
    user_id INTEGER NOT NULL,
    thread_id INTEGER NOT NULL,
    notification_enabled INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, thread_id)
);

CREATE TABLE IF NOT EXISTS agora_category_follows (
    user_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    notification_enabled INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, category_id)
);

CREATE INDEX idx_bookmarks_user ON agora_bookmarks(user_id);
CREATE INDEX idx_thread_watches_user ON agora_thread_watches(user_id);
CREATE INDEX idx_category_follows_user ON agora_category_follows(user_id);
