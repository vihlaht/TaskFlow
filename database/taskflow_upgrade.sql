-- TaskFlow additive upgrade migration.
-- Run once against the existing taskflow_db database. This migration preserves current records.
-- It uses information_schema checks so it is safe to rerun on MySQL/Laragon.

SET @taskflow_db = DATABASE();

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='students' AND COLUMN_NAME='section')=0,
    'ALTER TABLE students ADD COLUMN section VARCHAR(50) NULL AFTER year_level', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

CREATE TABLE IF NOT EXISTS settings(k VARCHAR(50) PRIMARY KEY,v VARCHAR(255) NOT NULL);
INSERT IGNORE INTO settings(k,v) VALUES('system_name','TaskFlow');
INSERT IGNORE INTO settings(k,v) VALUES('instructor_code',CONCAT('TF-',UPPER(SUBSTRING(REPLACE(UUID(),'-',''),1,12))));
UPDATE settings SET v=CONCAT('TF-',UPPER(SUBSTRING(REPLACE(UUID(),'-',''),1,12))) WHERE k='instructor_code' AND v='TASKFLOW2026';

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='submissions' AND COLUMN_NAME='file_path')=0,
    'ALTER TABLE submissions ADD COLUMN file_path VARCHAR(255) NULL', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='assignments' AND COLUMN_NAME='audience')=0,
    'ALTER TABLE assignments ADD COLUMN audience VARCHAR(10) NOT NULL DEFAULT ''all''', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

CREATE TABLE IF NOT EXISTS classes(
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    section VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_owner_name_section(instructor_id,name,section),
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS class_students(
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(class_id,student_id),
    FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS instructor_students(
    instructor_id INT NOT NULL,
    student_id INT NOT NULL,
    authorized_by INT NULL,
    authorized_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(instructor_id,student_id),
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(authorized_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Preserve current instructor/student relationships when upgrading.
INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by)
SELECT DISTINCT c.instructor_id,cs.student_id,NULL
FROM class_students cs JOIN classes c ON c.id=cs.class_id;
INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by)
SELECT DISTINCT a.instructor_id,t.student_id,NULL
FROM tasks t JOIN assignments a ON a.id=t.assignment_id;

-- Fill old student section values only when their enrolled classes agree on one section.
UPDATE students s
JOIN (
    SELECT cs.student_id,MIN(c.section) section
    FROM class_students cs JOIN classes c ON c.id=cs.class_id
    GROUP BY cs.student_id
    HAVING COUNT(DISTINCT c.section)=1
) enrolled ON enrolled.student_id=s.user_id
SET s.section=enrolled.section
WHERE s.section IS NULL OR s.section='';

CREATE TABLE IF NOT EXISTS class_subjects(
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    PRIMARY KEY(class_id,subject_id),
    FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='assignments' AND COLUMN_NAME='class_id')=0,
    'ALTER TABLE assignments ADD COLUMN class_id INT NULL', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=@taskflow_db AND TABLE_NAME='assignments' AND COLUMN_NAME='class_id' AND REFERENCED_TABLE_NAME='classes')=0,
    'ALTER TABLE assignments ADD CONSTRAINT fk_assignments_class FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE SET NULL', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='submissions' AND COLUMN_NAME='submitted_late')=0,
    'ALTER TABLE submissions ADD COLUMN submitted_late TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='submissions' AND COLUMN_NAME='score')=0,
    'ALTER TABLE submissions ADD COLUMN score DECIMAL(5,2) NULL', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='notifications' AND COLUMN_NAME='link')=0,
    'ALTER TABLE notifications ADD COLUMN link VARCHAR(255) NULL', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='notifications' AND COLUMN_NAME='category')=0,
    'ALTER TABLE notifications ADD COLUMN category ENUM(''assignment'',''deadline'',''feedback'',''announcement'',''general'') NOT NULL DEFAULT ''general''', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

CREATE TABLE IF NOT EXISTS submission_attempts(
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL,
    attempt_no INT NOT NULL,
    content TEXT,
    file_path VARCHAR(255) NULL,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    submitted_late TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('Submitted','Accepted','Needs Revision') NOT NULL DEFAULT 'Submitted',
    feedback TEXT NULL,
    score DECIMAL(5,2) NULL,
    reviewed_by INT NULL,
    reviewed_at DATETIME NULL,
    UNIQUE KEY uq_submission_attempt(submission_id,attempt_no),
    FOREIGN KEY(submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
    FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS password_reset_tokens(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);

UPDATE submissions s
JOIN assignments a ON a.id=s.assignment_id
SET s.submitted_late=(DATE(s.submitted_at)>a.deadline);

INSERT INTO submission_attempts(submission_id,attempt_no,content,file_path,submitted_at,submitted_late,status,feedback,score)
SELECT s.id,1,s.content,s.file_path,s.submitted_at,s.submitted_late,s.status,s.feedback,s.score
FROM submissions s
LEFT JOIN submission_attempts h ON h.submission_id=s.id AND h.attempt_no=1
WHERE h.id IS NULL;

UPDATE tasks t
JOIN submissions s ON s.assignment_id=t.assignment_id AND s.student_id=t.student_id
SET t.status=IF(s.status='Accepted','Completed','In Progress')
WHERE t.assignment_id IS NOT NULL
  AND t.status<>IF(s.status='Accepted','Completed','In Progress');

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='notifications' AND INDEX_NAME='idx_notifications_unread')=0,
    'CREATE INDEX idx_notifications_unread ON notifications(user_id,is_read,created_at)', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;

SET @taskflow_ddl = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@taskflow_db AND TABLE_NAME='submissions' AND INDEX_NAME='idx_submissions_assignment_status')=0,
    'CREATE INDEX idx_submissions_assignment_status ON submissions(assignment_id,status,submitted_at)', 'SELECT 1'
);
PREPARE taskflow_stmt FROM @taskflow_ddl; EXECUTE taskflow_stmt; DEALLOCATE PREPARE taskflow_stmt;
