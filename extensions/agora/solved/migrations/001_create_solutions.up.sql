CREATE TABLE solutions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    thread_id INT NOT NULL,
    post_id INT NOT NULL,
    marked_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_solution (thread_id),
    INDEX idx_thread (thread_id)
);
