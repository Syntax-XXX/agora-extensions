CREATE TABLE polls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    creator_id INT NOT NULL,
    question TEXT NOT NULL,
    multiple_choice TINYINT(1) DEFAULT 0,
    ends_at TIMESTAMP NULL,
    closed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_thread (thread_id)
);

CREATE TABLE poll_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    label VARCHAR(255) NOT NULL,
    votes_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_poll (poll_id)
);
