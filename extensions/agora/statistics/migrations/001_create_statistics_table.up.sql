-- Create statistics table for tracking events
CREATE TABLE IF NOT EXISTS agora_statistics (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    event_type VARCHAR(50) NOT NULL,
    event_data TEXT,
    recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_stat_type(event_type),
    INDEX idx_stat_date(recorded_at)
);
