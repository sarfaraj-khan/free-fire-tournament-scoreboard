-- Free Fire Tournament Scoreboard
-- Example registration table used by scoreboard.admin.php
-- Only teams with status = 'PAID' appear in the admin dropdown.
-- image_path = logo file name inside the rn4/ folder, or 'N/A' for an auto-generated avatar.

CREATE TABLE IF NOT EXISTS team_regs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_name VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) DEFAULT 'N/A',
    status VARCHAR(20) DEFAULT 'PENDING',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample teams (delete or replace with your own)
INSERT INTO team_regs (team_name, image_path, status) VALUES
('Team Alpha', 'N/A', 'PAID'),
('Team Bravo', 'N/A', 'PAID'),
('Team Charlie', 'N/A', 'PAID');
