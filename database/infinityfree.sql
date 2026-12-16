-- Personal Coding Portfolio — Relational MySQL Schema & Seed Data
-- Owner: John Roziller T. Gomisong
-- Compatible with MySQL 8+ and MariaDB (XAMPP)

-- InfinityFree / Shared Hosting Import (no CREATE DATABASE / USE statement)
-- Select your created database in phpMyAdmin first, then import this file.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `api_tokens`;
DROP TABLE IF EXISTS `messages`;
DROP TABLE IF EXISTS `experiences`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `skills`;
DROP TABLE IF EXISTS `social_links`;
DROP TABLE IF EXISTS `profile_settings`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Admin Users
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1b. API Bearer Tokens (for Postman & external REST API clients)
CREATE TABLE `api_tokens` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(100) NOT NULL DEFAULT 'Postman Client',
  `token_hash` CHAR(64) NOT NULL,
  `last_used_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_api_tokens_hash` (`token_hash`),
  KEY `idx_api_tokens_user` (`user_id`),
  CONSTRAINT `fk_api_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Site Profile & Appearance Settings (singleton row id = 1)
CREATE TABLE `profile_settings` (
  `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `full_name` VARCHAR(120) NOT NULL,
  `headline` VARCHAR(180) NOT NULL,
  `tagline` VARCHAR(255) DEFAULT NULL,
  `bio` TEXT NOT NULL,
  `location` VARCHAR(120) DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `availability_text` VARCHAR(140) NOT NULL DEFAULT 'Open to collaborations & internships',
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `avatar_path` VARCHAR(255) DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `resume_filename` VARCHAR(180) DEFAULT NULL,
  `default_theme` ENUM('dark', 'light') NOT NULL DEFAULT 'dark',
  `accent_color` VARCHAR(20) NOT NULL DEFAULT '#6366f1',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Social Links
CREATE TABLE `social_links` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `platform` VARCHAR(60) NOT NULL,
  `label` VARCHAR(120) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `icon_key` VARCHAR(40) NOT NULL DEFAULT 'link',
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_social_sort` (`is_visible`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Skills & Tech Stack
CREATE TABLE `skills` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `proficiency` TINYINT UNSIGNED NOT NULL DEFAULT 80,
  `level_label` VARCHAR(40) NOT NULL DEFAULT 'Proficient',
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_skills_category_sort` (`category`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Projects Showcase
CREATE TABLE `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(140) NOT NULL,
  `slug` VARCHAR(160) NOT NULL,
  `summary` VARCHAR(280) NOT NULL,
  `description_md` MEDIUMTEXT NOT NULL,
  `tech_stack` VARCHAR(255) NOT NULL,
  `category` VARCHAR(60) NOT NULL DEFAULT 'Web App',
  `thumbnail_path` VARCHAR(255) DEFAULT NULL,
  `github_url` VARCHAR(255) DEFAULT NULL,
  `live_url` VARCHAR(255) DEFAULT NULL,
  `bento_size` ENUM('normal', 'wide', 'featured') NOT NULL DEFAULT 'normal',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_slug` (`slug`),
  KEY `idx_projects_pub_sort` (`is_published`, `is_featured`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Experience, Leadership & Education Timeline
CREATE TABLE `experiences` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entry_type` ENUM('experience', 'education', 'leadership') NOT NULL DEFAULT 'experience',
  `role_title` VARCHAR(140) NOT NULL,
  `organization` VARCHAR(150) NOT NULL,
  `location` VARCHAR(120) DEFAULT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `start_date` VARCHAR(40) NOT NULL,
  `end_date` VARCHAR(40) NOT NULL DEFAULT 'Present',
  `description` TEXT NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_exp_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Contact Form Messages Inbox
CREATE TABLE `messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(60) NOT NULL DEFAULT '',
  `middle_name` VARCHAR(60) DEFAULT NULL,
  `last_name` VARCHAR(60) NOT NULL DEFAULT '',
  `sender_name` VARCHAR(180) NOT NULL,
  `sender_email` VARCHAR(150) NOT NULL,
  `sender_phone` VARCHAR(40) DEFAULT NULL,
  `sender_company` VARCHAR(120) DEFAULT NULL,
  `sender_social` VARCHAR(255) DEFAULT NULL,
  `preferred_contact` VARCHAR(40) NOT NULL DEFAULT 'Email',
  `subject` VARCHAR(180) NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_messages_read_created` (`is_read`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA — John Roziller T. Gomisong
-- Default admin login: username "roziller" (or email) / password "Admin@2028"
-- ============================================================================

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`) VALUES
(1, 'roziller', 'johnrozillergomisong@gmail.com', '$2y$12$tQfP71e7wWBUctEpTTxeFOETonSOp14mca0OrConGyzqcm35Fm9XO');

INSERT INTO `profile_settings` (
  `id`, `full_name`, `headline`, `tagline`, `bio`, `location`, `email`,
  `availability_text`, `is_available`, `avatar_path`, `resume_path`, `resume_filename`,
  `default_theme`, `accent_color`
) VALUES (
  1,
  'John Roziller T. Gomisong',
  'CS Student & Software Engineer / Full-Stack Web Developer',
  'Engineering reliable web systems from clean database schemas to thoughtful interfaces — while leading teams to ship on time.',
  'I am a 3rd-year Bachelor of Science in Computer Science student at Western Mindanao State University (Class of 2028) and Project Manager at StuckOnStack. I love turning complex requirements into maintainable full-stack applications using solid fundamentals — relational databases, clean backend architecture, and responsive user interfaces. Whether I am designing SQL schemas, building vanilla web tools, or coordinating sprint deliverables with a dev team, I focus on clarity, performance, and real-world usability.',
  'Zamboanga City, Philippines',
  'johnrozillergomisong@gmail.com',
  'Open to internships & dev collaborations',
  1,
  'uploads/avatars/john-roziller.jpg',
  NULL,
  NULL,
  'dark',
  '#6366f1'
);

INSERT INTO `social_links` (`platform`, `label`, `url`, `icon_key`, `sort_order`, `is_visible`) VALUES
('GitHub', 'RozillerCreates', 'https://github.com/RozillerCreates', 'github', 1, 1),
('Facebook', 'John Roziller T. Gomisong', 'https://www.facebook.com/john.roziller.t.gomisong', 'facebook', 2, 1),
('Email', 'johnrozillergomisong@gmail.com', 'mailto:johnrozillergomisong@gmail.com', 'mail', 3, 1);

INSERT INTO `skills` (`name`, `category`, `proficiency`, `level_label`, `sort_order`) VALUES
('HTML5 & Semantic Markup', 'Frontend', 92, 'Core', 1),
('CSS3 / Grid & Flexbox', 'Frontend', 90, 'Core', 2),
('JavaScript (ES6+)', 'Frontend', 88, 'Core', 3),
('Responsive UI & Accessibility', 'Frontend', 85, 'Proficient', 4),

('PHP 8 (PDO & Sessions)', 'Backend & Database', 90, 'Core', 1),
('MySQL & Relational Design', 'Backend & Database', 88, 'Core', 2),
('RESTful API Architecture', 'Backend & Database', 82, 'Proficient', 3),
('Web Security (CSRF/XSS/SQLi)', 'Backend & Database', 84, 'Proficient', 4),

('Git & GitHub Workflows', 'Tools & Engineering', 88, 'Core', 1),
('Data Structures & Algorithms', 'Tools & Engineering', 84, 'Proficient', 2),
('XAMPP / Apache / Linux CLI', 'Tools & Engineering', 82, 'Proficient', 3),
('Software Testing & Debugging', 'Tools & Engineering', 80, 'Proficient', 4),

('Project Management', 'Leadership', 90, 'Core', 1),
('Agile Sprint Planning', 'Leadership', 86, 'Proficient', 2),
('Technical Documentation', 'Leadership', 85, 'Proficient', 3),
('Team Coordination', 'Leadership', 92, 'Core', 4);

INSERT INTO `projects` (
  `title`, `slug`, `summary`, `description_md`, `tech_stack`, `category`,
  `thumbnail_path`, `github_url`, `live_url`, `bento_size`, `is_featured`, `is_published`, `sort_order`
) VALUES
(
  'HugaTiera — Gardening & Landscaping Marketplace',
  'hugatiera-marketplace',
  'Full-stack services marketplace for Zamboanga City connecting clients with local gardeners through structured service requests, versioned mutual agreements, and AI-assisted garden planning.',
  '## Overview\n**HugaTiera** is a full-stack Software Engineering platform built for Zamboanga City that bridges homeowners needing gardening and landscaping services with local gardeners.\n\n## Key Capabilities\n- **Two-Workflow Request Engine**: Supports both open general service requests and direct service provider inquiries.\n- **Versioned Mutual Agreements**: Structured scope, pricing, and schedule sign-off before booking confirmation.\n- **Multi-Role Dashboards**: Dedicated workflows for Clients, Gardeners, Clerks, and Moderators backed by a normalized 25-table MySQL relational schema.\n- **AI-Assisted Garden Planning**: Helps clients articulate yard dimensions, lighting conditions, and photo references.',
  'React 19, Node.js, Express 5, MySQL, REST API',
  'Full-Stack',
  'uploads/projects/hugatiera.png',
  'https://github.com/JohanBuenaventura/HugaTiera',
  NULL,
  'featured',
  1,
  1,
  1
),
(
  'Linux & VM Server Monitoring Console',
  'server-monitoring-dashboard',
  'Zero-framework three-tier Linux server telemetry platform connecting a WSL2 collector and VirtualBox Ubuntu VM SQLite3 daemon to a live Canvas 2D performance dashboard.',
  '## Architecture\nBuilt without third-party frameworks using Python 3 standard library (`http.server`, `sqlite3`, `hmac`, `threading`) and vanilla HTML/CSS/JS.\n\n## Core Features\n- **Real-Time Telemetry**: Reads live CPU, memory, disk, network, and process metrics directly from Linux `/proc` and `ps`.\n- **Authenticated RPC Bridge**: Streams JSON-lines snapshots over TCP with HMAC authentication to a VirtualBox VM storage daemon.\n- **Offline Resilience**: Automatically buffers snapshots and alerts locally when the VM is unreachable without interrupting the browser console.\n- **Interactive 5-Tab UI**: Live Canvas 2D utilization graphs, port checks, alert rules, and process inspection.',
  'Python 3, Vanilla JS, HTML5 Canvas, SQLite3, Linux',
  'Systems',
  'uploads/projects/server-monitoring.png',
  'https://github.com/codyy1/server-monitoring-dashboard',
  NULL,
  'wide',
  1,
  1,
  2
),
(
  'SeaPass — Ferry Reservation System',
  'seapass-ferry-reservation',
  'Full-stack online ferry booking platform for passenger and vehicle transport with voyage search, account management, automated email confirmations, and an admin panel.',
  '## Overview\n**SeaPass** streamlines island ferry travel by replacing manual counter booking with an online reservation flow for both passengers and vehicles.\n\n## Highlights\n- **Trip Search & Booking Flow**: Search available routes, select schedules, and complete reservations online.\n- **Automated Confirmations**: Integrates PHPMailer to deliver booking confirmation details directly to travelers.\n- **Passenger Accounts & Admin Module**: Manage booking history, user profiles, and vessel schedules backed by PHP and MySQL.',
  'PHP, MySQL, CSS3, PHPMailer',
  'Full-Stack',
  'uploads/projects/seapass.png',
  'https://github.com/Roziller/Ferry-Reservation-System---SeaPass',
  NULL,
  'normal',
  1,
  1,
  3
),
(
  'Creative Portfolio — Video & Photography',
  'creative-media-portfolio',
  'Cinematic personal showcase for video editing and photography work featuring a filmstrip hero, timed preloader sequence, photo gallery, and video reels.',
  '## Overview\nA dedicated creative web portfolio built from scratch to present video editing reels and photography projects with cinematic atmosphere.\n\n## Highlights\n- **Filmstrip Hero & Preloader**: Custom CSS animations and timed action countdown intro.\n- **Multi-Section Showcase**: Dedicated photo gallery (`gallery.html`) and video reels (`videos.html`) built with pure HTML5, CSS3, and vanilla JavaScript.',
  'HTML5, CSS3, Vanilla JS',
  'Frontend',
  'uploads/projects/creative-portfolio.png',
  'https://github.com/Roziller/My_Porftfolio',
  NULL,
  'normal',
  0,
  1,
  4
),
(
  'NextUp by YCB Tech — Digital Queues & Appointments',
  'ycb-tech',
  'Digital queue management, online appointments, and real-time turn tracking built by YCB Tech in Zamboanga City to streamline operations for local businesses.',
  '## Overview\n**NextUp by YCB Tech** is a digital queueing and appointment platform built by a three-person student-led technology team in Zamboanga City, Philippines. It helps customers skip physical waiting lines while giving local businesses a unified operations console.\n\n## Core Workflows\n- **Live Queue**: Customers join queues remotely with estimated wait times and real-time turn tracking.\n- **Appointments**: Browse available services and reserve online time slots in advance.\n- **Arrival Check-in**: Verify arrival via 50-meter geolocation check-in or instant QR code scan.\n- **Business Operations & Analytics**: Unified dashboard for walk-ins, bookings, staff dispatch, customer history, service station setup, and wait-time analytics.',
  'JavaScript, HTML5, CSS3, Web App, Netlify',
  'Full-Stack',
  'uploads/projects/ycb-tech.png',
  'https://github.com/RozillerCreates/ycb-tech',
  'https://ycb-company.netlify.app/',
  'featured',
  1,
  1,
  2
),
(
  'Mot-mot — Interactive Delivery & Map Story',
  'mot-mot-interactive-map',
  'Playful interactive storytelling web experience built with Leaflet Maps, custom HTML5 audio effects, animated scooter route tracking around Guiwan, and a photo gallery.',
  '## Overview\nAn interactive web experience combining real map routing with animated UI storytelling and sound effects.\n\n## Highlights\n- **Interactive Route Tracking**: Built with Leaflet.js to animate a delivery route across Guiwan with custom pins and overlays.\n- **Native HTML5 Audio & Gallery**: Synchronized sound effects and responsive photo memories powered by vanilla JavaScript and CSS.',
  'JavaScript, Leaflet.js, HTML5 Audio, CSS3',
  'Frontend',
  'uploads/projects/mot-mot.png',
  'https://github.com/Roziller/Mot-mot',
  NULL,
  'normal',
  0,
  1,
  6
);

INSERT INTO `experiences` (
  `entry_type`, `role_title`, `organization`, `location`, `logo_path`, `start_date`, `end_date`, `description`, `sort_order`
) VALUES
(
  'leadership',
  'Project Manager',
  'StuckOnStack',
  'Zamboanga City, PH',
  'uploads/experience/stuckonstack-logo.jpg',
  '2025',
  'Present',
  'Leading project planning, sprint scheduling, scope definition, and cross-functional coordination across developer teams. Ensuring code quality, clear technical specs, and consistent on-time delivery of full-stack software projects.',
  1
),
(
  'education',
  'BS in Computer Science (3rd Year)',
  'Western Mindanao State University',
  'Zamboanga City, PH',
  'uploads/experience/wmsu-logo.png',
  '2024',
  'Expected 2028',
  'Focusing on Software Engineering, Database Management Systems, Data Structures & Algorithms, and Full-Stack Web Development. Actively applying classroom theory to real-world web systems and collaborative student engineering projects.',
  2
);

INSERT INTO `messages` (
  `first_name`, `middle_name`, `last_name`, `sender_name`, `sender_email`,
  `sender_phone`, `sender_company`, `sender_social`, `preferred_contact`,
  `subject`, `body`, `is_read`, `ip_address`
) VALUES
(
  'Prof.',
  NULL,
  'Demo Reviewer',
  'Prof. Demo Reviewer',
  'reviewer@wmsu.edu.ph',
  '+63 917 555 0101',
  'Western Mindanao State University',
  'https://wmsu.edu.ph',
  'Email',
  'Great work on the Vanilla PHP Portfolio!',
  'Hi John Roziller,\n\nThis is a seeded sample message stored in MySQL so you can test reading, filtering, editing, marking as read/unread, and deleting messages inside your /admin/messages.php inbox.\n\nFeel free to delete this once you verify everything works!',
  0,
  '127.0.0.1'
);
