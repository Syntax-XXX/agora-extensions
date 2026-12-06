-- Create badges and user_badges tables
CREATE TABLE IF NOT EXISTS agora_badges (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    slug VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) NOT NULL,
    is_automatic INTEGER DEFAULT 1,
    criteria TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS agora_user_badges (
    user_id INTEGER NOT NULL,
    badge_id INTEGER NOT NULL,
    awarded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    awarded_by INTEGER,
    PRIMARY KEY (user_id, badge_id)
);

INSERT INTO agora_badges (slug, name, description, icon, is_automatic, criteria) VALUES
    ('first_post', 'First Post', 'Posted your first message', 'pencil', 1, '{"event": "post.created", "count": 1}'),
    ('post_10', 'Regular', 'Posted 10 messages', 'message', 1, '{"event": "post.created", "count": 10}'),
    ('post_100', 'Veteran', 'Posted 100 messages', 'trophy', 1, '{"event": "post.created", "count": 100}'),
    ('first_solution', 'Helper', 'Provided a solution', 'check', 1, '{"event": "solution.marked", "count": 1}'),
    ('year_member', 'Loyal Member', 'Member for 1 year', 'calendar', 1, '{"event": "user.registered", "months": 12}'),
    ('popular_post', 'Popular Post', 'Received 10+ reactions on a post', 'star', 1, '{"event": "reaction.given", "post_reactions": 10}');

CREATE INDEX idx_user_badges_user ON agora_user_badges(user_id);
CREATE INDEX idx_user_badges_badge ON agora_user_badges(badge_id);
