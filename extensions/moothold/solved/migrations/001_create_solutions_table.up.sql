CREATE TABLE IF NOT EXISTS agora_solutions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    thread_id INTEGER NOT NULL UNIQUE,
    post_id INTEGER NOT NULL,
    marked_by INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_solutions_post ON agora_solutions(post_id);