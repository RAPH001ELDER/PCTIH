CREATE DATABASE IF NOT EXISTS pctih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pctih;

CREATE TABLE roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30),
  password VARCHAR(255) NOT NULL,
  location VARCHAR(120),
  interests TEXT,
  experience ENUM('Complete Beginner','Basic Knowledge','Intermediate','Advanced') DEFAULT 'Complete Beginner',
  bio TEXT,
  skills TEXT,
  avatar VARCHAR(255),
  role ENUM('member','admin') DEFAULT 'member',
  active TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role),
  INDEX idx_users_active (active)
) ENGINE=InnoDB;

CREATE TABLE member_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  biography TEXT,
  learning_interests TEXT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT,
  event_date DATETIME,
  location VARCHAR(180),
  capacity INT UNSIGNED DEFAULT 50,
  status ENUM('Upcoming','Registration Open','Registration Closed','Completed','Cancelled') DEFAULT 'Upcoming',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_events_date (event_date),
  INDEX idx_events_status (status)
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('Registered','Attended','Cancelled') DEFAULT 'Registered',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_member (event_id,user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE resources (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  description TEXT,
  category VARCHAR(80),
  url VARCHAR(500),
  file_path VARCHAR(255),
  published TINYINT(1) DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_resources_category (category),
  INDEX idx_resources_published (published)
) ENGINE=InnoDB;

CREATE TABLE discussions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  body TEXT NOT NULL,
  category VARCHAR(80) DEFAULT 'General',
  status VARCHAR(30) DEFAULT 'Open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_discussions_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  discussion_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (discussion_id) REFERENCES discussions(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mentorship_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  member_id INT UNSIGNED NOT NULL,
  mentor_name VARCHAR(120),
  area VARCHAR(120),
  note TEXT,
  status ENUM('Pending','Accepted','Rejected','Active','Completed') DEFAULT 'Pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (member_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pctih_sessions (
  session_id VARCHAR(128) NOT NULL PRIMARY KEY,
  session_data MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,
  INDEX idx_pctih_sessions_activity (last_activity)
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(120),
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO users(full_name,email,password,location,interests,experience,bio,skills,role)
VALUES
('Admin User','admin@pctih.sl','$2y$10$ncHVAVmrt/kAjXBVsKR9Ye8XrnFzfXCsI.fHr0Z6w8V/WF1AItsUm','Freetown','Technology and Innovation','Advanced','PCTIH platform administrator','ICT, Web Development, Leadership','admin'),
('Amina Sesay','member@pctih.sl','$2y$10$.oE10cpTApobiE4Y1kKqMOwo97vE5amnUM9FKkX9Szhsm/ck3/R3u','Freetown','Web Development, Digital Skills','Complete Beginner','Aspiring technology learner exploring practical digital skills.','ICT Foundations, HTML, CSS','member');

INSERT INTO events(title,description,event_date,location,capacity,status) VALUES
('Practical Web Development Workshop','Build and publish a responsive website using HTML, CSS and JavaScript.','2026-12-12 10:00:00','Freetown / PCTIH Training Venue',40,'Registration Open'),
('Technology Learning Community Meetup','Share ideas, meet mentors and explore practical technology pathways.','2026-12-19 15:00:00','Online',100,'Upcoming'),
('ICT and Computer Skills Lab','Practise essential computer and digital literacy skills in a hands-on session.','2027-01-16 09:30:00','Freetown / PCTIH Training Venue',35,'Upcoming');

INSERT INTO resources(title,description,category,url,published) VALUES
('HTML and CSS Foundations','A beginner-friendly guide to building accessible web pages.','HTML & CSS','https://developer.mozilla.org/docs/Learn',1),
('Python for Absolute Beginners','Learn variables, loops, functions and practical problem solving.','Python','https://www.python.org/about/gettingstarted/',1),
('Cybersecurity Fundamentals','Learn core concepts for safer use of networks and digital systems.','Cybersecurity','https://www.coursera.org/browse/information-technology/security',1),
('Digital and Career Skills','Planning practical learning and professional development in technology.','Career Development','https://www.w3schools.com/',1);
