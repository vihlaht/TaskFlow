<?php
ini_set('session.gc_maxlifetime',2592000);
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_set_cookie_params(['lifetime'=>0,'path'=>'/taskflow','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
require_once __DIR__.'/../config/db.php';
if(empty($_SESSION['schema_v6'])) {
    try {
        $pdo->exec('CREATE TABLE IF NOT EXISTS instructor_students(instructor_id INT NOT NULL,student_id INT NOT NULL,authorized_by INT NULL,authorized_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(instructor_id,student_id),FOREIGN KEY(instructor_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(student_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(authorized_by) REFERENCES users(id) ON DELETE SET NULL)');
        $pdo->exec('INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by) SELECT DISTINCT c.instructor_id,cs.student_id,NULL FROM class_students cs JOIN classes c ON c.id=cs.class_id');
        $pdo->exec('INSERT IGNORE INTO instructor_students(instructor_id,student_id,authorized_by) SELECT DISTINCT a.instructor_id,t.student_id,NULL FROM tasks t JOIN assignments a ON a.id=t.assignment_id');
    } catch(PDOException $_e) {}
    $_SESSION['schema_v6']=1;
}
if(empty($_SESSION['schema_v5'])) {
    try {
        if(!$pdo->query("SHOW COLUMNS FROM students LIKE 'section'")->fetch()) $pdo->exec('ALTER TABLE students ADD COLUMN section VARCHAR(50) NULL AFTER year_level');
    } catch(PDOException $_e) {}
    $_SESSION['schema_v5']=1;
}
if(empty($_SESSION['schema_v4'])) {
    try {
        if(!$pdo->query("SHOW COLUMNS FROM notifications LIKE 'link'")->fetch()) $pdo->exec("ALTER TABLE notifications ADD COLUMN link VARCHAR(255) NULL");
    } catch(PDOException $_e) {}
    try { $pdo->exec("UPDATE tasks t JOIN submissions s ON s.assignment_id=t.assignment_id AND s.student_id=t.student_id SET t.status=IF(s.status='Accepted','Completed','In Progress') WHERE t.assignment_id IS NOT NULL AND t.status<>IF(s.status='Accepted','Completed','In Progress')"); } catch(PDOException $_e) {}
    $_SESSION['schema_v4']=1;
}
if(empty($_SESSION['schema_v3'])) {
    // self-updating schema (safe to repeat)
    foreach(["ALTER TABLE submissions ADD COLUMN file_path VARCHAR(255) NULL","ALTER TABLE assignments ADD COLUMN audience VARCHAR(10) NOT NULL DEFAULT 'all'","CREATE TABLE IF NOT EXISTS settings(k VARCHAR(50) PRIMARY KEY, v VARCHAR(255) NOT NULL)","INSERT IGNORE INTO settings VALUES('system_name','TaskFlow')"] as $_q) {
        try {
            $pdo->exec($_q);
        } catch(PDOException $_e) {
        }
    }
    try {
        $code=$pdo->query("SELECT v FROM settings WHERE k='instructor_code'")->fetchColumn();
        if(!$code||$code==='TASKFLOW2026') $pdo->prepare("REPLACE INTO settings(k,v) VALUES('instructor_code',?)")->execute(['TF-'.strtoupper(bin2hex(random_bytes(6)))]);
    } catch(PDOException $_e) {}
    $_SESSION['schema_v3']=1;
}
if(empty($_SESSION['t'])) $_SESSION['t']=bin2hex(random_bytes(16));
if($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals($_SESSION['t'],(string)($_POST['_t']??''))) {
    http_response_code(400);
    exit('Your session expired or the request was invalid. Go back, refresh the page, and try again.');
}
ob_start(function($h){ return preg_replace('/(<form[^>]*method="post"[^>]*>)/i','$1<input type="hidden" name="_t" value="'.($_SESSION['t']??'').'">',$h); });
const BASE = '/taskflow';
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function flash($type,$msg) {
    $_SESSION['flash']=[$type,$msg];
}
function log_act($pdo,$msg) {
    $pdo->prepare('INSERT INTO activity_logs(user_id,action) VALUES(?,?)')->execute([$_SESSION['uid']??null,$msg]);
}
function home($role) {
    return BASE."/$role/dashboard.php";
}
function require_role($role) {
    if(empty($_SESSION['uid'])) {
        header('Location: '.BASE.'/login.php');
        exit;
    }
    $s=$GLOBALS['pdo']->prepare('SELECT role,status,full_name FROM users WHERE id=?');
    $s->execute([(int)$_SESSION['uid']]);
    $account=$s->fetch();
    if(!$account||$account['status']!=='active') {
        $_SESSION=[];
        session_destroy();
        header('Location: '.BASE.'/login.php?inactive=1');
        exit;
    }
    $_SESSION['role']=$account['role'];
    $_SESSION['name']=$account['full_name'];
    if($account['role']!==$role) {
        header('Location: '.home($_SESSION['role']));
        exit;
    }
}
function counts($pdo,$where='1',$p=[]) {
    $s=$pdo->prepare("SELECT COUNT(*) total, COALESCE(SUM(status='Completed'),0) done,
   COALESCE(SUM(status<>'Completed' AND due_date>=CURDATE()),0) pending,
   COALESCE(SUM(status<>'Completed' AND due_date<CURDATE()),0) overdue FROM tasks t WHERE $where");
    $s->execute($p);
    return $s->fetch();
}
function avatar($uid) {
    foreach(['jpg','png','webp'] as $x) {
        $p=__DIR__."/../uploads/avatars/$uid.$x";
        if(is_file($p)) return BASE."/uploads/avatars/$uid.$x?v=".filemtime($p);
    }
    return null;
}
function save_avatar($uid,$f) {
    if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']??'')) return 'Photo upload failed.';
    if($f['size']>2*1024*1024) return 'Photo must be under 2 MB.';
    $i=@getimagesize($f['tmp_name']);
    $map=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
    if(!$i||!isset($map[$i[2]])) return 'Use a JPG, PNG, or WEBP image.';
    $d=__DIR__.'/../uploads/avatars';
    if(!is_dir($d)) mkdir($d,0777,true);
    foreach($map as $x) @unlink("$d/$uid.$x");
    return move_uploaded_file($f['tmp_name'],"$d/$uid.{$map[$i[2]]}")?true:'Could not save the photo.';
}
function setting($k,$d='') {
    global $pdo;
    static $c=null;
    if($c===null) {
        try {
            $c=$pdo->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch(PDOException $x) {
            $c=[];
        }
    }
    return $c[$k]??$d;
}
function pct($d,$t) {
    return $t?(int)round($d*100/$t):0;
}
function save_file($f,$sub) {
    if(empty($f['name'])) return null;
    if(($f['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($f['size']??0)>10*1024*1024||!is_uploaded_file($f['tmp_name']??'')) return false;
    $x=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
    $types=[
        'pdf'=>['application/pdf'],
        'doc'=>['application/msword','application/x-ole-storage','application/vnd.ms-office'],
        'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip','application/x-zip'],
        'ppt'=>['application/vnd.ms-powerpoint','application/x-ole-storage','application/vnd.ms-office'],
        'pptx'=>['application/vnd.openxmlformats-officedocument.presentationml.presentation','application/zip','application/x-zip'],
        'xls'=>['application/vnd.ms-excel','application/x-ole-storage','application/vnd.ms-office'],
        'xlsx'=>['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip','application/x-zip'],
        'txt'=>['text/plain','application/x-empty'],
        'png'=>['image/png'], 'jpg'=>['image/jpeg'], 'jpeg'=>['image/jpeg'],
        'zip'=>['application/zip','application/x-zip','application/x-zip-compressed']
    ];
    if(!isset($types[$x])||!class_exists('finfo')) return false;
    $fi=new finfo(FILEINFO_MIME_TYPE); $mime=$fi->file($f['tmp_name']);
    if(!in_array($mime,$types[$x],true)) return false;
    $d=__DIR__."/../uploads/$sub";
    if(!is_dir($d)) mkdir($d,0777,true);
    $n=bin2hex(random_bytes(8)).".$x";
    return move_uploaded_file($f['tmp_name'],"$d/$n")?"$sub/$n":false;
}
function assign_existing($pdo,$sid) {
    try {
        $pdo->prepare("INSERT INTO tasks(student_id,assignment_id,subject_id,title,description,priority,due_date) SELECT ?,id,subject_id,title,description,priority,deadline FROM assignments WHERE audience='all' AND deadline>=CURDATE()")->execute([$sid]);
    } catch(PDOException $x) {
    }
}
