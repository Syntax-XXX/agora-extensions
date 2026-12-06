-- Create polls and poll_votes tables
CREATE TABLE IF NOT EXISTS agora_polls (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    thread_id INTEGER NOT NULL,
    question TEXT NOT NULL,
    multiple_choice INTEGER DEFAULT 0,
    max_selections INTEGER DEFAULT 1,
    end_date DATETIME,
    closed INTEGER DEFAULT 0,
    created_by INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS agora_poll_options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    poll_id INTEGER NOT NULL,
    text TEXT NOT NULL,
    votes INTEGER DEFAULT 0
);

CREATE TABLE IF NOT EXISTS agora_poll_votes (
    poll_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    option_id INTEGER NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (poll_id, user_id, option_id)
);

CREATE INDEX idx_polls_thread ON agora_polls(thread_id);
CREATE INDEX idx_poll_options_poll ON agora_poll_options(poll_id);
CREATE INDEX idx_poll_votes_poll ON agora_poll_votes(poll_id);
