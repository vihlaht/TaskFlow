CREATE DATABASE IF NOT EXISTS taskflow_db CHARACTER SET utf8mb4;
USE taskflow_db;
CREATE TABLE users(
    id INT AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','instructor','student') NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE students(
    user_id INT PRIMARY KEY,
    student_no VARCHAR(30) UNIQUE NOT NULL,
    program VARCHAR(100),
    year_level TINYINT,
    section VARCHAR(50) NULL,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE instructors(
    user_id INT PRIMARY KEY,
    department VARCHAR(100),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE classes(
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    section VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_owner_name_section(instructor_id,name,section),
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE subjects(
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(120) NOT NULL,
    instructor_id INT NULL,
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE class_students(
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(class_id,student_id),
    FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE instructor_students(
    instructor_id INT NOT NULL,
    student_id INT NOT NULL,
    authorized_by INT NULL,
    authorized_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(instructor_id,student_id),
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(authorized_by) REFERENCES users(id) ON DELETE SET NULL
);
CREATE TABLE class_subjects(
    class_id INT NOT NULL,
    subject_id INT NOT NULL,
    PRIMARY KEY(class_id,subject_id),
    FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE
);
CREATE TABLE assignments(
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    subject_id INT NULL,
    class_id INT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    priority ENUM('Low','Medium','High') DEFAULT 'Medium',
    deadline DATE NOT NULL,
    file_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
    FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE SET NULL
);
CREATE TABLE tasks(
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    assignment_id INT NULL,
    subject_id INT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    priority ENUM('Low','Medium','High') DEFAULT 'Medium',
    status ENUM('Not Started','In Progress','Completed') DEFAULT 'Not Started',
    due_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE SET NULL
);
CREATE TABLE submissions(
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    content TEXT,
    status ENUM('Submitted','Accepted','Needs Revision') DEFAULT 'Submitted',
    feedback TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    submitted_late TINYINT(1) NOT NULL DEFAULT 0,
    score DECIMAL(5,2) NULL,
    FOREIGN KEY(assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE submission_attempts(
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
CREATE TABLE password_reset_tokens(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE notifications(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    category ENUM('assignment','deadline','feedback','announcement','general') NOT NULL DEFAULT 'general',
    is_read TINYINT DEFAULT 0,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE activity_logs(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
);

ALTER TABLE submissions ADD COLUMN file_path VARCHAR(255) NULL;
ALTER TABLE assignments ADD COLUMN audience VARCHAR(10) NOT NULL DEFAULT 'all';
CREATE TABLE settings(
    k VARCHAR(50) PRIMARY KEY,
    v VARCHAR(255) NOT NULL
);
INSERT INTO settings VALUES('system_name','TaskFlow');
