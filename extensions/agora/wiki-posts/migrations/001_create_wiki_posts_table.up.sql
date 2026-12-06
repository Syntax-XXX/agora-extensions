-- Create wiki_posts table
CREATE TABLE IF NOT EXISTS agora_wiki_posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    thread_id INTEGER NOT NULL,
    revision INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    title VARCHAR(255),
    body TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_wiki_thread(thread_id)
);
