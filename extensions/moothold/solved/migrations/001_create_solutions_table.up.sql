-- Create solved answers table
CREATE TABLE IF NOT EXISTS agora_solutions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    thread_id INTEGER NOT NULL,
    post_id INTEGER NOT NULL,
    marked_by INTEGER NOT NULL,
    is_accepted INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_solutions_thread ON agora_solutions(thread_id);
CREATE INDEX idx_solutions_post ON agora_solutions(post_id);
