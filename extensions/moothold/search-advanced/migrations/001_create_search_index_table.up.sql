-- Create search index table for advanced search functionality
CREATE TABLE IF NOT EXISTS agora_search_index (
    post_id INTEGER NOT NULL,
    title TEXT,
    body TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(post_id)
);
