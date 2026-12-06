-- Create reactions table
CREATE TABLE IF NOT EXISTS agora_reactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    type VARCHAR(20) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(post_id, user_id, type)
);

CREATE INDEX idx_reactions_post ON agora_reactions(post_id);
CREATE INDEX idx_reactions_user ON agora_reactions(user_id);
