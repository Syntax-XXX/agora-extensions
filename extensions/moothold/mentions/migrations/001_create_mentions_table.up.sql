-- Create mentions table
CREATE TABLE IF NOT EXISTS agora_mentions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    mentioner_id INTEGER NOT NULL,
    mentioned_user_id INTEGER NOT NULL,
    is_read INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_mentions_user ON agora_mentions(mentioned_user_id, is_read);
CREATE INDEX idx_mentions_post ON agora_mentions(post_id);
