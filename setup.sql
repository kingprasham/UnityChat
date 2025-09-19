-- File: setup.sql
-- Description: Enhanced database structure for unified messaging platform

CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(255) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE `accounts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `provider` VARCHAR(50) NOT NULL,
  `account_identifier` VARCHAR(255) NOT NULL,
  `access_token` TEXT,
  `refresh_token` TEXT,
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_account` (`user_id`, `provider`, `account_identifier`)
);

CREATE TABLE `conversations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `account_id` INT NOT NULL,
  `contact_name` VARCHAR(255) NOT NULL,
  `contact_identifier` VARCHAR(255) NOT NULL,
  `last_message` TEXT,
  `last_message_time` TIMESTAMP,
  `platform` VARCHAR(50),
  `unread_count` INT DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_conversation` (`account_id`, `contact_identifier`)
);

CREATE TABLE `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT NOT NULL,
  `account_id` INT NOT NULL,
  `content` TEXT NOT NULL,
  `message_id` VARCHAR(255), -- External message ID for tracking
  `timestamp` TIMESTAMP NOT NULL,
  `is_outgoing` BOOLEAN NOT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `status` VARCHAR(50) DEFAULT 'sent',
  `platform` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`conversation_id`) REFERENCES `conversations`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`) ON DELETE CASCADE,
  INDEX `idx_conversation_timestamp` (`conversation_id`, `timestamp`)
);

-- Insert Sample Data
INSERT INTO `users` (`username`, `password_hash`) VALUES ('demo', 'password');

INSERT INTO `accounts` (`user_id`, `provider`, `account_identifier`, `is_active`) VALUES
(1, 'gmail', 'demo@gmail.com', TRUE),
(1, 'whatsapp', '+15551234567', FALSE); -- Initially inactive until connected

INSERT INTO `conversations` (`account_id`, `contact_name`, `contact_identifier`, `last_message`, `last_message_time`, `platform`, `unread_count`, `updated_at`) VALUES
(1, 'Alice Johnson', 'alice@example.com', 'Hey Alice! Things are going well.', NOW() - INTERVAL 4 MINUTE, 'gmail', 0, NOW() - INTERVAL 4 MINUTE),
(1, 'Bob Wilson', 'bob@company.com', 'Thanks for the quick response!', NOW() - INTERVAL 1 HOUR, 'gmail', 1, NOW() - INTERVAL 1 HOUR),
(1, 'Project Team', 'team@project.com', 'Meeting scheduled for tomorrow at 10 AM', NOW() - INTERVAL 2 HOUR, 'gmail', 0, NOW() - INTERVAL 2 HOUR);

INSERT INTO `messages` (`conversation_id`, `account_id`, `content`, `timestamp`, `is_outgoing`, `is_read`, `platform`, `status`) VALUES
-- Conversation with Alice
(1, 1, 'Hi there! Just checking in on the project status.', NOW() - INTERVAL 5 MINUTE, 0, 1, 'gmail', 'delivered'),
(1, 1, 'Hey Alice! Things are going well. I should have an update for you by EOD.', NOW() - INTERVAL 4 MINUTE, 1, 1, 'gmail', 'sent'),

-- Conversation with Bob
(2, 1, 'Could you review the latest proposal when you have time?', NOW() - INTERVAL 2 HOUR, 1, 1, 'gmail', 'sent'),
(2, 1, 'Thanks for the quick response!', NOW() - INTERVAL 1 HOUR, 0, 0, 'gmail', 'delivered'),

-- Conversation with Project Team
(3, 1, 'Meeting scheduled for tomorrow at 10 AM', NOW() - INTERVAL 2 HOUR, 0, 1, 'gmail', 'delivered');