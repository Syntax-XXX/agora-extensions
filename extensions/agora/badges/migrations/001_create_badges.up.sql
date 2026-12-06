-- Badges Extension — Badge Definitions, User Badges, Leaderboard tables
-- Automatic and manual badges with leaderboard

CREATE TABLE IF NOT EXISTS badge_definitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NOT NULL,
    icon VARCHAR(50) NOT NULL,
    requirement_type VARCHAR(50) NOT NULL,
    requirement_config JSON DEFAULT NULL,
    auto_assign TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO badge_definitions (name, description, icon, requirement_type) VALUES
    ('First Post', 'Earned by creating your first thread or reply', 'message-square', 'post_count'),
    ('Active Member (10)', 'Earned after 10 posts', 'user-check', 'post_count'),
    ('Active Member (100)', 'Earned after 100 posts', 'award', 'post_count'),
    ('First Solution', 'Earned when your answer is marked as solution', 'check-circle', 'solution_count'),
    ('Veteran (1 Year)', 'Earned after 1 year of membership', 'calendar', 'membership_duration'),
    ('Popular Post', 'Earned when a post receives 10+ reactions', 'heart', 'reaction_count');

CREATE TABLE IF NOT EXISTS user_badges (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    badge_id INT NOT NULL,
    awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    manually_awarded TINYINT(1) DEFAULT 0,
    UNIQUE KEY unique_user_badge (user_id, badge_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS badge_leaderboard (
    user_id INT PRIMARY KEY,
    total_badges INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
