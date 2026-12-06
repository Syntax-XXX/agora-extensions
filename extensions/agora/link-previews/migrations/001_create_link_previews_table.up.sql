CREATE TABLE IF NOT EXISTS agora_link_previews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    url TEXT NOT NULL UNIQUE,
    title VARCHAR(500),
    description TEXT,
    image TEXT,
    fetched_at DATETIME,
    INDEX idx_url(url)
);
