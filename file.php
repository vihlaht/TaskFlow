<?php
require 'includes/auth.php';
require_role($_SESSION['role']??'');
$type=$_GET['type']??''; $id=(int)($_GET['id']??0); $uid=(int)$_SESSION['uid']; $role=$_SESSION['role'];
$path=null; $allowed=false;
if($id>0&&$type==='assignment') {
    $q=$pdo->prepare('SELECT id,title,instructor_id,file_path FROM assignments WHERE id=?'); $q->execute([$id]); $r=$q->fetch();
    if($r) { $path=$r['file_path']; $allowed=$role==='admin'||($role==='instructor'&&(int)$r['instructor_id']===$uid); if($role==='student') { $v=$pdo->prepare('SELECT 1 FROM tasks WHERE student_id=? AND assignment_id=?'); $v->execute([$uid,$id]); $allowed=(bool)$v->fetchColumn(); } }
} elseif($id>0&&$type==='submission') {
    $q=$pdo->prepare('SELECT s.file_path,s.student_id,a.instructor_id FROM submissions s JOIN assignments a ON a.id=s.assignment_id WHERE s.id=?'); $q->execute([$id]); $r=$q->fetch();
    if($r) { $path=$r['file_path']; $allowed=$role==='admin'||($role==='instructor'&&(int)$r['instructor_id']===$uid)||($role==='student'&&(int)$r['student_id']===$uid); }
} elseif($id>0&&$type==='attempt') {
    $q=$pdo->prepare('SELECT h.file_path,s.student_id,a.instructor_id FROM submission_attempts h JOIN submissions s ON s.id=h.submission_id JOIN assignments a ON a.id=s.assignment_id WHERE h.id=?'); $q->execute([$id]); $r=$q->fetch();
    if($r) { $path=$r['file_path']; $allowed=$role==='admin'||($role==='instructor'&&(int)$r['instructor_id']===$uid)||($role==='student'&&(int)$r['student_id']===$uid); }
}
if(!$allowed||!$path||!preg_match('~^(assignments|submissions)/[a-f0-9]{16}\.[a-z0-9]{1,8}$~i',(string)$path)) { http_response_code(404); exit('File not found.'); }
$base=realpath(__DIR__.'/uploads'); $file=realpath(__DIR__.'/uploads/'.$path);
if(!$base||!$file||!is_file($file)||strpos($file,$base.DIRECTORY_SEPARATOR)!==0) { http_response_code(404); exit('File not found.'); }
$fi=new finfo(FILEINFO_MIME_TYPE); $mime=$fi->file($file)?:'application/octet-stream';
header('Content-Type: '.$mime); header('Content-Length: '.filesize($file)); header('Content-Disposition: attachment; filename="'.basename($file).'"');
header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
readfile($file); exit;
