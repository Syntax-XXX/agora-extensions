-- Migration: Create post_votes table
CREATE TABLE post_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    voter_id INT NOT NULL,
    vote_type ENUM('up','down') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (post_id, voter_id),
    INDEX idx_post (post_id)
);

-- Migration: Create vote_counts table
CREATE TABLE vote_counts (
    post_id INT PRIMARY KEY,
    up_count INT DEFAULT 0,
    down_count INT DEFAULT 0,
    net_score INT DEFAULT 0
);
