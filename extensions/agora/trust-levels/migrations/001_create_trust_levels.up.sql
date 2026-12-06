CREATE TABLE trust_levels (
    level INT PRIMARY KEY,
    min_reactions INT NOT NULL DEFAULT 0,
    min_solutions INT NOT NULL DEFAULT 0,
    min_posts INT NOT NULL DEFAULT 0,
    max_new_threads INT NOT NULL DEFAULT 5,
    max_tags_per_thread INT NOT NULL DEFAULT 3,
    max_polls_per_day INT NOT NULL DEFAULT 1
);

INSERT INTO trust_levels VALUES (0, 0, 0, 0, 1, 0, 1);
INSERT INTO trust_levels VALUES (1, 10, 1, 10, 5, 3, 3);
INSERT INTO trust_levels VALUES (2, 50, 5, 50, 10, 5, 5);
INSERT INTO trust_levels VALUES (3, 200, 20, 200, 0, 5, 10);

CREATE TABLE user_reputation (
    user_id INT PRIMARY KEY,
    total_reactions INT DEFAULT 0,
    total_solutions INT DEFAULT 0,
    total_posts INT DEFAULT 0,
    trust_level INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
