-- Enhanced Health Tracker Database Schema
-- Drop and recreate for clean upgrade
DROP DATABASE IF EXISTS health_tracker;
CREATE DATABASE health_tracker;
USE health_tracker;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Daily health records table
CREATE TABLE health_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    record_date DATE NOT NULL,
    steps INT DEFAULT 0,
    morning_weight DECIMAL(5,2),
    evening_weight DECIMAL(5,2),
    total_calories INT DEFAULT 0,
    breakfast_calories INT DEFAULT 0,
    lunch_calories INT DEFAULT 0,
    dinner_calories INT DEFAULT 0,
    admin_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_date (user_id, record_date)
);

-- Enhanced meal photos table
CREATE TABLE meal_photos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    record_date DATE NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner') NOT NULL,
    photo_path VARCHAR(255),
    has_meal BOOLEAN DEFAULT TRUE,
    meal_description TEXT,
    calories INT DEFAULT 0,
    admin_calories INT DEFAULT 0,
    admin_notes TEXT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_date_meal (user_id, record_date, meal_type)
);

-- Email notifications log
CREATE TABLE email_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    email_type ENUM('reminder', 'weekly_summary', 'custom') NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_by INT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (sent_by) REFERENCES users(id)
);

-- Admin activity log
CREATE TABLE admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    target_user_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (target_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, is_admin) 
VALUES ('admin', 'admin@healthtracker.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', TRUE);

-- Insert sample users for testing
INSERT INTO users (username, email, password_hash, is_admin) VALUES
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', FALSE),
('jane_smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', FALSE);

-- Sample health data for testing
INSERT INTO health_records (user_id, record_date, steps, morning_weight, evening_weight, total_calories, breakfast_calories, lunch_calories, dinner_calories) VALUES
(2, '2024-01-15', 8500, 70.5, 71.0, 2100, 400, 800, 900),
(2, '2024-01-16', 9200, 70.3, 70.8, 2250, 450, 850, 950),
(3, '2024-01-15', 7800, 65.2, 65.5, 1950, 350, 750, 850),
(3, '2024-01-16', 8100, 65.0, 65.3, 2000, 400, 800, 800);

-- Create indexes for better performance
CREATE INDEX idx_health_records_user_date ON health_records(user_id, record_date);
CREATE INDEX idx_meal_photos_user_date ON meal_photos(user_id, record_date);
CREATE INDEX idx_email_notifications_user ON email_notifications(user_id);
CREATE INDEX idx_admin_logs_admin ON admin_logs(admin_id);