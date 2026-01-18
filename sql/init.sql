CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id VARCHAR(20) UNIQUE NOT NULL,
  name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  points INT DEFAULT 0
);

CREATE TABLE activities (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) UNIQUE NOT NULL,
  title VARCHAR(100) NOT NULL,
  points INT NOT NULL,
  expires_at DATETIME NULL
);

CREATE TABLE scan_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  activity_id INT NOT NULL,
  scanned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_scan (user_id, activity_id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (activity_id) REFERENCES activities(id)
);

-- กิจกรรมตัวอย่าง
INSERT INTO activities(code, title, points, expires_at) VALUES
('XMAS2026', 'กิจกรรมคริสต์มาส', 10, '2026-12-25 23:59:59'),
('OI', 'ติด สอวน.', 100, NULL);
