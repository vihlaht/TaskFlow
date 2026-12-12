<?php
// Default login for Laragon. To use a different password, copy local.example.php to local.php and edit it there.
// Use the application's local timezone consistently for PHP and MySQL date calculations.
date_default_timezone_set('Asia/Manila');
$cfg=['host'=>'localhost','db'=>'taskflow_db','user'=>'root','pass'=>'root'];
if(is_file(__DIR__.'/local.php')) $cfg=array_merge($cfg,require __DIR__.'/local.php');
try {
    $pdo=new PDO("mysql:host={$cfg['host']};dbname={$cfg['db']};charset=utf8mb4",$cfg['user'],$cfg['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $pdo->exec("SET time_zone = '+08:00'");
} catch(PDOException $e) {
    exit('Cannot connect to the database. Make sure Laragon MySQL is running, the database taskflow_db exists, and the password in config/db.php (or config/local.php) is correct.');
}
