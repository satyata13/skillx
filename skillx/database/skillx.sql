-- =====================================================================
--  SkillX : Student Skill Exchange Management Platform
--  Database schema + sample data (MySQL 5.7+ / MariaDB 10.2+)
--  Import via phpMyAdmin -> Import, or:  mysql -u root < skillx.sql
-- =====================================================================

DROP DATABASE IF EXISTS skillx;
CREATE DATABASE skillx CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE skillx;

-- ---------------------------------------------------------------------
-- 1. USERS (students + admin)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    name               VARCHAR(100) NOT NULL,
    email              VARCHAR(150) NOT NULL UNIQUE,
    password           VARCHAR(255) NOT NULL,
    department         VARCHAR(100) DEFAULT NULL,
    year               TINYINT      DEFAULT NULL,
    bio                TEXT         DEFAULT NULL,
    avatar             VARCHAR(255) DEFAULT NULL,          -- file name in uploads/avatars
    availability_days  VARCHAR(40)  DEFAULT NULL,          -- e.g. 'Mon,Wed,Sat'
    availability_time  ENUM('Morning','Afternoon','Evening','Flexible') NOT NULL DEFAULT 'Flexible',
    linkedin           VARCHAR(255) DEFAULT NULL,
    github             VARCHAR(255) DEFAULT NULL,
    role               ENUM('student','admin')  NOT NULL DEFAULT 'student',
    status             ENUM('active','blocked') NOT NULL DEFAULT 'active',
    credits            INT NOT NULL DEFAULT 0,             -- spendable credit balance (see credit_transactions)
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- 2. CATEGORIES  &  3. SKILLS (master catalog managed by admin)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE skills (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL UNIQUE,
    category_id  INT NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 4. USER_SKILLS (offer = can teach, want = wants to learn)
-- ---------------------------------------------------------------------
CREATE TABLE user_skills (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT NOT NULL,
    skill_id  INT NOT NULL,
    type      ENUM('offer','want') NOT NULL,
    level     ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Beginner',
    UNIQUE KEY uq_user_skill (user_id, skill_id, type),
    FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 5. EXCHANGE_REQUESTS ("I teach you X, you teach me Y", or a credit lesson:
--    "teach me Y and I pay in credits", where offer_skill_id is NULL)
-- ---------------------------------------------------------------------
CREATE TABLE exchange_requests (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    sender_id       INT NOT NULL,
    receiver_id     INT NOT NULL,
    offer_skill_id  INT NULL,                          -- NULL for a credit lesson
    want_skill_id   INT NOT NULL,
    kind            ENUM('swap','credit') NOT NULL DEFAULT 'swap',
    message         TEXT,
    status          ENUM('pending','accepted','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)      REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (receiver_id)    REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (offer_skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    FOREIGN KEY (want_skill_id)  REFERENCES skills(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 6. SESSIONS (learning sessions for an accepted exchange)
-- ---------------------------------------------------------------------
CREATE TABLE sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    request_id    INT NOT NULL,
    scheduled_at  DATETIME NOT NULL,
    duration_min  INT NOT NULL DEFAULT 60,
    mode          ENUM('Online','Offline') NOT NULL DEFAULT 'Online',
    location      VARCHAR(255) DEFAULT NULL,
    notes         TEXT,
    status        ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
    checkin_code  CHAR(4) NOT NULL DEFAULT '0000',   -- shown to the booker, entered by the partner
    checked_in_at DATETIME DEFAULT NULL,             -- set when the partner confirms attendance
    credits       INT NOT NULL DEFAULT 0,            -- credit lessons: amount taken from the learner
    credit_status ENUM('none','held','paid','refunded') NOT NULL DEFAULT 'none',
    created_by    INT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 7. MESSAGES (one-to-one chat)
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    sender_id    INT NOT NULL,
    receiver_id  INT NOT NULL,
    body         TEXT NOT NULL,
    is_read      TINYINT(1) NOT NULL DEFAULT 0,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 8. REVIEWS (rating after a completed exchange)
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    request_id   INT NOT NULL,
    reviewer_id  INT NOT NULL,
    reviewee_id  INT NOT NULL,
    rating       TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment      TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (request_id, reviewer_id),
    FOREIGN KEY (request_id)  REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 9. NOTIFICATIONS (in-app alerts)
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    type        VARCHAR(30) NOT NULL,      -- request, accepted, declined, session, completed, review, system
    message     VARCHAR(255) NOT NULL,
    link        VARCHAR(255) DEFAULT NULL,
    is_read     TINYINT(1) NOT NULL DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user (user_id, is_read),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 10. BOOKMARKS (saved students)
-- ---------------------------------------------------------------------
CREATE TABLE bookmarks (
    user_id     INT NOT NULL,
    target_id   INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, target_id),
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (target_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 11. REPORTS (students flag misuse; admin reviews)
-- ---------------------------------------------------------------------
CREATE TABLE reports (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id  INT NOT NULL,
    reported_id  INT NOT NULL,
    reason       ENUM('No-show','Inappropriate behaviour','Spam','Fake profile','Other') NOT NULL,
    details      TEXT,
    status       ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 12. ENDORSEMENTS (after a completed swap, vouch for the skill your partner taught)
-- ---------------------------------------------------------------------
CREATE TABLE endorsements (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    request_id   INT NOT NULL,
    endorser_id  INT NOT NULL,
    user_id      INT NOT NULL,          -- the student being endorsed
    skill_id     INT NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_endorse (request_id, endorser_id),
    FOREIGN KEY (request_id)  REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (endorser_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id)    REFERENCES skills(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 13. SKILL_REQUESTS ("help wanted" board)
-- ---------------------------------------------------------------------
CREATE TABLE skill_requests (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    skill_id        INT NOT NULL,          -- what they want to learn
    offer_skill_id  INT DEFAULT NULL,      -- what they can teach in return
    details         VARCHAR(300) DEFAULT NULL,
    needed_by       DATE DEFAULT NULL,
    status          ENUM('open','closed') NOT NULL DEFAULT 'open',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)        REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (skill_id)       REFERENCES skills(id) ON DELETE CASCADE,
    FOREIGN KEY (offer_skill_id) REFERENCES skills(id) ON DELETE SET NULL
);

-- ---------------------------------------------------------------------
-- 14. SESSION_PLANS (AI planner output, cached per swap and skill)
-- ---------------------------------------------------------------------
CREATE TABLE session_plans (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    request_id  INT NOT NULL,
    skill_id    INT NOT NULL,
    level       ENUM('Beginner','Intermediate','Advanced') NOT NULL,
    source      ENUM('builtin','gemini') NOT NULL DEFAULT 'builtin',
    plan_json   TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan (request_id, skill_id),
    FOREIGN KEY (request_id) REFERENCES exchange_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id)   REFERENCES skills(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 15. ASSISTANT_LOGS (questions asked to the AI assistant, for analytics)
-- ---------------------------------------------------------------------
CREATE TABLE assistant_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    question    VARCHAR(500) NOT NULL,
    intent      VARCHAR(40) NOT NULL,
    source      ENUM('builtin','gemini') NOT NULL DEFAULT 'builtin',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- 16. CREDIT_TRANSACTIONS (ledger: every change to a student's credits)
--     welcome +30 | hold -cost when a lesson is booked | earn +cost to the tutor
--     at check-in | refund +cost when a lesson is cancelled | redeem -cost |
--     redeem_refund +cost if the admin rejects | admin +/- adjustment
-- ---------------------------------------------------------------------
CREATE TABLE credit_transactions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    amount      INT NOT NULL,                      -- positive = in, negative = out
    type        ENUM('welcome','hold','earn','refund','redeem','redeem_refund','admin') NOT NULL,
    session_id  INT DEFAULT NULL,
    note        VARCHAR(255) NOT NULL,
    balance_after INT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE SET NULL,
    INDEX (user_id, created_at)
);

-- ---------------------------------------------------------------------
-- 17. REDEMPTIONS (tutors trade earned credits for rewards; admin fulfils)
-- ---------------------------------------------------------------------
CREATE TABLE redemptions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    reward      VARCHAR(40) NOT NULL,              -- key in CREDIT_REWARDS (includes/credits.php)
    cost        INT NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    admin_note  VARCHAR(255) DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    decided_at  DATETIME DEFAULT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================================================================
--  SAMPLE DATA
--  Admin   : admin@skillx.com / admin123
--  Students: any email below  / password123
-- =====================================================================
INSERT INTO users (name, email, password, department, year, bio, availability_days, availability_time, linkedin, github, role) VALUES
('Admin',        'admin@skillx.com', '$2y$10$Mq9AjpjAJXJoxr2J56T5EOH/si8aLEJu1a4QqrQ0ZpeIesMyoAPP6', 'Administration', NULL, 'Platform administrator.', NULL, 'Flexible', NULL, NULL, 'admin'),
('Garv Diga',    'garv@muj.edu',   '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Information Technology', 3, 'Full-stack learner. Happy to teach Java and DSA, want to get better at UI design.', 'Mon,Wed,Sat,Sun', 'Evening', 'https://linkedin.com/in/garvdiga', 'https://github.com/garvdiga', 'student'),
('Arnav Bhatt',  'arnav@muj.edu',  '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Information Technology', 3, 'ML enthusiast. I can teach Python and machine learning basics.', 'Tue,Thu,Sat', 'Evening', NULL, 'https://github.com/arnavb', 'student'),
('Priya Sharma', 'priya@muj.edu',  '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Computer Science', 2, 'Designer at heart. Figma and UI/UX, looking to learn Java.', 'Wed,Fri,Sat', 'Afternoon', 'https://linkedin.com/in/priyasharma', NULL, 'student'),
('Rohan Mehta',  'rohan@muj.edu',  '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Electronics', 3, 'Guitarist and photographer. Want to learn web development.', 'Sat,Sun', 'Evening', NULL, NULL, 'student'),
('Ananya Gupta', 'ananya@muj.edu', '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Computer Science', 4, 'Web developer and public speaking club lead.', 'Mon,Tue,Thu', 'Evening', 'https://linkedin.com/in/ananyag', 'https://github.com/ananyag', 'student'),
('Kabir Singh',  'kabir@muj.edu',  '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Mechanical', 2, 'CAD and video editing. Want to learn Python.', 'Fri,Sat', 'Morning', NULL, NULL, 'student'),
('Meera Iyer',   'meera@muj.edu',  '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Data Science', 2, 'Spreadsheets and SQL person. Want to pick up photography.', 'Mon,Wed,Fri', 'Afternoon', NULL, NULL, 'student'),
('Aditya Rao',   'aditya@muj.edu', '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Computer Science', 3, 'Competitive programmer. C++ and DSA, every day.', 'Tue,Thu,Sun', 'Evening', NULL, 'https://github.com/adityarao', 'student'),
('Sana Khan',    'sana@muj.edu',   '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Information Technology', 2, 'Lived in Lyon for two years. French and spoken English tutor.', 'Mon,Sat,Sun', 'Morning', NULL, NULL, 'student'),
('Ishaan Verma', 'ishaan@muj.edu', '$2y$10$A1gsXe7IkkzuvBn.tMc2w.pLgQb6i2zND3asjrlT8q8y6HMZIwFhq', 'Electronics', 4, 'Shoots campus events. Learning ML for my final-year project.', 'Wed,Sat', 'Flexible', NULL, NULL, 'student');

INSERT INTO categories (name) VALUES
('Programming'), ('Design'), ('Data & AI'), ('Languages'), ('Music & Arts'), ('Soft Skills');

INSERT INTO skills (name, category_id) VALUES
('Java', 1), ('Python', 1), ('Web Development', 1), ('Data Structures & Algorithms', 1), ('C++', 1),
('UI/UX Design', 2), ('Figma', 2), ('Video Editing', 2), ('AutoCAD', 2),
('Machine Learning', 3), ('SQL & Databases', 3), ('Excel & Data Analysis', 3),
('French', 4), ('German', 4), ('Spoken English', 4),
('Guitar', 5), ('Photography', 5), ('Sketching', 5),
('Public Speaking', 6), ('Resume & Interview Prep', 6);

-- skill ids: 1 Java, 2 Python, 3 Web Dev, 4 DSA, 5 C++, 6 UI/UX, 7 Figma, 8 Video Editing, 9 AutoCAD,
-- 10 ML, 11 SQL, 12 Excel, 13 French, 14 German, 15 Spoken English, 16 Guitar, 17 Photography,
-- 18 Sketching, 19 Public Speaking, 20 Resume & Interview Prep
INSERT INTO user_skills (user_id, skill_id, type, level) VALUES
(2, 1, 'offer', 'Advanced'), (2, 4, 'offer', 'Intermediate'), (2, 11, 'offer', 'Intermediate'),
(2, 6, 'want', 'Beginner'),  (2, 16, 'want', 'Beginner'),
(3, 2, 'offer', 'Advanced'), (3, 10, 'offer', 'Intermediate'),
(3, 3, 'want', 'Beginner'),  (3, 19, 'want', 'Beginner'), (3, 13, 'want', 'Beginner'),
(4, 6, 'offer', 'Advanced'), (4, 7, 'offer', 'Advanced'), (4, 18, 'offer', 'Intermediate'),
(4, 1, 'want', 'Beginner'),  (4, 4, 'want', 'Beginner'),
(5, 16, 'offer', 'Advanced'), (5, 17, 'offer', 'Intermediate'),
(5, 3, 'want', 'Beginner'),  (5, 1, 'want', 'Beginner'),
(6, 3, 'offer', 'Advanced'), (6, 19, 'offer', 'Advanced'), (6, 20, 'offer', 'Intermediate'),
(6, 10, 'want', 'Beginner'), (6, 13, 'want', 'Beginner'), (6, 4, 'want', 'Beginner'),
(7, 9, 'offer', 'Advanced'), (7, 8, 'offer', 'Intermediate'),
(7, 2, 'want', 'Beginner'),  (7, 12, 'want', 'Beginner'),
(8, 12, 'offer', 'Advanced'), (8, 11, 'offer', 'Advanced'),
(8, 17, 'want', 'Beginner'), (8, 13, 'want', 'Beginner'),
(9, 5, 'offer', 'Advanced'), (9, 4, 'offer', 'Advanced'),
(9, 16, 'want', 'Beginner'), (9, 19, 'want', 'Beginner'),
(10, 13, 'offer', 'Advanced'), (10, 15, 'offer', 'Advanced'),
(10, 2, 'want', 'Beginner'), (10, 6, 'want', 'Beginner'),
(11, 17, 'offer', 'Advanced'), (11, 8, 'offer', 'Advanced'),
(11, 10, 'want', 'Beginner'), (11, 11, 'want', 'Beginner');

INSERT INTO exchange_requests (sender_id, receiver_id, offer_skill_id, want_skill_id, message, status, created_at) VALUES
(4, 2, 6, 1,  'Hi Garv! I can teach you UI/UX basics in Figma if you help me with Java OOP.', 'pending',   NOW() - INTERVAL 3 HOUR),
(2, 5, 1, 16, 'Hey Rohan, Java for guitar? Weekends work for me.',                           'accepted',  NOW() - INTERVAL 6 DAY),
(3, 6, 2, 3,  'Python for web dev? I can start with NumPy and Pandas.',                      'completed', NOW() - INTERVAL 20 DAY),
(7, 3, 9, 2,  'I can teach AutoCAD in exchange for Python basics.',                          'rejected',  NOW() - INTERVAL 15 DAY),
(10, 3, 13, 2, 'Bonjour! French for Python?',                                                'accepted',  NOW() - INTERVAL 4 DAY),
(11, 8, 17, 11, 'Photography walks for SQL lessons?',                                        'completed', NOW() - INTERVAL 25 DAY),
(9, 6, 4, 19, 'DSA prep in exchange for public speaking tips before placements.',            'completed', NOW() - INTERVAL 30 DAY);

INSERT INTO sessions (request_id, scheduled_at, duration_min, mode, location, notes, status, checkin_code, checked_in_at, created_by) VALUES
(2, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '17:00:00'),  60, 'Offline', 'Library discussion room 2', 'Java basics and first guitar chords', 'scheduled', '4821', NULL, 2),
(2, TIMESTAMP(CURDATE() + INTERVAL 9 DAY, '17:00:00'),  60, 'Offline', 'Music room, AB2', 'OOP and strumming patterns', 'scheduled', '7395', NULL, 5),
(5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '10:00:00'),  45, 'Online',  'https://meet.google.com/abc-defg-hij', 'French greetings / Python setup', 'scheduled', '1608', NULL, 10),
(5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:00:00'),  45, 'Online',  'https://meet.google.com/abc-defg-hij', 'Intro call', 'scheduled', '5532', NULL, 10),
(3, TIMESTAMP(CURDATE() - INTERVAL 14 DAY, '18:00:00'), 90, 'Online',  'https://meet.google.com/xyz-abcd-efg', 'Python intro', 'completed', '2290', TIMESTAMP(CURDATE() - INTERVAL 14 DAY, '18:04:00'), 3),
(3, TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '18:30:00'), 90, 'Online',  'https://meet.google.com/xyz-abcd-efg', 'HTML and CSS intro', 'completed', '6614', TIMESTAMP(CURDATE() - INTERVAL 10 DAY, '18:33:00'), 6),
(6, TIMESTAMP(CURDATE() - INTERVAL 18 DAY, '16:00:00'), 120, 'Offline', 'Main gate', 'Golden-hour photo walk', 'completed', '9047', TIMESTAMP(CURDATE() - INTERVAL 18 DAY, '16:02:00'), 11),
(7, TIMESTAMP(CURDATE() - INTERVAL 24 DAY, '19:00:00'), 60, 'Online',  'https://meet.google.com/dsa-prep-xyz', 'Arrays and two pointers', 'completed', '3381', TIMESTAMP(CURDATE() - INTERVAL 24 DAY, '19:01:00'), 9),
(7, TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '19:00:00'), 60, 'Offline', 'Seminar hall', 'Mock presentation', 'completed', '7720', TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '19:05:00'), 6);

INSERT INTO messages (sender_id, receiver_id, body, is_read, created_at) VALUES
(2, 5, 'Hey Rohan, does Saturday 5 PM work for our first session?', 1, NOW() - INTERVAL 2 DAY),
(5, 2, 'Perfect, see you at the library!', 0, NOW() - INTERVAL 1 DAY),
(4, 2, 'Sent you a request, let me know!', 0, NOW() - INTERVAL 3 HOUR);

INSERT INTO reviews (request_id, reviewer_id, reviewee_id, rating, comment) VALUES
(3, 3, 6, 5, 'Ananya explained HTML and CSS really clearly.'),
(3, 6, 3, 4, 'Great Python sessions, very patient.'),
(6, 8, 11, 5, 'Learnt more about composition in one walk than a whole course.'),
(6, 11, 8, 5, 'Meera made joins finally make sense.'),
(7, 6, 9, 5, 'Aditya is a brilliant DSA teacher.'),
(7, 9, 6, 4, 'Very useful mock presentation feedback.');

INSERT INTO notifications (user_id, type, message, link, is_read, created_at) VALUES
(2, 'request',  'Priya Sharma sent you a swap request: UI/UX Design for Java', 'requests.php', 0, NOW() - INTERVAL 3 HOUR),
(2, 'session',  'Rohan Mehta scheduled a session for your Java and Guitar swap', 'sessions.php', 0, NOW() - INTERVAL 1 DAY),
(2, 'accepted', 'Rohan Mehta accepted your swap request', 'requests.php?tab=active', 1, NOW() - INTERVAL 5 DAY),
(2, 'system',   'Welcome to SkillX. Add skills to start getting matches.', 'skills.php', 1, NOW() - INTERVAL 10 DAY);

INSERT INTO bookmarks (user_id, target_id) VALUES (2, 4), (2, 9);

INSERT INTO reports (reporter_id, reported_id, reason, details, status) VALUES
(6, 7, 'No-show', 'Booked a session twice and did not turn up either time.', 'open');

INSERT INTO endorsements (request_id, endorser_id, user_id, skill_id) VALUES
(3, 3, 6, 3),    -- Arnav vouches for Ananya's Web Development
(3, 6, 3, 2),    -- Ananya vouches for Arnav's Python
(6, 8, 11, 17),  -- Meera vouches for Ishaan's Photography
(6, 11, 8, 11),  -- Ishaan vouches for Meera's SQL
(7, 6, 9, 4);    -- Ananya vouches for Aditya's DSA

INSERT INTO skill_requests (user_id, skill_id, offer_skill_id, details, needed_by, status, created_at) VALUES
(6, 13, 19, 'Conversation practice before my exchange semester in Lyon.', CURDATE() + INTERVAL 30 DAY, 'open', NOW() - INTERVAL 1 DAY),
(7, 2, 9, 'Python basics for a MATLAB-to-Python lab switch.', CURDATE() + INTERVAL 14 DAY, 'open', NOW() - INTERVAL 2 DAY),
(11, 10, 17, 'Need ML fundamentals for my final-year project. Can pay back with photo walks.', CURDATE() + INTERVAL 21 DAY, 'open', NOW() - INTERVAL 5 HOUR),
(4, 1, 7, 'Java OOP before mid-sems.', CURDATE() + INTERVAL 10 DAY, 'open', NOW() - INTERVAL 3 DAY);

-- ---------------------------------------------------------------------
-- Credits sample data
-- Every student gets 30 welcome credits. Ishaan takes guitar lessons from
-- Rohan for credits (10 credits per hour): one lesson paid, one booked
-- (credits held). Kabir has asked Garv for a Java lesson for credits.
-- ---------------------------------------------------------------------
INSERT INTO exchange_requests (sender_id, receiver_id, offer_skill_id, want_skill_id, kind, message, status, created_at) VALUES
(11, 5, NULL, 16, 'credit', 'Hi Rohan, I would like to learn guitar basics. Happy to pay in credits.', 'accepted', NOW() - INTERVAL 9 DAY),
(7, 2, NULL, 1,  'credit', 'Could you teach me Java basics? I can pay in credits.', 'pending', NOW() - INTERVAL 2 HOUR);

INSERT INTO sessions (request_id, scheduled_at, duration_min, mode, location, notes, status, checkin_code, checked_in_at, credits, credit_status, created_by) VALUES
(8, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '18:00:00'), 60, 'Offline', 'Music room, AB2', 'Holding the guitar, first three chords', 'completed', '6150', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '18:03:00'), 10, 'paid', 11),
(8, TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '18:00:00'), 90, 'Offline', 'Music room, AB2', 'Strumming patterns and a first song', 'scheduled', '2847', NULL, 15, 'held', 11);

UPDATE users SET credits = 30 WHERE role = 'student';
INSERT INTO credit_transactions (user_id, amount, type, session_id, note, balance_after, created_at)
SELECT id, 30, 'welcome', NULL, 'Welcome credits', 30, created_at - INTERVAL 30 DAY FROM users WHERE role = 'student';

UPDATE users SET credits = credits - 25 WHERE id = 11;
UPDATE users SET credits = credits + 10 WHERE id = 5;
INSERT INTO credit_transactions (user_id, amount, type, session_id, note, balance_after, created_at) VALUES
(11, -10, 'hold', 10, 'Held for Guitar lesson with Rohan Mehta', 20, NOW() - INTERVAL 8 DAY),
(5,   10, 'earn', 10, 'Taught Guitar to Ishaan Verma (60 min)', 40, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '18:03:00')),
(11, -15, 'hold', 11, 'Held for Guitar lesson with Rohan Mehta', 5, NOW() - INTERVAL 1 DAY);
