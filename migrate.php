<?php
// Run once after importing database/taskflow.sql. This updater only adds missing schema objects.
require 'config/db.php';
function ensure_column(PDO $pdo,string $table,string $column,string $definition): void {
    $s=$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?'); $s->execute([$table,$column]);
    if(!(int)$s->fetchColumn()) $pdo->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$definition);
}
function ensure_index(PDO $pdo,string $table,string $name,string $definition): void {
    $s=$pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?'); $s->execute([$table,$name]);
    if(!(int)$s->fetchColumn()) $pdo->exec('CREATE INDEX `'.$name.'` ON `'.$table.'` '.$definition);
}
$steps=[];
try {
    ensure_column($pdo,'students','section','VARCHAR(50) NULL'); $steps[]='Added student section field.';
} catch(PDOException $e) { $steps[]='Student section field already exists.'; }
try {
    $pdo->exec("ALTER TABLE submissions ADD COLUMN file_path VARCHAR(255) NULL"); $steps[]='Added submission file storage.';
} catch(PDOException $e) { $steps[]='Submission file storage already exists.'; }
try {
    $pdo->exec("ALTER TABLE assignments ADD COLUMN audience VARCHAR(10) NOT NULL DEFAULT 'all'"); $steps[]='Added assignment audience.';
} catch(PDOException $e) { $steps[]='Assignment audience already exists.'; }
$pdo->exec('CREATE TABLE IF NOT EXISTS settings(k VARCHAR(50) PRIMARY KEY, v VARCHAR(255) NOT NULL)');
$pdo->prepare('INSERT IGNORE INTO settings(k,v) VALUES(?,?)')->execute(['system_name','TaskFlow']);
$q=$pdo->prepare("SELECT v FROM settings WHERE k='instructor_code'"); $q->execute(); $instructorCode=$q->fetchColumn();
if(!$instructorCode||$instructorCode==='TASKFLOW2026') $pdo->prepare('REPLACE INTO settings(k,v) VALUES(?,?)')->execute(['instructor_code','TF-'.strtoupper(bin2hex(random_bytes(6)))]);
$pdo->exec("CREATE TABLE IF NOT EXISTS classes(id INT AUTO_INCREMENT PRIMARY KEY,instructor_id INT NOT NULL,name VARCHAR(100) NOT NULL,section VARCHAR(50) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_class_owner_name_section(instructor_id,name,section),FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE)");
$pdo->exec('CREATE TABLE IF NOT EXISTS class_students(class_id INT NOT NULL,student_id INT NOT NULL,enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(class_id,student_id),FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE)');
$pdo->exec('CREATE TABLE IF NOT EXISTS instructor_students(instructor_id INT NOT NULL,student_id INT NOT NULL,authorized_by INT NULL,authorized_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(instructor_id,student_id),FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(authorized_by) REFERENCES users(id) ON DELETE SET NULL)');
$pdo->exec('INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by) SELECT DISTINCT c.instructor_id,cs.student_id,NULL FROM class_students cs JOIN classes c ON c.id=cs.class_id');
$pdo->exec('INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by) SELECT DISTINCT a.instructor_id,t.student_id,NULL FROM tasks t JOIN assignments a ON a.id=t.assignment_id');
$pdo->exec("UPDATE students s JOIN (SELECT cs.student_id,MIN(c.section) section FROM class_students cs JOIN classes c ON c.id=cs.class_id GROUP BY cs.student_id HAVING COUNT(DISTINCT c.section)=1) enrolled ON enrolled.student_id=s.user_id SET s.section=enrolled.section WHERE s.section IS NULL OR s.section=''");
$pdo->exec('CREATE TABLE IF NOT EXISTS class_subjects(class_id INT NOT NULL,subject_id INT NOT NULL,PRIMARY KEY(class_id,subject_id),FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE CASCADE,FOREIGN KEY(subject_id) REFERENCES subjects(id) ON DELETE CASCADE)');
ensure_column($pdo,'assignments','class_id','INT NULL');
$fk=$pdo->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE CONSTRAINT_SCHEMA=DATABASE() AND TABLE_NAME='assignments' AND COLUMN_NAME='class_id' AND REFERENCED_TABLE_NAME='classes'")->fetchColumn();
if(!(int)$fk) $pdo->exec('ALTER TABLE assignments ADD CONSTRAINT fk_assignments_class FOREIGN KEY(class_id) REFERENCES classes(id) ON DELETE SET NULL');
ensure_column($pdo,'submissions','submitted_late','TINYINT(1) NOT NULL DEFAULT 0');
ensure_column($pdo,'submissions','score','DECIMAL(5,2) NULL');
ensure_column($pdo,'notifications','link','VARCHAR(255) NULL');
ensure_column($pdo,'notifications','category',"ENUM('assignment','deadline','feedback','announcement','general') NOT NULL DEFAULT 'general'");
$pdo->exec("CREATE TABLE IF NOT EXISTS submission_attempts(id INT AUTO_INCREMENT PRIMARY KEY,submission_id INT NOT NULL,attempt_no INT NOT NULL,content TEXT,file_path VARCHAR(255) NULL,submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,submitted_late TINYINT(1) NOT NULL DEFAULT 0,status ENUM('Submitted','Accepted','Needs Revision') NOT NULL DEFAULT 'Submitted',feedback TEXT NULL,score DECIMAL(5,2) NULL,reviewed_by INT NULL,reviewed_at DATETIME NULL,UNIQUE KEY uq_submission_attempt(submission_id,attempt_no),FOREIGN KEY(submission_id) REFERENCES submissions(id) ON DELETE CASCADE,FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL)");
$pdo->exec("CREATE TABLE IF NOT EXISTS password_reset_tokens(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,token_hash CHAR(64) NOT NULL UNIQUE,expires_at DATETIME NOT NULL,used_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)");
$pdo->prepare('UPDATE submissions s JOIN assignments a ON a.id=s.assignment_id SET s.submitted_late=(DATE(s.submitted_at)>a.deadline)')->execute();
$pdo->exec("INSERT INTO submission_attempts(submission_id,attempt_no,content,file_path,submitted_at,submitted_late,status,feedback,score) SELECT s.id,1,s.content,s.file_path,s.submitted_at,s.submitted_late,s.status,s.feedback,s.score FROM submissions s LEFT JOIN submission_attempts h ON h.submission_id=s.id AND h.attempt_no=1 WHERE h.id IS NULL");
$pdo->exec("UPDATE tasks t JOIN submissions s ON s.assignment_id=t.assignment_id AND s.student_id=t.student_id SET t.status=IF(s.status='Accepted','Completed','In Progress') WHERE t.assignment_id IS NOT NULL AND t.status<>IF(s.status='Accepted','Completed','In Progress')");
ensure_index($pdo,'notifications','idx_notifications_unread','(user_id,is_read,created_at)');
ensure_index($pdo,'submissions','idx_submissions_assignment_status','(assignment_id,status,submitted_at)');
echo '<h1>TaskFlow database update complete</h1><ul>';
foreach($steps as $step) echo '<li>'.htmlspecialchars($step,ENT_QUOTES,'UTF-8').'</li>';
echo '</ul><p>Existing records were preserved. Keep this updater protected or remove it after use.</p><p><a href="login.php">Go to login</a></p>';
