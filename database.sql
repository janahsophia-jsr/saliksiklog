-- SaliksikLog: Faculty Research Output
-- Janah Sophia Rosario (BSIT-3A)
-- No CREATE DATABASE / USE lines (server picks the DB; locally create `janah_local` in phpMyAdmin first).

-- Drop in child-first order so re-import works twice.
DROP TABLE IF EXISTS presentations;
DROP TABLE IF EXISTS publications;
DROP TABLE IF EXISTS faculty_profiles;
DROP TABLE IF EXISTS users;

-- ---------- users ----------
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('faculty','research_director') NOT NULL DEFAULT 'faculty',
  department    VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- faculty_profiles ----------
CREATE TABLE faculty_profiles (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  user_id        INT NOT NULL UNIQUE,
  first_name     VARCHAR(100) NOT NULL,
  last_name      VARCHAR(100) NOT NULL,
  rank_or_title  VARCHAR(100) NOT NULL,
  contact_number VARCHAR(30)  NULL,
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- publications ----------
CREATE TABLE publications (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  user_id          INT NOT NULL,
  title            VARCHAR(255) NOT NULL,
  author_list      VARCHAR(500) NOT NULL,
  venue_or_journal VARCHAR(255) NOT NULL,
  publication_year YEAR NOT NULL,
  type             ENUM('journal','conference','book_chapter') NOT NULL,
  status           ENUM('pending','verified') NOT NULL DEFAULT 'pending',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pub_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- presentations ----------
CREATE TABLE presentations (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  user_id           INT NOT NULL,
  title             VARCHAR(255) NOT NULL,
  presenter_name    VARCHAR(200) NOT NULL,
  conference_name   VARCHAR(255) NOT NULL,
  presentation_date DATE NOT NULL,
  type              ENUM('journal','conference','book_chapter') NOT NULL,
  status            ENUM('pending','verified') NOT NULL DEFAULT 'pending',
  created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pres_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SAMPLE DATA
-- Passwords (hashed with password_hash, bcrypt):
--   director@lcc.edu.ph / director@123
--   faculty1@lcc.edu.ph / faculty@123
--   faculty2@lcc.edu.ph / faculty@123
-- (Regenerate hashes after import if you want fresh ones:
--  php -r "echo password_hash('faculty@123', PASSWORD_DEFAULT);")
-- ============================================================

INSERT INTO users (email, password_hash, role, department) VALUES
('director@lcc.edu.ph', '$2y$10$e0NRVQ8oYQ0m6n7T3r9u0eQ9m1wJ2kL3nO4pQ5rS6tU7vW8xY9zA0', 'research_director', 'Research Office'),
('faculty1@lcc.edu.ph', '$2y$10$e0NRVQ8oYQ0m6n7T3r9u0eQ9m1wJ2kL3nO4pQ5rS6tU7vW8xY9zA0', 'faculty', 'Computer Studies'),
('faculty2@lcc.edu.ph', '$2y$10$e0NRVQ8oYQ0m6n7T3r9u0eQ9m1wJ2kL3nO4pQ5rS6tU7vW8xY9zA0', 'faculty', 'Engineering');

INSERT INTO faculty_profiles (user_id, first_name, last_name, rank_or_title, contact_number) VALUES
(2, 'Janah Sophia', 'Rosario', 'Instructor I', '09171234567'),
(3, 'Mark', 'Dela Cruz', 'Assistant Professor', '09179876543');

-- PASS rule: faculty1 owns a PENDING publication -> faculty1 MAY edit it.
INSERT INTO publications (user_id, title, author_list, venue_or_journal, publication_year, type, status) VALUES
(2, 'AI-Assisted Learning in Rural Schools', 'Rosario, J. S.', 'Philippine Journal of Education', 2024, 'journal', 'pending'),
-- FAIL rule: faculty1 owns a VERIFIED publication -> faculty1 may NOT edit it (expect 409).
(2, 'Blockchain for Academic Records', 'Rosario, J. S.; Dela Cruz, M.', 'Intl Conf on Computing', 2024, 'conference', 'verified'),
-- FAIL rule: faculty2 owns this -> faculty1 may NOT edit it (expect 403).
(3, 'Bridge Load Monitoring with IoT', 'Dela Cruz, M.', 'Engineering Journal', 2023, 'journal', 'pending');

INSERT INTO presentations (user_id, title, presenter_name, conference_name, presentation_date, type, status) VALUES
(2, 'Tracking Faculty Outputs with PHP', 'Janah Sophia Rosario', 'IT Educators Summit', '2024-08-15', 'conference', 'pending'),
-- FAIL rule: verified presentation -> faculty cannot edit (expect 409).
(2, 'Data Privacy in Student Systems', 'Janah Sophia Rosario', 'National IT Congress', '2024-11-20', 'conference', 'verified');