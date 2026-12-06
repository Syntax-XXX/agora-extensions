-- Create trust_levels and reputation tables
CREATE TABLE IF NOT EXISTS agora_trust_levels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    level INTEGER DEFAULT 0 CHECK (level BETWEEN 0 AND 3),
    reputation INTEGER DEFAULT 0,
    reactions_received INTEGER DEFAULT 0,
    solutions_given INTEGER DEFAULT 0,
    good_posts INTEGER DEFAULT 0,
    last_updated DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS agora_trust_level_settings (
    key VARCHAR(50) PRIMARY KEY,
    value TEXT NOT NULL,
    description TEXT
);

INSERT INTO agora_trust_level_settings (key, value, description) VALUES
    ('trust_level_1_threshold', '10', 'Reputation needed for Trust Level 1'),
    ('trust_level_2_threshold', '50', 'Reputation needed for Trust Level 2'),
    ('trust_level_3_threshold', '200', 'Reputation needed for Trust Level 3');

CREATE INDEX idx_trust_levels_user ON agora_trust_levels(user_id);
