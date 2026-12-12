<?php
// Run after importing the database and applying migrate.php.
require 'config/db.php';
$pdo->exec('CREATE TABLE IF NOT EXISTS settings(k VARCHAR(50) PRIMARY KEY, v VARCHAR(255) NOT NULL)');
$pdo->prepare("INSERT IGNORE INTO settings(k,v) VALUES('system_name','TaskFlow')")->execute();
$code=$pdo->query("SELECT v FROM settings WHERE k='instructor_code'")->fetchColumn();
if(!$code||$code==='TASKFLOW2026') {
    $code='TF-'.strtoupper(bin2hex(random_bytes(6)));
    $pdo->prepare("REPLACE INTO settings(k,v) VALUES('instructor_code',?)")->execute([$code]);
}
if(!$pdo->query("SELECT 1 FROM users WHERE role='admin'")->fetch()) {
    $adminPassword=bin2hex(random_bytes(12));
    $pdo->prepare("INSERT INTO users(role,full_name,username,email,password) VALUES('admin','System Admin','admin','admin@taskflow.local',?)")->execute([password_hash($adminPassword,PASSWORD_DEFAULT)]);
    echo '<p>Admin created.</p><p>Username: <strong>admin</strong><br>Temporary password: <strong>'.htmlspecialchars($adminPassword,ENT_QUOTES,'UTF-8').'</strong></p><p>Instructor registration code: <strong>'.htmlspecialchars($code,ENT_QUOTES,'UTF-8').'</strong></p><p>Save these values now and change the admin password after logging in.</p>';
} else echo 'Admin already exists. No credentials were changed.';
