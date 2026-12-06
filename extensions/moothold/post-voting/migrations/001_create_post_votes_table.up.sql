-- Create post_votes table
CREATE TABLE IF NOT EXISTS agora_post_votes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    post_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    vote INTEGER NOT NULL CHECK (vote IN (-1, 1)),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(post_id, user_id)
);

CREATE TABLE IF NOT EXISTS agora_post_scores (
    post_id INTEGER PRIMARY KEY,
    score INTEGER DEFAULT 0
);

CREATE INDEX idx_post_votes_post ON agora_post_votes(post_id);
CREATE INDEX idx_post_votes_user ON agora_post_votes(user_id);
